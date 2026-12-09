<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\PaymentReceipt;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PrivateReceiptsTest extends CistepTestCase
{
    private function paymentWithReceipt(?UploadedFile $file = null): Payment
    {
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $payment = $r->fresh()->payment;

        $this->actingAs($this->externo)->post("/qr/{$payment->id}/confirmar", ['comprobante' => $file ?? UploadedFile::fake()->image('c.png')])
            ->assertSessionHasNoErrors();

        return $payment->fresh();
    }

    public function test_receipt_is_stored_privately_with_a_random_name(): void
    {
        $payment = $this->paymentWithReceipt(UploadedFile::fake()->image('mi comprobante.png'));

        Storage::disk('local')->assertExists($payment->comprobante_path);
        $this->assertEmpty(Storage::disk('public')->allFiles());
        $this->assertStringStartsWith('comprobantes/', $payment->comprobante_path);
        $this->assertStringNotContainsString('mi comprobante', $payment->comprobante_path);
        $this->assertMatchesRegularExpression('/\.(png|jpg|pdf)$/', $payment->comprobante_path);
    }

    public function test_only_the_owner_and_the_gerente_can_open_a_receipt(): void
    {
        $payment = $this->paymentWithReceipt();
        $receipt = $payment->receipts->first();
        $url = "/comprobantes/{$receipt->id}";

        $this->actingAs($this->externo)->get($url)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->gerente)->get($url)->assertOk();

        $this->actingAs($this->makeUser('externo'))->get($url)->assertForbidden();
        $this->actingAs($this->tecnico)->get($url)->assertForbidden();
        $this->actingAs($this->admin)->get($url)->assertForbidden();

        auth()->logout();
        session()->flush();
        $this->get($url)->assertRedirect('/');
    }

    public function test_direct_public_links_do_not_expose_receipts(): void
    {
        $payment = $this->paymentWithReceipt();

        // /storage/... apunta a public/storage, que ya no contiene comprobantes.
        $this->assertFalse(Storage::disk('public')->exists($payment->comprobante_path));
        // La ruta /storage del disco local de Laravel solo responde a URLs firmadas: sin firma no entrega nada.
        $this->assertContains($this->get('/storage/' . $payment->comprobante_path)->getStatusCode(), [403, 404]);
        $this->assertContains($this->get('/storage/comprobantes/' . basename($payment->comprobante_path))->getStatusCode(), [403, 404]);
    }

    public function test_pdf_is_accepted_and_served_with_hardening_headers(): void
    {
        $pdf = UploadedFile::fake()->createWithContent('pago.pdf', "%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF");
        $payment = $this->paymentWithReceipt($pdf);

        $this->assertStringEndsWith('.pdf', $payment->comprobante_path);
        $res = $this->actingAs($this->gerente)->get('/comprobantes/' . $payment->receipts->first()->id)->assertOk();
        $this->assertStringContainsString('sandbox', $res->headers->get('Content-Security-Policy'));
    }

    /** Archivo REAL en disco (los falsos de Laravel deducen el tipo por la extensión, no por el contenido). */
    private function realFile(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'cst');
        file_put_contents($path, $content);

        return new UploadedFile($path, $name, null, null, true);
    }

    public function test_executable_or_disguised_files_are_rejected(): void
    {
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $id = $r->fresh()->payment->id;

        foreach ([
            'shell.php' => '<?php system($_GET["c"]);',
            'truco.png' => '<?php echo 1;',                 // extensión falsa: el contenido no es una imagen
            'truco.pdf' => 'no soy un pdf',
            'script.html' => '<script>alert(1)</script>',
        ] as $name => $content) {
            $this->actingAs($this->externo)->post("/qr/{$id}/confirmar", ['comprobante' => $this->realFile($name, $content)])
                ->assertSessionHasErrors('comprobante');
        }
        $this->actingAs($this->externo)->post("/qr/{$id}/confirmar", ['comprobante' => UploadedFile::fake()->image('grande.png')->size(5000)])
            ->assertSessionHasErrors('comprobante');

        $this->assertSame(0, PaymentReceipt::count());
        $this->assertEmpty(Storage::disk('local')->allFiles('comprobantes'));
    }

    public function test_pages_link_receipts_through_the_protected_route(): void
    {
        $payment = $this->paymentWithReceipt();
        $id = $payment->receipts->first()->id;

        $this->actingAs($this->gerente)->get('/pagos')->assertOk()->assertSee("/comprobantes/{$id}", false)->assertDontSee('/storage/', false);
        $this->actingAs($this->externo)->get("/voucher/{$payment->id}")->assertOk()->assertSee("/comprobantes/{$id}", false);
    }

    public function test_migration_moves_legacy_public_receipts_to_private_storage(): void
    {
        $payment = $this->paymentWithReceipt();
        Storage::disk('local')->delete($payment->comprobante_path);
        Storage::disk('public')->put($payment->comprobante_path, 'legacy-bytes');

        (require base_path('database/migrations/2026_12_01_000001_resource_images_and_private_receipts.php'))->up();

        $this->assertSame('legacy-bytes', Storage::disk('local')->get($payment->comprobante_path));
        $this->assertFalse(Storage::disk('public')->exists($payment->comprobante_path));
        $this->assertSame(1, DB::table('payment_receipts')->count());   // el registro se conserva
    }
}
