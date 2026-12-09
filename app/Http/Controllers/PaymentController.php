<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Payment;
use App\Models\PaymentReceipt;
use App\Models\Refund;
use App\Models\Reservation;
use App\Models\User;
use App\Notifications\CashCollectionPending;
use App\Notifications\NewPaymentSubmitted;
use App\Notifications\PaymentValidated;
use App\Notifications\SystemNotice;
use App\Services\ReservationService;
use App\Support\Cistep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Pagos: el usuario externo carga el comprobante y NUNCA marca su pago como
 * validado. La revisión (validar / observar / rechazar) la hace el gerente.
 * El monto lo calcula el sistema al aprobar la reserva; el usuario no lo escribe.
 */
class PaymentController extends Controller
{
    public function index(Request $request, ReservationService $service)
    {
        $service->runLifecycleThrottled();

        $query = Payment::with('reservation.user', 'reservation.resource', 'reservation.resources', 'receipts', 'refund');
        $statusFilter = null;
        $status = $request->query('estado');

        if ($request->user()->role === 'externo') {
            $query->forUser($request->user()->id);
            if ($status === 'pendientes') {
                $statusFilter = $status;
                $query->awaitingPayment();
            }
        } elseif (in_array($status, [Cistep::EN_REVISION, Cistep::VALIDADO], true)) {
            $statusFilter = $status;
            $query->where('status', $statusFilter);
        }

        $payments = $query->orderByDesc('created_at')->get();

        return view('pagos', compact('payments', 'statusFilter'));
    }

    public function qr($paymentId)
    {
        $payment = Payment::with('reservation.resource', 'reservation.resources', 'receivedBy', 'validatedBy')->findOrFail($paymentId);

        $this->authorizePaymentAccess($payment);

        $paymentDemoMode = config('cistep.payment_demo_mode');
        $qrPaymentAvailable = $payment->method !== Payment::CASH && $this->qrPaymentAvailable();

        return view('qr', compact('payment', 'paymentDemoMode', 'qrPaymentAvailable'));
    }

    public function elegirEfectivo($paymentId)
    {
        $payment = Payment::with('reservation')->findOrFail($paymentId);
        $this->authorizePaymentAccess($payment);

        if ($payment->method === Payment::CASH) {
            return redirect("/voucher/{$payment->id}");
        }

        $selected = $payment->canChooseMethod() && DB::transaction(function () use ($payment) {
            if (! $this->pendingPaymentQuery($payment)->update([
                'method' => Payment::CASH,
                'status' => Cistep::SIN_COMPROBANTE,
                'review_note' => null,
            ])) {
                return false;
            }

            Notification::send($payment->cashCollectionRecipients(), new CashCollectionPending($payment));

            return true;
        });

        if (! $selected) {
            if ($payment->fresh()?->method === Payment::CASH) {
                return redirect("/voucher/{$payment->id}");
            }

            return back()->with('error', 'Esta reserva ya no admite cambios en el método de pago.');
        }

        return redirect("/voucher/{$payment->id}")->with('success', 'Elegiste pagar en efectivo. La reserva se confirmará cuando se registre la recepción.');
    }

    /** El usuario externo carga un comprobante; queda "En revisión". */
    public function confirmar(Request $request, $paymentId)
    {
        $payment = Payment::with('reservation.user', 'reservation.resource', 'reservation.resources')->findOrFail($paymentId);
        $this->authorizePaymentAccess($payment);

        if (! $payment->acceptsReceipt()) {
            return back()->with('error', 'Este pago ya tiene un comprobante en revisión o fue validado.');
        }

        if (! $payment->canChooseMethod()) {
            return back()->with('error', 'Esta reserva ya no admite pagos.');
        }

        if (! $this->qrPaymentAvailable()) {
            return redirect("/qr/{$payment->id}")->with('error', 'El comprobante no se guardó porque el QR bancario no está disponible.');
        }

        $request->validate([
            'comprobante' => 'required|file|mimes:jpg,jpeg,png,pdf|mimetypes:image/jpeg,image/png,application/pdf|max:4096',
        ], [
            'comprobante.mimes' => 'El comprobante debe ser JPG, PNG o PDF.',
            'comprobante.mimetypes' => 'El contenido del archivo no corresponde a una imagen o PDF válidos.',
            'comprobante.max' => 'El comprobante puede pesar como máximo 4 MB.',
        ]);

        // Disco PRIVADO, nombre aleatorio y extensión derivada del contenido (no del nombre original):
        // el archivo nunca queda en public/ ni se puede ejecutar.
        $file = $request->file('comprobante');
        $extension = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'application/pdf' => 'pdf'][$file->getMimeType()] ?? 'bin';
        $path = $file->storeAs('comprobantes', Str::uuid() . '.' . $extension, 'local');
        if ($path === false) {
            return back()->with('error', 'No se pudo guardar el comprobante. Vuelve a intentarlo.');
        }

        try {
            $submitted = DB::transaction(function () use ($payment, $path) {
                if (! $this->pendingPaymentQuery($payment)->update([
                    'method' => Payment::DIGITAL,
                    'qr_code' => $payment->qr_code ?: 'QR-' . strtoupper(Str::random(10)),
                    'comprobante_path' => $path,
                    'status' => Cistep::EN_REVISION,
                    'review_note' => null,
                ])) {
                    return false;
                }

                $payment->receipts()->create(['path' => $path, 'status' => Cistep::EN_REVISION]);

                return true;
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($path);
            throw $exception;
        }

        if (! $submitted) {
            Storage::disk('local')->delete($path);

            return back()->with('error', 'Esta reserva ya no admite cargar un comprobante.');
        }

        $payment->refresh();
        User::where('role', 'gerente')->get()->each(
            fn ($manager) => $manager->notify(new NewPaymentSubmitted($payment))
        );

        return redirect("/voucher/{$payment->id}")
            ->with('success', 'Comprobante enviado. Será revisado por el responsable de pagos.');
    }

    /**
     * Entrega un comprobante. Solo el gerente o el usuario dueño de la reserva.
     * Se sirve desde el disco privado con cabeceras que impiden ejecutarlo.
     */
    public function receipt($receiptId)
    {
        $receipt = PaymentReceipt::with('payment.reservation')->findOrFail($receiptId);

        $this->authorizePaymentAccess($receipt->payment);
        abort_unless(Storage::disk('local')->exists($receipt->path), 404, 'El archivo del comprobante no existe.');

        $mime = Storage::disk('local')->mimeType($receipt->path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true), 404);

        return Storage::disk('local')->response($receipt->path, 'comprobante-' . $receipt->payment->voucher_code . '.' . pathinfo($receipt->path, PATHINFO_EXTENSION), [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'; sandbox",
            'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline',
        ]);
    }

    /** QR bancario que el propio Centro configuró (archivo en storage). No se inventa ninguno. */
    public function bankQr()
    {
        $image = $this->bankQrImage();
        abort_unless($image, 404);

        [$file, $mime] = $image;

        return Storage::disk('local')->response($file, null, ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff']);
    }

    private function qrPaymentAvailable(): bool
    {
        return config('cistep.payment_demo_mode') || $this->bankQrImage() !== null;
    }

    private function bankQrImage(): ?array
    {
        $file = config('cistep.bank_qr_file');
        $disk = Storage::disk('local');
        if (! $file || ! $disk->fileExists($file)) {
            return null;
        }

        $contents = $disk->get($file);
        $mime = $contents === null ? false : (new \finfo(FILEINFO_MIME_TYPE))->buffer($contents);

        if (! in_array($mime, ['image/jpeg', 'image/png'], true)) {
            return null;
        }

        $size = @getimagesizefromstring($contents);

        return ($size['mime'] ?? null) === $mime ? [$file, $mime] : null;
    }

    public function voucher($paymentId)
    {
        $payment = Payment::with('reservation.resource', 'reservation.resources', 'reservation.user', 'receipts.reviewer', 'receivedBy', 'validatedBy')->findOrFail($paymentId);

        $user = auth()->user();
        $cashCollector = $payment->method === Payment::CASH && $payment->canCollectCash($user);
        if ($user->role === 'tecnico') {
            abort_unless($cashCollector, 403, 'No tienes acceso a este voucher.');
        } else {
            $this->authorizePaymentAccess($payment);
        }

        return view('voucher', compact('payment', 'cashCollector'));
    }

    /** Valida el comprobante: el pago queda Validado y las reservas Confirmadas. */
    public function validar($id, ReservationService $service)
    {
        $payment = Payment::with('reservation.user')->findOrFail($id);

        if ($payment->status === Cistep::VALIDADO) {
            return back()->with('error', 'Este pago ya fue validado anteriormente.');
        }

        if ($payment->status !== Cistep::EN_REVISION || empty($payment->comprobante_path)) {
            return back()->with('error', 'Solo se puede validar un pago con comprobante en revisión.');
        }

        return $this->confirmPayment($payment, $service, false);
    }

    public function recibirEfectivo($id, ReservationService $service)
    {
        $payment = Payment::with('reservation.user', 'reservation.resources')->findOrFail($id);

        abort_unless($payment->canCollectCash(auth()->user()), 403, 'No tienes permiso para registrar la recepción de este pago.');

        if (! $payment->canReceiveCash()) {
            return back()->with('error', 'Este pago no está pendiente de recepción en efectivo.');
        }

        return $this->confirmPayment($payment, $service, true);
    }

    private function confirmPayment(Payment $payment, ReservationService $service, bool $cash)
    {
        $confirmed = DB::transaction(function () use ($payment, $service, $cash) {
            $query = $cash
                ? $this->pendingPaymentQuery($payment)
                : Payment::whereKey($payment->id)->where('status', Cistep::EN_REVISION)
                    ->whereHas('reservation', fn ($reservation) => $reservation->where('status', Cistep::APROBADA_PAGO));

            if (! $query->update([
                'status' => Cistep::VALIDADO,
                'received_by' => $cash ? auth()->id() : null,
                'validated_by' => $cash ? null : auth()->id(),
                'validated_at' => now(),
                'review_note' => null,
            ])) {
                return false;
            }

            if (! $cash) {
                $this->closeLatestReceipt($payment, Cistep::VALIDADO, null);
            }

            foreach ($payment->coveredReservations() as $reservation) {
                Reservation::whereKey($reservation->id)->where('status', Cistep::APROBADA_PAGO)
                    ->update([
                        'status' => Cistep::CONFIRMADA,
                        'access_code' => $reservation->access_code ?: $service->newAccessCode(),
                        'payment_deadline' => null,
                    ]);
            }

            return true;
        });

        if (! $confirmed) {
            return back()->with('error', 'Esta reserva ya no admite confirmar el pago.');
        }

        $payment->refresh();
        $payment->reservation->user?->notify(new PaymentValidated($payment));
        ActivityLog::record('pago.validado', $cash
            ? "Registró la recepción en efectivo del pago {$payment->voucher_code}."
            : "Validó el pago {$payment->voucher_code}.", $payment);

        return back()->with('success', $cash
            ? 'Efectivo recibido. La reserva quedó confirmada.'
            : 'Pago validado correctamente. La reserva quedó confirmada.');
    }

    private function pendingPaymentQuery(Payment $payment)
    {
        return Payment::whereKey($payment->id)->where('status', $payment->status)->where('method', $payment->method)
            ->where('amount', '>', 0)
            ->whereHas('reservation', fn ($reservation) => $reservation->where('status', Cistep::APROBADA_PAGO)
                ->where('amount', '>', 0)
                ->where(fn ($deadline) => $deadline->whereNull('payment_deadline')->orWhere('payment_deadline', '>=', now())));
    }

    public function observar(Request $request, $id)
    {
        return $this->reviewWithNote($request, $id, Cistep::OBSERVADO, 'Comprobante observado');
    }

    public function rechazar(Request $request, $id)
    {
        return $this->reviewWithNote($request, $id, Cistep::PAGO_RECHAZADO, 'Comprobante rechazado');
    }

    private function reviewWithNote(Request $request, $id, string $status, string $title)
    {
        $data = $request->validate(['review_note' => 'required|string|max:500'], [
            'review_note.required' => 'Indica el motivo para que el usuario pueda corregirlo.',
        ]);

        $payment = Payment::with('reservation.user', 'reservation.resource', 'reservation.resources')->findOrFail($id);

        if ($payment->status !== Cistep::EN_REVISION) {
            return back()->with('error', 'Solo se puede revisar un comprobante que está en revisión.');
        }

        $reviewed = DB::transaction(function () use ($payment, $status, $data) {
            if (! Payment::whereKey($payment->id)->where('status', Cistep::EN_REVISION)->update([
                'status' => $status,
                'validated_by' => auth()->id(),
                'validated_at' => now(),
                'review_note' => $data['review_note'],
            ])) {
                return false;
            }

            $this->closeLatestReceipt($payment, $status, $data['review_note']);

            return true;
        });

        if (! $reviewed) {
            return back()->with('error', 'Este comprobante ya fue revisado.');
        }

        $deadline = $payment->reservation->payment_deadline?->format('d/m/Y H:i');
        $payment->reservation->user?->notify(new SystemNotice(
            $title,
            "Tu comprobante del voucher {$payment->voucher_code} fue " . strtolower(Cistep::paymentLabel($status))
                . ". Motivo: {$data['review_note']}." . ($deadline ? " Puedes subir uno nuevo hasta el {$deadline}." : ''),
            '/qr/' . $payment->id
        ));

        ActivityLog::record('pago.' . $status, "Marcó el pago {$payment->voucher_code} como {$status}.", $payment);

        return back()->with('success', 'Comprobante ' . strtolower(Cistep::paymentLabel($status)) . '. Se avisó al usuario.');
    }

    /** Devolución: solo la autoriza el gerente y queda registrada. */
    public function devolucion(Request $request, $id)
    {
        $payment = Payment::with('reservation.user', 'refund')->findOrFail($id);

        $data = $request->validate([
            'reason' => 'required|string|max:500',
            'amount' => 'nullable|numeric|min:0.01|max:' . $payment->amount,
        ]);

        if ($payment->status !== Cistep::VALIDADO) {
            return back()->with('error', 'Solo se pueden devolver pagos validados.');
        }

        if ($payment->refund) {
            return back()->with('error', 'Este pago ya tiene una devolución registrada.');
        }

        $hasCancelled = $payment->coveredReservations()->contains(fn ($r) => $r->status === Cistep::CANCELADA);
        if (! $hasCancelled) {
            return back()->with('error', 'La devolución requiere que la reserva esté cancelada.');
        }

        $refund = Refund::create([
            'payment_id' => $payment->id,
            'amount' => $data['amount'] ?? $payment->amount,
            'reason' => $data['reason'],
            'authorized_by' => auth()->id(),
            'authorized_at' => now(),
        ]);

        $payment->reservation->user?->notify(new SystemNotice(
            'Devolución autorizada',
            "Se autorizó una devolución de Bs. " . number_format($refund->amount, 2) . " por el voucher {$payment->voucher_code}.",
            '/pagos'
        ));

        ActivityLog::record('pago.devolucion', "Autorizó una devolución de Bs. {$refund->amount} del pago {$payment->voucher_code}.", $payment);

        return back()->with('success', 'Devolución registrada correctamente.');
    }

    private function closeLatestReceipt(Payment $payment, string $status, ?string $note): void
    {
        $receipt = $payment->receipts()->first();

        $receipt?->update([
            'status' => $status,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_note' => $note,
        ]);
    }

    /** El externo solo accede a sus pagos; el gerente a todos. */
    private function authorizePaymentAccess(Payment $payment): void
    {
        if (session('rol') === 'gerente') {
            return;
        }

        if ($payment->reservation->user_id !== auth()->id()) {
            abort(403, 'No tienes acceso a este comprobante.');
        }
    }
}
