<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\Resource;
use App\Models\ResourceBlock;
use App\Notifications\CashCollectionPending;
use App\Notifications\PaymentValidated;
use App\Services\ReservationService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ReservationFlowTest extends CistepTestCase
{
    public function test_externo_requests_a_reservation_and_it_is_pending_with_review_deadline(): void
    {
        $this->actingAs($this->externo)->post('/reservas', $this->payload())->assertSessionHas('success');

        $r = Reservation::first();
        $this->assertSame('pendiente', $r->status);
        $this->assertNotNull($r->review_deadline);
        $this->assertEquals(now()->addHours(48)->timestamp, $r->review_deadline->timestamp);

        // El usuario recibe aviso de recepción y el técnico asignado, la solicitud nueva.
        $this->assertSame('Solicitud recibida', $this->externo->notifications->first()->data['title']);
        $this->assertSame('Nueva solicitud de reserva', $this->tecnico->notifications->first()->data['title']);
        $this->assertCount(0, $this->admin->notifications);
    }

    public function test_overlapping_reservations_are_rejected_on_the_server(): void
    {
        config(['cistep.pending_holds_slot' => true]);

        $this->actingAs($this->externo)->post('/reservas', $this->payload());
        $this->actingAs($this->makeUser('externo'))
            ->post('/reservas', $this->payload(['start_time' => '10:00', 'end_time' => '12:00']))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('reservations', 1);
    }

    public function test_adjacent_reservations_are_allowed(): void
    {
        $this->actingAs($this->externo)->post('/reservas', $this->payload());
        $this->actingAs($this->externo)->post('/reservas', $this->payload(['start_time' => '11:30', 'end_time' => '12:30']))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('reservations', 2);
    }

    public function test_invalid_times_dates_and_hours_are_rejected(): void
    {
        $c = $this->actingAs($this->externo);

        $c->post('/reservas', $this->payload(['start_time' => '12:00', 'end_time' => '10:00']))->assertSessionHasErrors('end_time');
        $c->post('/reservas', $this->payload(['reservation_date' => '2027-02-20']))->assertSessionHasErrors('reservation_date');
        $c->post('/reservas', $this->payload(['start_time' => '06:00', 'end_time' => '07:30']))->assertSessionHas('error');   // fuera de atención
        $c->post('/reservas', $this->payload(['reservation_date' => '2027-03-14']))->assertSessionHas('error');                // domingo
        $c->post('/reservas', $this->payload(['reservation_date' => '2027-03-01', 'start_time' => '07:00', 'end_time' => '09:00']))->assertSessionHas('error'); // ya pasó

        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_unavailable_resource_cannot_be_reserved(): void
    {
        $this->lab->update(['status' => 'mantenimiento']);

        $this->actingAs($this->externo)->post('/reservas', $this->payload())->assertSessionHas('error');
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_blocked_slot_cannot_be_reserved_and_block_respects_existing_reservations(): void
    {
        $this->actingAs($this->tecnico)->post('/bloqueos', [
            'resource_id' => $this->lab->id, 'block_date' => $this->monday(), 'start_time' => '09:00',
            'end_time' => '12:00', 'type' => 'mantenimiento', 'reason' => 'Cambio de switches',
        ])->assertSessionHas('success');

        $this->actingAs($this->externo)->post('/reservas', $this->payload())->assertSessionHas('error');

        // No se puede bloquear encima de una reserva que retiene el horario.
        $this->pending(['start_time' => '14:00', 'end_time' => '15:00']);
        $this->actingAs($this->tecnico)->post('/bloqueos', [
            'resource_id' => $this->lab->id, 'block_date' => $this->monday(), 'start_time' => '14:00',
            'end_time' => '15:00', 'type' => 'bloqueo',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('resource_blocks', 1);
    }

    public function test_tecnico_cannot_block_a_laboratory_that_is_not_assigned(): void
    {
        $this->actingAs($this->makeUser('tecnico'))->post('/bloqueos', [
            'resource_id' => $this->lab->id, 'block_date' => $this->monday(), 'start_time' => '09:00',
            'end_time' => '10:00', 'type' => 'bloqueo',
        ])->assertForbidden();
    }

    public function test_approval_calculates_and_stores_the_cost_and_creates_payment(): void
    {
        $r = $this->pending(); // 2.5 h × Bs. 20 = 50

        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar")->assertSessionHas('success');

        $r->refresh();
        $this->assertSame('aprobada_pago_pendiente', $r->status);
        $this->assertEquals(50.00, (float) $r->amount);
        $this->assertNotNull($r->payment_deadline);
        $this->assertSame('sin_comprobante', $r->payment_status);
        $this->assertEquals(50.00, (float) $r->payment->amount);
        $this->assertNull($r->access_code);
        $this->assertSame($this->tecnico->id, $r->approved_by);
    }

    public function test_cost_is_not_recalculated_when_the_rate_changes_later(): void
    {
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");

        $this->lab->update(['hourly_rate' => 100]);

        $this->assertEquals(50.00, (float) $r->fresh()->amount);
    }

    public function test_free_resource_skips_payment_and_is_confirmed_directly(): void
    {
        $r = $this->pending(['resource_id' => $this->free->id]);

        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");

        $r->refresh();
        $this->assertSame('confirmada', $r->status);
        $this->assertSame('no_aplica', $r->payment_status);
        $this->assertNotNull($r->access_code);
        $this->assertDatabaseCount('payments', 0);
        $this->actingAs($this->externo)->get('/reservas')->assertOk()->assertDontSee('Elegir método de pago');
    }

    public function test_cash_receipt_by_assigned_technician_confirms_an_approved_recurring_request(): void
    {
        config(['cistep.payment_hours' => 24]);
        $reservation = $this->pending(['recurrence_group_id' => 'cash-group']);
        $second = $this->pending(['recurrence_group_id' => 'cash-group', 'reservation_date' => $this->monday(2)]);

        $this->actingAs($this->externo)->get('/reservas')->assertOk()
            ->assertSee('Costo estimado del')->assertSee('Bs. 50.00')->assertDontSee('Elegir método de pago');
        $this->actingAs($this->tecnico)->post("/reservas/{$reservation->id}/aprobar")->assertSessionHas('success');
        $payment = $reservation->fresh()->payment;
        $this->actingAs($this->externo)->get('/reservas')->assertOk()->assertSee('Elegir método de pago');
        $this->get("/qr/{$payment->id}")->assertOk()->assertSee('Pagar en efectivo')->assertSee('Pagar por QR');
        $this->actingAs($this->makeUser('externo'))->post("/pagos/{$payment->id}/elegir-efectivo")->assertForbidden();
        $this->actingAs($this->externo)->post("/pagos/{$payment->id}/elegir-efectivo")->assertRedirect("/voucher/{$payment->id}");
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'method' => Payment::CASH, 'status' => 'sin_comprobante', 'received_by' => null]);
        $this->assertSame('aprobada_pago_pendiente', $reservation->fresh()->status);
        $this->post("/pagos/{$payment->id}/recibir-efectivo")->assertForbidden();

        $this->post('/logout')->assertRedirect('/');
        $this->get('/pagos')->assertRedirect('/');
        $this->post('/login', ['email' => $this->externo->email, 'password' => 'password123'])->assertRedirect('/dashboard-externo');
        foreach (['/pagos' => 'btn btn-sm btn-custom', '/reservas' => 'btn btn-custom btn-sm'] as $url => $primaryClass) {
            $this->get($url)->assertOk()->assertSee('Pendiente de recibir efectivo')
                ->assertSee('href="/voucher/' . $payment->id . '" class="' . $primaryClass . '">Ver voucher', false)
                ->assertSee('Ver voucher')->assertDontSee('Ver opciones de pago')->assertDontSee('Elegir método de pago');
        }
        $this->get("/voucher/{$payment->id}")->assertOk()->assertSee('Pendiente de recibir efectivo')->assertDontSee('Ver opciones de pago');
        $this->get("/qr/{$payment->id}")->assertOk()->assertSee('Ver voucher')->assertDontSee('Pagar en efectivo')->assertDontSee('Enviar comprobante');
        $this->post('/logout')->assertRedirect('/');

        $this->actingAs($this->gerente)->post("/pagos/{$payment->id}/recibir-efectivo")->assertForbidden();
        $this->actingAs($this->makeUser('tecnico'))->get('/reservas')->assertOk()->assertDontSee('Confirmar recepción de efectivo');
        $this->post("/pagos/{$payment->id}/recibir-efectivo")->assertForbidden();
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login', ['email' => $this->tecnico->email, 'password' => 'password123'])->assertRedirect('/dashboard-tecnico');
        $waitingUrl = '/reservas?estado=aprobada_pago_pendiente';
        $confirmedUrl = '/reservas?estado=confirmada';
        $this->get('/dashboard-tecnico')->assertOk()->assertViewHas('esperandoPago', 1)->assertViewHas('confirmadas', 0);
        $this->get($waitingUrl)->assertOk()->assertSee('Cobro en efectivo')->assertSee($payment->voucher_code . ' · Bs. 100.00')
            ->assertSee('Pendiente de recibir efectivo')
            ->assertSee('todas las fechas de esta solicitud que estén pendientes de pago')
            ->assertSee('action="/pagos/' . $payment->id . '/recibir-efectivo" method="POST" data-submit-once', false)
            ->assertSee('type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Volver</button>', false)
            ->assertSee('type="submit" class="btn btn-success btn-sm">Confirmar recepción de efectivo</button>', false)
            ->assertDontSee('confirm(', false);
        $this->from($waitingUrl)->post("/pagos/{$payment->id}/recibir-efectivo", ['received_by' => $this->gerente->id])
            ->assertRedirect($waitingUrl)->assertSessionHas('success');
        $code = $reservation->fresh()->access_code;
        $this->post("/pagos/{$payment->id}/recibir-efectivo")->assertSessionHas('error');
        $this->assertSame($code, $reservation->fresh()->access_code);
        $this->assertDatabaseHas('payments', ['id' => $payment->id, 'status' => 'validado', 'received_by' => $this->tecnico->id, 'validated_by' => null]);
        $this->assertSame(1, \App\Models\ActivityLog::where('action', 'pago.validado')->where('subject_id', $payment->id)->count());
        $this->get('/dashboard-tecnico')->assertOk()->assertViewHas('esperandoPago', 0)->assertViewHas('confirmadas', 1);
        $this->get($waitingUrl)->assertOk()->assertDontSee('Confirmar recepción de efectivo')
            ->assertViewHas('requestRows', fn ($rows) => $rows->isEmpty());
        $this->get($confirmedUrl)->assertOk()->assertViewHas('requestRows', fn ($rows) => $rows->count() === 1)
            ->assertSee($payment->voucher_code)->assertSee('<strong>Recibido por:</strong> ' . e($this->tecnico->name), false)
            ->assertDontSee('Confirmar recepción de efectivo');
        $this->assertDatabaseCount('payment_receipts', 0);
        foreach ([$reservation, $second] as $item) {
            $item->refresh();
            $this->assertSame('confirmada', $item->status);
            $this->assertNotNull($item->access_code);
            $this->assertNull($item->payment_deadline);
        }
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login', ['email' => $this->externo->email, 'password' => 'password123'])->assertRedirect('/dashboard-externo');
        $this->get('/reservas')->assertOk()->assertSee('Ver voucher')->assertDontSee('Elegir método de pago');
        foreach (["/qr/{$payment->id}", "/voucher/{$payment->id}"] as $url) {
            $this->get($url)->assertOk()->assertSee('<strong>Recibido por:</strong> ' . e($this->tecnico->name), false)->assertDontSee('Validado por');
        }
    }

    public function test_recurring_cash_payment_notifies_each_assigned_technician_once(): void
    {
        $otherTechnician = $this->makeUser('tecnico');
        $otherTechnician->assignedResources()->attach([$this->lab->id, $this->free->id]);
        $unassigned = $this->makeUser('tecnico');
        $inactive = $this->makeUser('tecnico', ['is_active' => false]);
        $inactive->assignedResources()->attach($this->lab->id);

        $reservation = $this->pending(['recurrence_group_id' => 'cash-notice']);
        $second = $this->pending(['recurrence_group_id' => 'cash-notice', 'reservation_date' => $this->monday(2)]);
        foreach ([$reservation, $second] as $date) {
            $date->resources()->syncWithoutDetaching([$this->lab->id, $this->free->id]);
        }

        $this->actingAs($this->tecnico)->post("/reservas/{$reservation->id}/aprobar")->assertSessionHas('success');
        $payment = $reservation->fresh()->payment;
        $voucher = "/voucher/{$payment->id}";
        $choose = "/pagos/{$payment->id}/elegir-efectivo";
        $receive = "/pagos/{$payment->id}/recibir-efectivo";

        $this->actingAs($this->tecnico)->get($voucher)->assertForbidden();
        $this->actingAs($this->externo)->post($choose)->assertRedirect($voucher);
        $this->post($choose)->assertRedirect($voucher);
        foreach ([$this->tecnico, $otherTechnician] as $technician) {
            $notice = $technician->notifications()->where('type', CashCollectionPending::class)->sole();
            $this->assertNull($notice->read_at);
            $this->assertSame($payment->id, $notice->data['payment_id']);
            $this->assertSame($voucher, $notice->data['url']);
        }
        foreach ([$unassigned, $inactive, $this->gerente, $this->admin, $this->externo] as $user) {
            $this->assertFalse($user->notifications()->where('type', CashCollectionPending::class)->exists());
        }

        $this->actingAs($unassigned)->get($voucher)->assertForbidden();
        $this->actingAs($this->gerente)->post($receive)->assertForbidden();
        $notice = $this->tecnico->unreadNotifications()->where('type', CashCollectionPending::class)->sole();
        $bellLink = "/notificaciones/{$notice->id}/ir";
        $this->actingAs($this->tecnico)->get('/dashboard-tecnico')->assertOk()
            ->assertSee('href="' . $bellLink . '"', false)
            ->assertSee('bg-light fw-bold')
            ->assertSee('Cobro en efectivo pendiente')
            ->assertSee("Voucher {$payment->voucher_code} · Bs. 100.00");
        $this->get($bellLink)->assertRedirect($voucher);
        $this->assertNotNull($notice->fresh()->read_at);
        $this->get($voucher)->assertOk()
            ->assertSee($payment->voucher_code)
            ->assertSee('action="' . $receive . '"', false);
        $this->from($voucher)->post($receive)->assertRedirect($voucher)->assertSessionHas('success');
        $this->assertSame('confirmada', $reservation->fresh()->status);
        $this->assertSame('confirmada', $second->fresh()->status);
        $this->assertSame($this->tecnico->id, $payment->fresh()->received_by);
        $this->assertSame($payment->voucher_code, $payment->fresh()->voucher_code);

        $confirmed = $this->externo->unreadNotifications()->where('type', PaymentValidated::class)->sole();
        $this->assertSame($payment->id, $confirmed->data['payment_id']);
        $this->actingAs($this->externo)->get('/dashboard-externo')->assertOk()
            ->assertSee('href="/notificaciones/' . $confirmed->id . '/ir"', false)
            ->assertSee('Tu reserva quedó confirmada.');
    }

    public function test_cash_payment_without_active_assigned_technicians_notifies_gerencia(): void
    {
        $reservation = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$reservation->id}/aprobar")->assertSessionHas('success');
        $this->tecnico->update(['is_active' => false]);
        $inactiveManager = $this->makeUser('gerente', ['is_active' => false]);
        $payment = $reservation->fresh()->payment;
        $voucher = "/voucher/{$payment->id}";
        $receive = "/pagos/{$payment->id}/recibir-efectivo";

        $this->actingAs($this->externo)->post("/pagos/{$payment->id}/elegir-efectivo")->assertRedirect($voucher);
        $this->get($voucher)->assertOk()->assertDontSee($receive);
        foreach ([$this->tecnico, $inactiveManager] as $user) {
            $this->assertFalse($user->notifications()->where('type', CashCollectionPending::class)->exists());
        }

        $notice = $this->gerente->unreadNotifications()->where('type', CashCollectionPending::class)->sole();
        $bellLink = "/notificaciones/{$notice->id}/ir";
        $this->actingAs($this->gerente)->get('/dashboard-gerente')->assertOk()
            ->assertSee('href="' . $bellLink . '"', false)
            ->assertSee('Cobro en efectivo pendiente')
            ->assertSee("Voucher {$payment->voucher_code} · Bs. 50.00");
        $this->get($bellLink)->assertRedirect($voucher);
        $this->assertNotNull($notice->fresh()->read_at);
        $this->get($voucher)->assertOk()->assertSee('action="' . $receive . '"', false);
        $this->from($voucher)->post($receive)->assertRedirect($voucher)->assertSessionHas('success');
        $this->assertSame($this->gerente->id, $payment->fresh()->received_by);
        $this->assertSame('confirmada', $reservation->fresh()->status);
        $this->assertSame(1, $this->externo->unreadNotifications()->where('type', PaymentValidated::class)->count());
    }

    public function test_technician_dashboard_cards_link_to_matching_filtered_lists(): void
    {
        $unassigned = Resource::create(['name' => 'Sala sin asignación', 'type' => 'sala', 'status' => 'disponible']);
        $this->free->update(['status' => 'inactivo']);
        $this->pending(['recurrence_group_id' => 'dashboard-pending']);
        $this->pending(['recurrence_group_id' => 'dashboard-pending', 'reservation_date' => $this->monday(2)]);
        $waiting = $this->pending(['status' => 'aprobada_pago_pendiente']);
        $confirmed = $this->pending(['status' => 'confirmada', 'recurrence_group_id' => 'dashboard-confirmed']);
        $this->pending(['status' => 'cancelada', 'recurrence_group_id' => 'dashboard-confirmed', 'reservation_date' => $this->monday(2)]);
        $hidden = $this->pending(['resource_id' => $unassigned->id]);

        $dashboard = $this->actingAs($this->tecnico)->get('/dashboard-tecnico')->assertOk();
        $dashboard->assertViewHas('totalRecursos', 2)->assertSee('href="/recursos?asignados=1"', false);
        $this->get('/recursos?asignados=1')->assertOk()->assertSee('<h3>Recursos</h3>', false)->assertSee($this->free->name)
            ->assertDontSee($unassigned->name)->assertViewHas('resources', fn ($rows) => $rows->count() === $dashboard->viewData('totalRecursos'));
        $this->get('/recursos')->assertOk()->assertSee($unassigned->name);

        foreach ([
            'pendiente' => ['pendientes', 'Solicitudes pendientes de aprobación', null],
            'aprobada_pago_pendiente' => ['esperandoPago', 'Solicitudes aprobadas con pago pendiente', $waiting->id],
            'confirmada' => ['confirmadas', 'Solicitudes confirmadas', $confirmed->id],
        ] as $status => [$counter, $title, $expectedId]) {
            $url = '/reservas?estado=' . $status;
            $dashboard->assertViewHas($counter, 1)->assertSee('href="' . $url . '"', false);
            $list = $this->get($url)->assertOk()->assertSee($title);
            $rows = $list->viewData('requestRows');
            $this->assertCount($dashboard->viewData($counter), $rows);
            $this->assertSame($status, $rows->first()->status);
            $this->assertNotSame($hidden->id, $rows->first()->id);
            if ($expectedId !== null) {
                $this->assertSame($expectedId, $rows->first()->id);
            }
        }

        $this->get('/reservas?estado=confirmada')->assertOk()->assertSee('2 fechas')->assertSee('Cancelada');
    }

    public function test_a_reservation_cannot_be_approved_or_rejected_twice(): void
    {
        $r = $this->pending();
        $path = "/reservas/{$r->id}/aprobar";
        $this->actingAs($this->tecnico)->get('/reservas')->assertOk()
            ->assertSee('action="' . $path . '" method="POST" data-submit-once>', false)
            ->assertDontSee('confirm(', false);

        $this->from('/reservas')->post($path)->assertRedirect('/reservas')->assertSessionHas('success');
        $this->get('/reservas')->assertSee('Reserva aprobada correctamente.');
        $this->post($path)->assertSessionHas('error');
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/rechazar")->assertSessionHas('error');
        $this->assertSame(1, Payment::count());
    }

    public function test_rejecting_releases_the_slot(): void
    {
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/rechazar", ['rejected_reason' => 'Mantenimiento']);

        $this->assertSame('rechazada', $r->fresh()->status);
        $this->actingAs($this->externo)->post('/reservas', $this->payload())->assertSessionHas('success');
    }

    public function test_full_payment_flow_with_observation_and_validation(): void
    {
        Storage::fake('public');
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $payment = $r->fresh()->payment;

        // El usuario no puede validar su propio pago.
        $this->actingAs($this->externo)->post("/pagos/{$payment->id}/validar")->assertForbidden();

        // Carga de comprobante -> En revisión.
        $this->actingAs($this->externo)->post("/qr/{$payment->id}/confirmar", ['comprobante' => UploadedFile::fake()->image('c.png')])
            ->assertRedirect("/voucher/{$payment->id}");
        $this->assertSame('en_revision', $payment->fresh()->status);
        $this->assertSame(Payment::DIGITAL, $payment->fresh()->method);
        $this->assertSame(1, $payment->receipts()->count());
        $this->assertSame('aprobada_pago_pendiente', $r->fresh()->status);
        $this->get('/reservas')->assertOk()->assertDontSee('Elegir método de pago');

        // Mientras está en revisión no se puede subir otro.
        $this->actingAs($this->externo)->post("/qr/{$payment->id}/confirmar", ['comprobante' => UploadedFile::fake()->image('d.png')])
            ->assertSessionHas('error');

        // Observar exige motivo.
        $this->actingAs($this->gerente)->get('/pagos')->assertOk()
            ->assertSee('action="/pagos/' . $payment->id . '/observar" method="POST" data-submit-once>', false)
            ->assertSee('action="/pagos/' . $payment->id . '/rechazar" method="POST" data-submit-once>', false)
            ->assertSee('name="review_note"', false)
            ->assertDontSee('confirm(', false);
        $this->actingAs($this->gerente)->post("/pagos/{$payment->id}/observar", [])->assertSessionHasErrors('review_note');
        $this->actingAs($this->gerente)->post("/pagos/{$payment->id}/observar", ['review_note' => 'Monto ilegible'])->assertSessionHas('success');
        $this->assertSame('observado', $payment->fresh()->status);
        $this->assertSame('aprobada_pago_pendiente', $r->fresh()->status);

        // Nuevo comprobante dentro del plazo; se conserva el historial.
        $this->actingAs($this->externo)->post("/qr/{$payment->id}/confirmar", ['comprobante' => UploadedFile::fake()->image('e.png')]);
        $this->assertSame('en_revision', $payment->fresh()->status);
        $this->assertSame(2, $payment->receipts()->count());

        $this->actingAs($this->gerente)->post("/pagos/{$payment->id}/rechazar", ['review_note' => 'Comprobante incorrecto'])
            ->assertSessionHas('success');
        $this->assertSame('rechazado', $payment->fresh()->status);
        $this->actingAs($this->externo)->post("/qr/{$payment->id}/confirmar", ['comprobante' => UploadedFile::fake()->image('f.png')])
            ->assertRedirect("/voucher/{$payment->id}");
        $this->assertSame(3, $payment->receipts()->count());

        // Validación por el gerente -> Confirmada con código de acceso.
        $path = "/pagos/{$payment->id}/validar";
        $this->actingAs($this->gerente)->get('/pagos')->assertOk()
            ->assertSee('action="' . $path . '" method="POST" data-submit-once>', false)
            ->assertSee('type="submit" class="btn btn-sm btn-success">Validar</button>', false)
            ->assertDontSee('confirm(', false);
        $this->from('/pagos')->post($path, ['validated_by' => $this->tecnico->id])->assertRedirect('/pagos')->assertSessionHas('success');
        $this->get('/pagos')->assertSee('Pago validado correctamente. La reserva quedó confirmada.');
        $payment->refresh();
        $r->refresh();
        $this->assertSame('validado', $payment->status);
        $this->assertSame($this->gerente->id, $payment->validated_by);
        $this->assertNull($payment->received_by);
        $this->assertNotNull($payment->validated_at);
        $this->assertSame('confirmada', $r->status);
        $this->assertNotNull($r->access_code);
        foreach (["/qr/{$payment->id}", "/voucher/{$payment->id}"] as $url) {
            $this->get($url)->assertOk()->assertSee('<strong>Validado por:</strong> ' . e($this->gerente->name), false)->assertDontSee('Recibido por');
        }

        // No se valida dos veces.
        $this->actingAs($this->gerente)->post("/pagos/{$payment->id}/validar")->assertSessionHas('error');
    }

    public function test_cannot_validate_without_a_receipt(): void
    {
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");

        $this->actingAs($this->gerente)->post('/pagos/' . $r->fresh()->payment->id . '/validar')->assertSessionHas('error');
        $this->assertSame('aprobada_pago_pendiente', $r->fresh()->status);
    }

    public function test_externo_cannot_open_or_pay_another_users_payment(): void
    {
        Storage::fake('public');
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $payment = $r->fresh()->payment;
        $intruder = $this->makeUser('externo');

        $this->actingAs($intruder)->get("/qr/{$payment->id}")->assertForbidden();
        $this->actingAs($intruder)->get("/voucher/{$payment->id}")->assertForbidden();
        $this->actingAs($intruder)->post("/qr/{$payment->id}/confirmar", ['comprobante' => UploadedFile::fake()->image('c.png')])->assertForbidden();
    }

    public function test_receipt_must_be_an_image_or_pdf(): void
    {
        Storage::fake('public');
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");

        $this->actingAs($this->externo)->post('/qr/' . $r->fresh()->payment->id . '/confirmar', [
            'comprobante' => UploadedFile::fake()->create('virus.exe', 10),
        ])->assertSessionHasErrors('comprobante');
    }

    public function test_expired_pending_requests_release_the_slot(): void
    {
        $r = $this->pending();
        \Carbon\Carbon::setTestNow(now()->addHours(49));

        app(ReservationService::class)->runLifecycle();

        $this->assertSame('expirada', $r->fresh()->status);
        $this->assertCount(1, $this->externo->notifications);
    }

    public function test_unpaid_approved_reservations_expire_but_receipts_in_review_do_not(): void
    {
        Storage::fake('public');
        $a = $this->pending();
        $b = $this->pending(['start_time' => '14:00', 'end_time' => '15:00']);
        $this->actingAs($this->tecnico)->post("/reservas/{$a->id}/aprobar");
        $this->actingAs($this->tecnico)->post("/reservas/{$b->id}/aprobar");

        // b sube comprobante; a no.
        $this->actingAs($this->externo)->post('/qr/' . $b->fresh()->payment->id . '/confirmar', ['comprobante' => UploadedFile::fake()->image('c.png')]);

        \Carbon\Carbon::setTestNow(now()->addHours(25));
        app(ReservationService::class)->runLifecycle();

        $this->assertSame('expirada', $a->fresh()->status);
        $this->assertSame('aprobada_pago_pendiente', $b->fresh()->status);
    }

    public function test_past_confirmed_reservations_become_completed(): void
    {
        $r = $this->pending(['resource_id' => $this->free->id]);
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");

        \Carbon\Carbon::setTestNow($this->monday() . ' 12:00:00');
        app(ReservationService::class)->runLifecycle();

        $this->assertSame('completada', $r->fresh()->status);
    }

    public function test_expire_command_runs(): void
    {
        $this->pending();
        \Carbon\Carbon::setTestNow(now()->addDays(10));

        $this->artisan('reservations:expire')->assertSuccessful();
        $this->assertSame('expirada', Reservation::first()->status);
    }

    public function test_pending_holding_the_slot_is_configurable(): void
    {
        config(['cistep.pending_holds_slot' => false]);
        $this->pending();

        $this->actingAs($this->makeUser('externo'))->post('/reservas', $this->payload())->assertSessionHas('success');
    }
}
