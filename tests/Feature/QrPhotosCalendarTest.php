<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Resource;
use App\Support\QrCode;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class QrPhotosCalendarTest extends CistepTestCase
{
    private function confirmedMulti(): Reservation
    {
        $this->actingAs($this->externo)->post('/reservas', [
            'resource_ids' => [$this->lab->id, $this->free->id], 'reservation_type' => 'unica',
            'reservation_date' => $this->monday(), 'start_time' => '09:00', 'end_time' => '11:30', 'activity' => 'Taller',
        ]);
        $r = Reservation::first();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $p = $r->fresh()->payment;
        $this->actingAs($this->externo)->post("/qr/{$p->id}/confirmar", ['comprobante' => UploadedFile::fake()->image('c.png')]);
        $this->actingAs($this->gerente)->post("/pagos/{$p->id}/validar");

        return $r->fresh();
    }

    // ------------------------------------------------------------------ QR
    public function test_qr_generator_builds_valid_matrices_without_external_libraries(): void
    {
        $m = QrCode::matrix('A');
        $this->assertCount(21, $m, 'versión 1 = 21×21');
        $this->assertCount(21, $m[0]);
        // Patrón buscador de la esquina superior izquierda (7×7: borde oscuro, anillo claro, centro oscuro).
        $this->assertTrue($m[0][0] && $m[0][6] && $m[6][0] && $m[6][6] && $m[3][3]);
        $this->assertFalse($m[1][1] && $m[1][2]);
        $this->assertSame(QrCode::matrix('CISTEP|DEMO'), QrCode::matrix('CISTEP|DEMO'), 'determinista');
        $this->assertGreaterThan(21, count(QrCode::matrix(str_repeat('x', 100))), 'sube de versión con más datos');
    }

    public function test_qr_svg_is_well_formed_and_too_long_text_is_rejected(): void
    {
        $svg = QrCode::svg('CISTEP|DEMO|X');
        $xml = simplexml_load_string($svg);
        $this->assertNotFalse($xml);
        $this->assertSame('svg', $xml->getName());
        $this->assertStringNotContainsString('http://', str_replace('http://www.w3.org/2000/svg', '', $svg), 'sin enlaces externos');

        $this->expectException(\InvalidArgumentException::class);
        QrCode::matrix(str_repeat('x', 400));
    }

    public function test_confirmed_request_shows_a_working_qr_modal_with_basic_info_and_download(): void
    {
        $r = $this->confirmedMulti();
        $html = $this->actingAs($this->externo)->get('/reservas')->assertOk()->getContent();

        $this->assertStringContainsString('Ver QR de acceso', $html);
        $this->assertStringContainsString('id="modal-qr' . $r->id . '"', $html);
        $this->assertMatchesRegularExpression('/id="svg-qr' . $r->id . '".*?<svg/s', $html, 'el QR se incrusta como SVG en el servidor');
        $this->assertStringContainsString($r->access_code, $html);
        $this->assertStringContainsString('Una sola solicitud con 2 recursos', $html);
        $this->assertStringContainsString('cistepDownloadQr', $html, 'descarga como imagen');
        $this->assertStringContainsString('QR de demostración', $html);
        $this->assertStringContainsString('No es un QR bancario', $html);
        $this->assertStringNotContainsString('cdn.jsdelivr.net/npm/qrcode', $html, 'ya no depende de una librería externa');
    }

    public function test_qr_payload_identifies_the_whole_request_without_personal_data(): void
    {
        $r = $this->confirmedMulti();
        $payload = $r->qrPayload();
        $this->assertStringStartsWith('CISTEP|DEMO|' . $r->access_code . '|2R|', $payload);
        $this->assertStringNotContainsString($this->externo->email, $payload);
        $this->assertStringNotContainsString($this->externo->name, $payload);
    }

    public function test_missing_or_invalid_bank_qr_disables_uploads_and_keeps_cash_available(): void
    {
        $this->assertFalse(config('cistep.payment_demo_mode'));
        config(['cistep.payment_instructions' => 'Instrucciones de transferencia de prueba']);
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $p = $r->fresh()->payment;
        $attributes = $p->getAttributes();
        $url = "/qr/{$p->id}";
        $disk = Storage::disk('local');
        $disk->put('payment/qr-invalido.png', 'Archivo de texto');
        $this->actingAs($this->externo);

        foreach ([null, 'payment/qr-ausente.png', 'payment/qr-invalido.png'] as $file) {
            config(['cistep.bank_qr_file' => $file]);

            $this->get("{$url}?metodo=qr")->assertOk()
                ->assertSee('Pago por QR no disponible')
                ->assertSee('disabled>Pagar por QR', false)
                ->assertSee('>Pagar en efectivo</button>', false)
                ->assertDontSee('/qr-banco', false)
                ->assertDontSee('Instrucciones de transferencia de prueba')
                ->assertDontSee('name="comprobante"', false);
            $this->get('/qr-banco')->assertNotFound();

            $this->post("{$url}/confirmar", [
                'comprobante' => UploadedFile::fake()->image('c.png'),
                'payment_demo_mode' => 1,
            ])
                ->assertRedirect($url)
                ->assertSessionHas('error');

            $this->assertSame($attributes, $p->fresh()->getAttributes());
            $this->assertSame('aprobada_pago_pendiente', $r->fresh()->status);
            $this->assertDatabaseCount('payment_receipts', 0);
            $this->assertEmpty($disk->allFiles('comprobantes'));
        }
    }

    public function test_selecting_bank_qr_reveals_the_form_and_submits_receipts_for_review(): void
    {
        config(['cistep.payment_instructions' => 'Instrucciones de transferencia de prueba']);
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $p = $r->fresh()->payment;
        $url = "/qr/{$p->id}";
        $qrUrl = "{$url}?metodo=qr";

        $this->actingAs($this->externo)->get($url)->assertOk()
            ->assertSeeInOrder(['Detalle de la solicitud', 'Total a pagar', 'Plazo para pagar', 'Elige cómo pagar'])
            ->assertSee('Pagar por QR')
            ->assertSee('Pagar en efectivo')
            ->assertDontSee('disabled>Pagar por QR', false)
            ->assertDontSee('name="comprobante"', false)
            ->assertDontSee('/qr-banco', false)
            ->assertDontSee('Instrucciones de transferencia de prueba');

        $this->get($qrUrl)->assertOk()
            ->assertSee('/qr-banco', false)
            ->assertSee('Instrucciones de transferencia de prueba')
            ->assertSee('name="comprobante"', false)
            ->assertSee('Enviar comprobante');
        $this->get('/qr-banco')->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->from($url)->post("{$url}/confirmar", ['comprobante' => UploadedFile::fake()->create('invalido.txt')])
            ->assertRedirect($url)
            ->assertSessionHasErrors('comprobante');
        $this->get($url)->assertOk()
            ->assertSee('name="comprobante"', false)
            ->assertSee('El comprobante debe ser JPG, PNG o PDF.');
        $this->assertDatabaseCount('payment_receipts', 0);
        $this->assertEmpty(Storage::disk('local')->allFiles('comprobantes'));

        $this->from($qrUrl)->post("{$url}/confirmar", ['comprobante' => UploadedFile::fake()->image('c.png')])
            ->assertRedirect("/voucher/{$p->id}");
        $p->refresh();
        Storage::disk('local')->assertExists($p->comprobante_path);
        $this->assertSame('en_revision', $p->status);
        $this->assertSame('en_revision', $p->receipts()->sole()->status);
        $this->assertSame('aprobada_pago_pendiente', $r->fresh()->status);
        $this->get("/voucher/{$p->id}")->assertOk()
            ->assertSee('En revisión')
            ->assertSee('QR interno de identificación del voucher');
    }

    public function test_admin_can_enable_simulated_digital_payments_without_a_bank_qr(): void
    {
        config(['cistep.bank_qr_file' => null]);
        $settings = [
            'review_hours' => 24,
            'payment_hours' => 12,
            'cancel_min_hours' => 6,
            'opening' => '07:00',
            'closing' => '20:00',
            'country_code' => '591',
            'payment_instructions' => 'Instrucciones bancarias de prueba',
        ];

        $this->actingAs($this->admin)->get('/configuracion')->assertOk()
            ->assertSee('Modo de demostración del pago digital');
        $this->put('/configuracion', $settings + ['payment_demo_mode' => 1])->assertSessionHas('success');
        $this->assertDatabaseHas('settings', ['key' => 'payment_demo_mode', 'value' => '1']);

        $reservation = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$reservation->id}/aprobar")->assertSessionHas('success');
        $payment = $reservation->fresh()->payment;
        $url = "/qr/{$payment->id}";
        $selected = "{$url}?metodo=qr";
        $voucher = "/voucher/{$payment->id}";
        $this->actingAs($this->externo)->get($url)->assertOk()
            ->assertSee('Pagar por QR')
            ->assertDontSee('Pago por QR no disponible')
            ->assertDontSee('name="comprobante"', false);
        $this->get($selected)->assertOk()
            ->assertSee('id="titulo-pago-qr" class="fw-bold">Pago por QR</h5>', false)
            ->assertDontSee('Pago simulado. No realices ninguna transferencia')
            ->assertSee('Adjunta un comprobante de prueba')
            ->assertSee('name="comprobante"', false)
            ->assertDontSee('/qr-banco', false)
            ->assertDontSee('Instrucciones bancarias de prueba');

        $this->from($selected)->post("{$url}/confirmar", ['comprobante' => UploadedFile::fake()->image('prueba.png')])
            ->assertRedirect($voucher);
        $this->assertSame('en_revision', $payment->fresh()->status);
        $receipt = $payment->receipts()->sole();
        $this->assertSame('en_revision', $receipt->status);
        Storage::disk('local')->assertExists($receipt->path);
        $this->assertSame('aprobada_pago_pendiente', $reservation->fresh()->status);

        $this->actingAs($this->admin)->put('/configuracion', $settings)->assertSessionHas('success');
        $this->assertDatabaseHas('settings', ['key' => 'payment_demo_mode', 'value' => '0']);
        $this->assertFalse(config('cistep.payment_demo_mode'));

        $this->actingAs($this->gerente)->get('/pagos')->assertOk()->assertSee($payment->voucher_code)->assertSee('En revisión');
        $this->from('/pagos')->post("/pagos/{$payment->id}/validar")->assertSessionHas('success');
        $this->assertSame('validado', $payment->fresh()->status);
        $this->assertSame('confirmada', $reservation->fresh()->status);

        $second = $this->pending(['reservation_date' => $this->monday(2)]);
        $this->actingAs($this->tecnico)->post("/reservas/{$second->id}/aprobar")->assertSessionHas('success');
        $secondPayment = $second->fresh()->payment;
        $secondUrl = "/qr/{$secondPayment->id}";
        $this->actingAs($this->externo)->get("{$secondUrl}?metodo=qr")->assertOk()
            ->assertSee('Pago por QR no disponible')->assertSee('disabled>Pagar por QR', false)
            ->assertDontSee('name="comprobante"', false);
        $this->post("{$secondUrl}/confirmar", ['comprobante' => UploadedFile::fake()->image('prueba.png')])
            ->assertRedirect($secondUrl)->assertSessionHas('error');
        $this->assertSame('sin_comprobante', $secondPayment->fresh()->status);
        $this->assertDatabaseCount('payment_receipts', 1);
        $this->assertSame([$receipt->path], Storage::disk('local')->allFiles('comprobantes'));
    }

    public function test_voucher_qr_is_generated_locally(): void
    {
        $this->actingAs($this->externo)->post('/reservas', $this->payload());
        $r = Reservation::first();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $html = $this->actingAs($this->externo)->get('/voucher/' . $r->fresh()->payment->id)->assertOk()->getContent();
        $this->assertStringContainsString('<svg', $html);
        $this->assertStringNotContainsString('qrcode.min.js', $html);
    }

    // ------------------------------------------------------------------ Fotos
    private function form(array $over = []): array
    {
        return $over + ['name' => 'Lab Nuevo', 'type' => 'laboratorio', 'status' => 'disponible', 'hourly_rate' => 10,
            'opening_time' => '08:00', 'closing_time' => '18:00', 'open_days' => [1, 2, 3, 4, 5]];
    }

    public function test_technician_uploads_several_photos_picks_the_cover_and_features_are_saved(): void
    {
        $files = [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.webp', 800, 600), UploadedFile::fake()->image('c.png', 800, 600)];
        $this->actingAs($this->tecnico)->post('/recursos', $this->form(['images' => $files, 'cover_index' => 2, 'features' => "Proyector\nAire"]))
            ->assertSessionHas('success');

        $r = Resource::where('name', 'Lab Nuevo')->first();
        $this->assertCount(3, $r->images);
        $this->assertSame('c.png', $r->images->first()->original_name, 'la portada elegida va primero');
        $this->assertSame(1, $r->images()->where('is_cover', true)->count());
        $this->assertSame("Proyector\nAire", $r->features);
        $this->assertContains($this->tecnico->id, $r->technicians->pluck('id')->all());
    }

    public function test_photos_are_shown_in_catalog_detail_and_reservation_form_with_placeholder_fallback(): void
    {
        $this->actingAs($this->tecnico)->put("/recursos/{$this->lab->id}", $this->form(['name' => 'Lab Redes', 'images' => [UploadedFile::fake()->image('a.jpg', 800, 600), UploadedFile::fake()->image('b.jpg', 800, 600)]]));
        $img = $this->lab->fresh()->images->first();

        foreach (['admin', 'gerente', 'tecnico', 'externo'] as $rol) {
            $this->actingAs($this->$rol)->get('/recursos')->assertOk()->assertSee('/recursos/imagen/' . $img->id, false);
            $this->actingAs($this->$rol)->get('/recursos/' . $this->lab->id)->assertOk()->assertSee('/recursos/imagen/' . $img->id, false)->assertSee('Lab Redes');
        }
        // Formulario de reserva: el recurso con foto la muestra y el que no tiene usa la imagen predeterminada.
        $html = $this->actingAs($this->externo)->get('/reservas')->getContent();
        $this->assertStringContainsString('/recursos/imagen/' . $img->id, $html);
        $this->assertStringContainsString('data:image/svg+xml', $html);
        // Detalle de un recurso sin fotos: imagen predeterminada.
        $this->actingAs($this->externo)->get('/recursos/' . $this->free->id)->assertOk()->assertSee('data:image/svg+xml', false)->assertSee('imagen predeterminada');
    }

    public function test_resource_detail_shows_features_rate_schedule_and_status(): void
    {
        $this->free->update(['features' => "Proyector\nSonido", 'status' => 'disponible']);
        $this->actingAs($this->externo)->get('/recursos/' . $this->free->id)->assertOk()
            ->assertSee('Proyector')->assertSee('Gratuito')->assertSee('Disponible')->assertSee('Reservar');
    }

    public function test_demo_images_are_local_and_attach_once(): void
    {
        $r = Resource::create(['name' => 'Laboratorio de Redes', 'type' => 'laboratorio', 'status' => 'disponible', 'hourly_rate' => 0]);
        $this->assertSame(1, \App\Support\DemoImages::attach());
        $this->assertSame(0, \App\Support\DemoImages::attach(), 'no duplica');
        $this->assertCount(1, $r->fresh()->images);
        $this->actingAs($this->externo)->get($r->fresh()->images->first()->url())->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        foreach (\App\Support\DemoImages::MAP as $slug) {
            $this->assertFileExists(database_path("seeders/demo-images/$slug.jpg"));
        }
    }

    // ------------------------------------------------------------------ Calendario en español
    public function test_app_locale_and_timezone_are_spanish_and_la_paz(): void
    {
        $this->assertSame('es', app()->getLocale());
        $this->assertSame('America/La_Paz', config('app.timezone'));
        $this->assertSame('marzo', \Carbon\Carbon::parse('2027-03-10')->translatedFormat('F'));
    }

    public function test_calendar_is_fully_in_spanish_in_every_view(): void
    {
        $html = $this->actingAs($this->externo)->get('/calendario?vista=mes&fecha=2027-03-10')->assertOk()->getContent();
        foreach (['marzo 2027', 'Hoy', 'Anterior', 'Siguiente', 'Día', 'Semana', 'Mes', 'Agenda', 'Lun', 'Mié', 'Dom'] as $t) {
            $this->assertStringContainsString($t, $html, "falta «{$t}»");
        }
        foreach (['March', 'Monday', 'Tuesday', 'Wednesday', 'Previous', 'Next', 'Today', 'Week'] as $t) {
            $this->assertStringNotContainsString($t, $html, "texto en inglés: «{$t}»");
        }
        $this->actingAs($this->externo)->get('/calendario?vista=dia&fecha=2027-03-10')->assertOk()->assertSee('miércoles 10 de marzo 2027')->assertSee('09:00');
        $this->actingAs($this->externo)->get('/calendario?vista=semana&fecha=2027-03-10')->assertOk()->assertSee('mié. 10/03');
        $this->actingAs($this->externo)->get('/calendario?vista=agenda&fecha=2027-03-10')->assertOk()->assertSee('Próximos 30 días');
    }

    public function test_calendar_shows_multi_resource_requests_on_each_resource_and_blocks(): void
    {
        $this->actingAs($this->externo)->post('/reservas', [
            'resource_ids' => [$this->lab->id, $this->free->id], 'reservation_type' => 'unica',
            'reservation_date' => $this->monday(), 'start_time' => '09:00', 'end_time' => '11:30', 'activity' => 'Taller',
        ]);
        $html = $this->actingAs($this->tecnico)->get('/calendario?vista=agenda&fecha=' . $this->monday())->assertOk()->getContent();
        $this->assertSame(2, substr_count($html, '09:00 - 11:30'), 'una fila por recurso ocupado');
        $this->assertStringContainsString('Lab Redes', $html);
        $this->assertStringContainsString('Sala Libre', $html);
    }

    // ------------------------------------------------------------------ Roles, cuentas y configuración
    public function test_admin_manages_accounts_and_settings_but_not_resources(): void
    {
        $this->actingAs($this->admin)->get('/configuracion')->assertOk()->assertSee('Configuración general')->assertSee('Estado del sistema');
        $this->actingAs($this->admin)->get('/usuarios')->assertOk()->assertSee('Desactivar');

        $this->actingAs($this->admin)->put('/configuracion', [
            'review_hours' => 24, 'payment_hours' => 12, 'cancel_min_hours' => 6, 'pending_holds_slot' => 1,
            'opening' => '07:00', 'closing' => '20:00', 'country_code' => '591', 'payment_instructions' => 'Banco de prueba',
        ])->assertSessionHas('success');
        $this->assertSame('24', \App\Support\Settings::all()['review_hours']);
        $this->actingAs($this->admin)->put('/configuracion', ['review_hours' => 0])->assertSessionHasErrors('review_hours');

        foreach (['tecnico', 'gerente', 'externo'] as $rol) {
            $this->actingAs($this->$rol)->put('/configuracion', ['review_hours' => 5])->assertForbidden();
        }
        $this->actingAs($this->admin)->post('/recursos', $this->form())->assertForbidden();
    }

    public function test_general_hours_default_new_resources_and_preserve_existing_hours(): void
    {
        $this->lab->update(['opening_time' => '09:30', 'closing_time' => '17:30']);
        $this->actingAs($this->admin)->put('/configuracion', [
            'review_hours' => 24, 'payment_hours' => 12, 'cancel_min_hours' => 6, 'pending_holds_slot' => 1,
            'opening' => '07:15', 'closing' => '19:45', 'country_code' => '591',
        ])->assertSessionHas('success');

        $this->assertDatabaseHas('settings', ['key' => 'opening', 'value' => '07:15']);
        $this->assertDatabaseHas('settings', ['key' => 'closing', 'value' => '19:45']);
        $page = $this->actingAs($this->tecnico)->get('/recursos')->assertOk();
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $html = new \DOMXPath($dom);
        $new = [];
        foreach (['opening_time' => '07:15', 'closing_time' => '19:45'] as $field => $expected) {
            $new[$field] = $html->query("//*[@id='modalCrearRecurso']//input[@name='$field']")->item(0)->getAttribute('value');
            $this->assertSame($expected, $new[$field]);
            $edit = $html->query("//*[@id='modalEditar{$this->lab->id}']//input[@name='$field']")->item(0)->getAttribute('value');
            $this->assertSame($this->lab->$field, $edit);
        }

        $this->post('/recursos', $this->form($new))->assertSessionHas('success');
        $this->assertDatabaseHas('resources', ['name' => 'Lab Nuevo'] + $new);
        $this->assertDatabaseHas('resources', ['id' => $this->lab->id, 'opening_time' => '09:30', 'closing_time' => '17:30']);
    }

    public function test_admin_can_deactivate_and_reactivate_accounts_and_inactive_users_cannot_log_in(): void
    {
        $this->actingAs($this->admin)->post("/usuarios/{$this->externo->id}/estado")->assertSessionHas('success');
        $this->assertFalse((bool) $this->externo->fresh()->is_active);

        auth()->logout();
        $this->post('/login', ['email' => $this->externo->email, 'password' => 'password123'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Una sesión que ya estaba abierta también se cierra.
        $this->actingAs($this->externo->fresh())->withSession(['rol' => 'externo'])->get('/reservas')->assertRedirect();

        $this->actingAs($this->admin)->post("/usuarios/{$this->externo->id}/estado")->assertSessionHas('success');
        $this->assertTrue((bool) $this->externo->fresh()->is_active);
        auth()->logout();
        $this->post('/login', ['email' => $this->externo->email, 'password' => 'password123'])->assertRedirect('/dashboard-externo');

        // No puede desactivarse a sí mismo.
        $this->actingAs($this->admin)->post("/usuarios/{$this->admin->id}/estado")->assertSessionHas('error');
        $this->assertTrue((bool) $this->admin->fresh()->is_active);
    }

    public function test_menus_are_consistent_per_role(): void
    {
        $esperado = [
            'admin' => ['Usuarios y cuentas', 'Configuración'],
            'tecnico' => ['Recursos', 'Calendario y bloqueos'],
            'gerente' => ['Pagos y comprobantes', 'Estadísticas'],
            'externo' => ['Mis reservas', 'Mis pagos'],
        ];
        foreach ($esperado as $rol => $items) {
            $html = $this->actingAs($this->$rol)->withSession(['rol' => $rol])->get("/dashboard-$rol")->assertOk()->getContent();
            foreach ($items as $i) {
                $this->assertStringContainsString($i, $html, "{$rol}: falta «{$i}»");
            }
            $this->assertStringNotContainsString('unsplash', $html);
        }
    }
}
