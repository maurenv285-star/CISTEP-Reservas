<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Resource;
use App\Models\ResourceBlock;
use Illuminate\Http\UploadedFile;

/** Solicitudes con VARIOS recursos: una aprobación, un pago, un comprobante. */
class MultiResourceTest extends CistepTestCase
{
    private function multi(array $over = []): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->externo)->post('/reservas', $over + [
            'resource_ids' => [$this->lab->id, $this->free->id],
            'reservation_type' => 'unica',
            'reservation_date' => $this->monday(),
            'start_time' => '09:00',
            'end_time' => '11:30',
            'activity' => 'Taller conjunto',
        ]);
    }

    public function test_external_user_requests_several_resources_in_one_request(): void
    {
        $this->multi()->assertSessionHas('success');

        $this->assertSame(1, Reservation::count());
        $r = Reservation::first();
        $this->assertSame('pendiente', $r->status);
        $this->assertEqualsCanonicalizing([$this->lab->id, $this->free->id], $r->resourceIds());
        $this->assertSame($this->lab->id, $r->resource_id, 'el primero queda como recurso principal');
    }

    public function test_at_least_one_resource_is_required_and_duplicates_are_rejected(): void
    {
        $this->multi(['resource_ids' => []])->assertSessionHasErrors('resource_ids');
        $this->multi(['resource_ids' => [$this->lab->id, $this->lab->id]])->assertSessionHasErrors('resource_ids.1');
        $this->assertSame(0, Reservation::count());
    }

    public function test_availability_is_checked_for_every_resource_and_names_the_conflicting_one(): void
    {
        config(['cistep.pending_holds_slot' => true]);

        // La sala libre ya está ocupada a esa hora; el laboratorio no.
        $this->pending(['resource_id' => $this->free->id, 'user_id' => $this->makeUser('externo')->id]);

        $res = $this->multi();
        $res->assertSessionHas('error');
        $this->assertStringContainsString('Sala Libre', session('error'));
        $this->assertSame(1, Reservation::count(), 'no se crea una solicitud parcial');
    }

    public function test_maintenance_block_on_any_resource_prevents_the_request_and_names_it(): void
    {
        ResourceBlock::create(['resource_id' => $this->lab->id, 'block_date' => $this->monday(), 'start_time' => '08:00', 'end_time' => '12:00', 'type' => 'mantenimiento', 'created_by' => $this->tecnico->id]);

        $this->multi()->assertSessionHas('error');
        $this->assertStringContainsString('Lab Redes', session('error'));
        $this->assertSame(0, Reservation::count());
    }

    public function test_preview_returns_per_resource_lines_and_correct_total(): void
    {
        $json = $this->actingAs($this->externo)->postJson('/reservas/previsualizar', [
            'resource_ids' => [$this->lab->id, $this->free->id],
            'dates' => [$this->monday()],
            'start_time' => '09:00', 'end_time' => '11:30',
        ])->assertOk()->json();

        $this->assertCount(2, $json['lines']);
        $this->assertEquals(50.0, $json['total'], 'Lab 2,5 h × Bs. 20 + sala gratuita');
        $this->assertTrue($json['rows'][0]['ok']);
    }

    public function test_preview_names_the_conflicting_resource(): void
    {
        config(['cistep.pending_holds_slot' => true]);

        $this->pending(['resource_id' => $this->free->id, 'user_id' => $this->makeUser('externo')->id]);

        $row = $this->actingAs($this->externo)->postJson('/reservas/previsualizar', [
            'resource_ids' => [$this->lab->id, $this->free->id],
            'dates' => [$this->monday()], 'start_time' => '09:00', 'end_time' => '11:30',
        ])->assertOk()->json('rows.0');

        $this->assertFalse($row['ok']);
        $this->assertStringContainsString('Sala Libre', $row['reason']);
    }

    public function test_one_approval_one_payment_and_correct_total_per_resource(): void
    {
        $this->multi();
        $r = Reservation::first();

        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar")->assertSessionHas('success');

        $r = $r->fresh();
        $this->assertSame('aprobada_pago_pendiente', $r->status);
        $this->assertEquals(50.0, (float) $r->amount);
        $this->assertSame(1, \App\Models\Payment::count(), 'un solo pago para toda la solicitud');
        $this->assertEquals(50.0, (float) $r->payment->amount);

        $byResource = $r->resources->mapWithKeys(fn ($x) => [$x->id => (float) $x->pivot->amount]);
        $this->assertEquals(50.0, $byResource[$this->lab->id]);
        $this->assertEquals(0.0, $byResource[$this->free->id]);

        // La tarifa queda congelada en la solicitud aunque cambie después.
        $this->lab->update(['hourly_rate' => 99]);
        $this->assertEquals(20.0, (float) $r->fresh()->resources->firstWhere('id', $this->lab->id)->pivot->hourly_rate);
    }

    public function test_manager_validates_the_single_receipt_and_the_whole_request_is_confirmed(): void
    {
        $this->multi();
        $r = Reservation::first();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $p = $r->fresh()->payment;

        $this->actingAs($this->externo)->post("/qr/{$p->id}/confirmar", ['comprobante' => UploadedFile::fake()->image('c.png')])->assertSessionHas('success');
        $this->actingAs($this->gerente)->post("/pagos/{$p->id}/validar")->assertSessionHas('success');

        $r = $r->fresh();
        $this->assertSame('confirmada', $r->status);
        $this->assertNotEmpty($r->access_code);
        $this->assertSame(1, \App\Models\PaymentReceipt::count());
    }

    public function test_recurring_multi_resource_request_is_one_group_with_one_payment(): void
    {
        $dates = [$this->monday(1), $this->monday(2), $this->monday(3)];
        $this->multi(['reservation_type' => 'recurrente', 'dates' => $dates, 'reservation_date' => null])->assertSessionHas('success');

        $this->assertSame(3, Reservation::count());
        Reservation::all()->each(fn ($x) => $this->assertCount(2, $x->resourceIds()));
        $first = Reservation::orderBy('reservation_date')->first();

        $this->actingAs($this->tecnico)->post("/reservas/{$first->id}/aprobar")->assertSessionHas('success');
        $this->assertSame(1, \App\Models\Payment::count());
        $this->assertEquals(150.0, (float) \App\Models\Payment::first()->amount, '3 fechas × Bs. 50');
    }

    public function test_recurring_request_excludes_only_the_dates_where_any_resource_conflicts(): void
    {
        $dates = [$this->monday(1), $this->monday(2)];
        $this->pending(['resource_id' => $this->free->id, 'reservation_date' => $this->monday(2), 'user_id' => $this->makeUser('externo')->id]);

        $this->multi(['reservation_type' => 'recurrente', 'dates' => $dates, 'reservation_date' => null])->assertSessionHas('success');

        $mine = Reservation::where('user_id', $this->externo->id)->get();
        $this->assertCount(1, $mine);
        $this->assertSame($this->monday(1), substr((string) $mine->first()->reservation_date, 0, 10));
    }

    public function test_technician_assigned_to_any_resource_manages_the_request_others_cannot(): void
    {
        $this->multi();
        $r = Reservation::first();

        $soloSala = $this->makeUser('tecnico');
        $soloSala->assignedResources()->attach($this->free->id);
        $otro = $this->makeUser('tecnico');
        $otherRes = Resource::create(['name' => 'Otro', 'type' => 'sala', 'status' => 'disponible', 'hourly_rate' => 0]);
        $otro->assignedResources()->attach($otherRes->id);

        $this->actingAs($otro)->get('/reservas')->assertOk()->assertDontSee('Taller conjunto');
        $this->actingAs($otro)->post("/reservas/{$r->id}/aprobar")->assertForbidden();

        $this->actingAs($soloSala)->get('/reservas')->assertOk()->assertSee('Lab Redes')->assertSee('Sala Libre');
        $this->actingAs($soloSala)->post("/reservas/{$r->id}/aprobar")->assertSessionHas('success');
    }

    public function test_request_list_summarizes_resources_and_detail_shows_all_of_them(): void
    {
        $this->multi();
        $html = $this->actingAs($this->tecnico)->get('/reservas')->assertOk()->getContent();

        $this->assertStringContainsString('recurso(s) más', $html);
        $this->assertStringContainsString('Recursos solicitados (2)', $html);
        $this->assertStringContainsString('Sala Libre', $html);
        $this->assertStringContainsString('Aprobar', $html);
        $this->assertStringContainsString('Rechazar', $html);
    }

    public function test_reservation_form_offers_photos_and_several_resources(): void
    {
        $html = $this->actingAs($this->externo)->get('/reservas')->assertOk()->getContent();
        $this->assertStringContainsString('name="resource_ids[]"', $html);
        $this->assertSame(2, preg_match_all('/<input type="checkbox"[^>]*name="resource_ids\[\]"/', $html));
        $this->assertStringContainsString('data:image/svg+xml', $html, 'imagen predeterminada cuando no hay foto');
    }

    public function test_reports_and_csv_include_every_resource_of_a_request(): void
    {
        $this->multi();
        $r = Reservation::first();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $p = $r->fresh()->payment;
        $this->actingAs($this->externo)->post("/qr/{$p->id}/confirmar", ['comprobante' => UploadedFile::fake()->image('c.png')]);
        $this->actingAs($this->gerente)->post("/pagos/{$p->id}/validar");

        $this->actingAs($this->gerente)->get('/reportes?periodo=mes&mes=2027-03')->assertOk()->assertSee('Lab Redes, Sala Libre');
        $csv = $this->actingAs($this->gerente)->get('/reportes/exportar?periodo=mes&mes=2027-03')->streamedContent();
        $this->assertStringContainsString('Lab Redes + Sala Libre', $csv);

        // Filtrar por cualquiera de los recursos la encuentra.
        $this->actingAs($this->gerente)->get('/reportes?periodo=mes&mes=2027-03&recurso=' . $this->free->id)->assertOk()->assertSee('Lab Redes, Sala Libre');
    }

    public function test_voucher_and_payment_page_list_all_resources_with_their_cost(): void
    {
        $this->multi();
        $r = Reservation::first();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $p = $r->fresh()->payment;

        $this->actingAs($this->externo)->get("/qr/{$p->id}")->assertOk()->assertSee('Lab Redes')->assertSee('Sala Libre')->assertSee('Bs. 50.00');
        $this->actingAs($this->externo)->get("/voucher/{$p->id}")->assertOk()->assertSee('Recursos (2)')->assertSee('Sala Libre');
        $this->actingAs($this->externo)->get('/pagos')->assertOk()->assertSee('Sala Libre');
    }

    public function test_cancellation_and_refund_cover_the_whole_multi_resource_request(): void
    {
        $this->multi();
        $r = Reservation::first();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $p = $r->fresh()->payment;
        $this->actingAs($this->externo)->post("/qr/{$p->id}/confirmar", ['comprobante' => UploadedFile::fake()->image('c.png')]);
        $this->actingAs($this->gerente)->post("/pagos/{$p->id}/validar");

        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/cancelar", ['cancel_reason' => 'Falla eléctrica'])->assertSessionHas('success');
        $this->assertSame('cancelada', $r->fresh()->status);

        // El horario queda libre para TODOS los recursos de la solicitud.
        $this->actingAs($this->externo)->postJson('/reservas/previsualizar', [
            'resource_ids' => [$this->lab->id, $this->free->id], 'dates' => [$this->monday()], 'start_time' => '09:00', 'end_time' => '11:30',
        ])->assertJsonPath('rows.0.ok', true);

        $this->actingAs($this->gerente)->post("/pagos/{$p->id}/devolucion", ['reason' => 'Cancelada por el centro'])->assertSessionHas('success');
        $this->assertEquals(50.0, (float) $p->fresh()->refund->amount);
    }

    public function test_legacy_single_resource_reservations_are_still_listed_and_reported(): void
    {
        // Reserva "antigua": sin fila en la tabla intermedia (como antes de la migración).
        $r = $this->pending(['status' => 'confirmada', 'amount' => 50]);
        \DB::table('reservation_resources')->where('reservation_id', $r->id)->delete();

        $this->assertSame(['Lab Redes'], $r->fresh()->allResources()->pluck('name')->all());
        $this->actingAs($this->externo)->get('/reservas')->assertOk()->assertSee('Lab Redes');
        $this->actingAs($this->tecnico)->get('/reservas')->assertOk()->assertSee('Lab Redes');
        $this->actingAs($this->gerente)->get('/reportes?periodo=mes&mes=2027-03')->assertOk()->assertSee('Lab Redes');
        $this->actingAs($this->externo)->get('/dashboard-externo')->assertOk()->assertSee('Lab Redes');
    }

    public function test_new_style_creation_in_old_style_code_keeps_pivot_in_sync(): void
    {
        $r = $this->pending();
        $this->assertSame([$this->lab->id], $r->resourceIds());
        $this->assertDatabaseHas('reservation_resources', ['reservation_id' => $r->id, 'resource_id' => $this->lab->id]);
    }
}
