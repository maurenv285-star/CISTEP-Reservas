<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use App\Models\ResourceBlock;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class RecurrenceReportsBlocksTest extends CistepTestCase
{
    // ---------- C. Reservas recurrentes con lista de fechas ----------

    private function previewPayload(array $over = []): array
    {
        return $over + [
            'resource_id' => $this->lab->id,
            'dates' => [$this->monday(1), $this->monday(2), $this->monday(3)],
            'start_time' => '09:00', 'end_time' => '11:00',
        ];
    }

    public function test_preview_validates_each_date_and_computes_the_total(): void
    {
        $this->pending(['reservation_date' => $this->monday(2), 'start_time' => '10:00', 'end_time' => '12:00', 'user_id' => $this->makeUser('externo')->id]);

        $json = $this->actingAs($this->externo)->postJson('/reservas/previsualizar', $this->previewPayload())->assertOk()->json();

        $this->assertSame(2.0, (float) $json['hours']);
        $this->assertSame(40.0, (float) $json['per_date']);              // 2 h × Bs. 20
        $this->assertSame(2, $json['available']);
        $this->assertSame(1, $json['conflicts']);
        $this->assertSame(80.0, (float) $json['total']);                 // solo las fechas libres
        $this->assertFalse($json['rows'][1]['ok']);
        $this->assertSame('Ya existe una reserva en ese horario.', $json['rows'][1]['reason']);
    }

    public function test_preview_flags_closed_days_blocks_and_past_dates(): void
    {
        ResourceBlock::create(['resource_id' => $this->lab->id, 'block_date' => $this->monday(1), 'start_time' => '08:00', 'end_time' => '12:00', 'type' => 'mantenimiento', 'created_by' => $this->tecnico->id]);
        $sunday = \Carbon\Carbon::parse($this->monday(1))->addDays(6)->toDateString();

        $rows = $this->actingAs($this->externo)->postJson('/reservas/previsualizar', $this->previewPayload([
            'dates' => [$this->monday(1), $sunday, '2027-02-20'],
        ]))->json('rows');

        $this->assertStringContainsString('ya pasó', $rows[0]['reason']);
        $this->assertStringContainsString('mantenimiento', $rows[1]['reason']);
        $this->assertStringContainsString('día de la semana', $rows[2]['reason']);
        $this->assertCount(3, array_filter($rows, fn ($r) => ! $r['ok']));
    }

    public function test_preview_is_only_for_the_externo_and_validates_input(): void
    {
        foreach (['tecnico', 'admin', 'gerente'] as $role) {
            $this->actingAs($this->{$role})->postJson('/reservas/previsualizar', $this->previewPayload())->assertForbidden();
        }
        $this->actingAs($this->externo)->postJson('/reservas/previsualizar', $this->previewPayload(['end_time' => '08:00']))->assertStatus(422);
        $this->actingAs($this->externo)->postJson('/reservas/previsualizar', $this->previewPayload(['dates' => []]))->assertStatus(422);
    }

    public function test_store_accepts_an_edited_list_of_dates_as_one_group(): void
    {
        $dates = [$this->monday(1), $this->monday(3), '2027-03-16'];    // fechas sueltas: lunes, lunes, martes

        $this->actingAs($this->externo)->post('/reservas', $this->payload([
            'reservation_type' => 'recurrente', 'dates' => $dates, 'reservation_date' => null,
        ]))->assertSessionHas('success');

        $all = Reservation::orderBy('reservation_date')->get();
        $this->assertSame(['2027-03-08', '2027-03-16', '2027-03-22'], $all->map(fn ($r) => substr((string) $r->reservation_date, 0, 10))->all());
        $this->assertCount(1, $all->pluck('recurrence_group_id')->unique());
        $this->assertSame('pendiente', $all->first()->status);     // nunca se aprueba sola
    }

    public function test_store_excludes_conflicting_dates_and_never_auto_approves(): void
    {
        $this->pending(['reservation_date' => $this->monday(2), 'user_id' => $this->makeUser('externo')->id]);

        $this->actingAs($this->externo)->post('/reservas', $this->payload([
            'reservation_type' => 'recurrente', 'dates' => [$this->monday(1), $this->monday(2), $this->monday(3)],
        ]))->assertSessionHas('success');

        $mine = Reservation::where('user_id', $this->externo->id)->get();
        $this->assertCount(2, $mine);
        $this->assertTrue($mine->every(fn ($r) => $r->status === 'pendiente'));
    }

    public function test_store_rejects_past_malformed_and_too_many_dates(): void
    {
        $base = $this->payload(['reservation_type' => 'recurrente']);
        $this->actingAs($this->externo)->post('/reservas', $base + ['dates' => ['2020-01-01']])->assertSessionHasErrors('dates.0');
        $this->actingAs($this->externo)->post('/reservas', $base + ['dates' => ['no-es-fecha']])->assertSessionHasErrors('dates.0');
        $many = collect(range(1, 61))->map(fn ($i) => \Carbon\Carbon::parse('2027-03-08')->addDays($i)->toDateString())->all();
        $this->actingAs($this->externo)->post('/reservas', $base + ['dates' => $many])->assertSessionHasErrors('dates');
        $this->assertSame(0, Reservation::count());
    }

    public function test_group_amount_is_the_sum_of_all_dates_when_approved(): void
    {
        $this->actingAs($this->externo)->post('/reservas', $this->payload([
            'reservation_type' => 'recurrente', 'dates' => [$this->monday(1), $this->monday(2)], 'end_time' => '10:00',
        ]));
        $first = Reservation::orderBy('reservation_date')->first();
        $this->actingAs($this->tecnico)->post("/reservas/{$first->id}/aprobar");

        $this->assertSame(40.0, (float) Payment::first()->amount);       // 2 fechas × 1 h × Bs. 20
    }

    // ---------- J. Bloqueos ----------

    private function block(array $over = [])
    {
        return $this->actingAs($this->tecnico)->post('/bloqueos', $over + [
            'resource_id' => $this->lab->id, 'block_date' => $this->monday(), 'start_time' => '14:00', 'end_time' => '16:00', 'type' => 'bloqueo',
        ]);
    }

    public function test_overlapping_blocks_are_rejected_but_adjacent_ones_are_fine(): void
    {
        $this->block()->assertSessionHas('success');
        $this->block(['start_time' => '15:00', 'end_time' => '17:00'])->assertSessionHas('error');
        $this->block(['start_time' => '16:00', 'end_time' => '17:00'])->assertSessionHas('success');
        $this->assertSame(2, ResourceBlock::count());
    }

    public function test_blocks_must_be_inside_opening_hours_and_open_days(): void
    {
        $this->block(['start_time' => '06:00', 'end_time' => '09:00'])->assertSessionHas('error');
        $this->block(['start_time' => '19:00', 'end_time' => '23:00'])->assertSessionHas('error');
        $sunday = \Carbon\Carbon::parse($this->monday())->addDays(6)->toDateString();
        $this->block(['block_date' => $sunday])->assertSessionHas('error');
        $this->assertSame(0, ResourceBlock::count());
    }

    public function test_block_cannot_cover_an_existing_reservation_and_maintenance_hides_the_resource(): void
    {
        $this->pending(['start_time' => '14:00', 'end_time' => '15:00', 'status' => 'confirmada']);
        $this->block()->assertSessionHas('error');

        $this->lab->update(['status' => 'mantenimiento']);
        $html = $this->actingAs($this->externo)->get('/reservas')->getContent();
        $this->assertStringNotContainsString('<option value="' . $this->lab->id . '"', $html);
        $this->actingAs($this->externo)->post('/reservas', $this->payload())->assertSessionHas('error');
    }

    // ---------- I. Reportes ----------

    private function seedMoney(): void
    {
        $mk = fn ($status, $date, $pay = null, $amount = 40) => tap($this->pending([
            'reservation_date' => $date, 'status' => $status, 'start_time' => '09:00', 'end_time' => '11:00',
            'amount' => $pay ? $amount : 0, 'payment_status' => $pay ?? 'no_aplica',
        ]), function ($r) use ($pay, $amount) {
            if ($pay) {
                Payment::create(['reservation_id' => $r->id, 'amount' => $amount, 'voucher_code' => 'V-' . $r->id, 'status' => $pay]);
            }
        });

        // Marzo 2027: 2 confirmadas (pagadas), 1 aprobada sin pagar, 1 rechazada, 1 cancelada; abril: 1 confirmada.
        $a = $mk('confirmada', '2027-03-08', 'validado', 40);
        $mk('confirmada', '2027-03-09', 'validado', 60);
        $mk('aprobada_pago_pendiente', '2027-03-10', 'sin_comprobante', 40);
        $mk('rechazada', '2027-03-11');
        $mk('cancelada', '2027-03-12');
        $mk('confirmada', '2027-04-05', 'validado', 100);

        \App\Models\Refund::create(['payment_id' => $a->payment->id, 'amount' => 10, 'reason' => 'Cancelación', 'authorized_by' => $this->gerente->id, 'authorized_at' => now()]);
    }

    public function test_monthly_report_has_all_counters_and_separates_registered_from_collected(): void
    {
        $this->seedMoney();

        $v = $this->actingAs($this->gerente)->get('/reportes?periodo=mes&mes=2027-03')->assertOk()->viewData('resumen');
        $f = $this->actingAs($this->gerente)->get('/reportes?periodo=mes&mes=2027-03')->viewData('finanzas');

        $this->assertSame(['total' => 5, 'aprobadas' => 3, 'rechazadas' => 1, 'canceladas' => 1], $v);
        $this->assertSame(1, $f['pendientes']);
        $this->assertSame(2, $f['validados']);
        $this->assertSame(0, $f['rechazados']);
        $this->assertEquals(140.0, $f['registrado']);     // 40 + 60 + 40
        $this->assertEquals(100.0, $f['recaudado']);      // solo validados
        $this->assertEquals(10.0, $f['devuelto']);
        $this->assertEquals(90.0, $f['neta']);
    }

    public function test_daily_yearly_and_range_filters_change_the_scope(): void
    {
        $this->seedMoney();
        $total = fn ($q) => $this->actingAs($this->gerente)->get("/reportes?$q")->viewData('resumen')['total'];

        $this->assertSame(1, $total('periodo=dia&fecha=2027-03-09'));
        $this->assertSame(6, $total('periodo=anio&anio=2027'));
        $this->assertSame(0, $total('periodo=anio&anio=2026'));
        $this->assertSame(4, $total('periodo=rango&desde=2027-03-09&hasta=2027-03-12'));
        $this->assertSame(1, $total('periodo=mes&mes=2027-04'));
        $this->assertSame(1, $total('periodo=mes&mes=2027-03&estado=rechazada'));
        $this->assertSame(5, $total('periodo=mes&mes=2027-03&recurso=' . $this->lab->id));
        $this->assertSame(0, $total('periodo=mes&mes=2027-03&recurso=' . $this->free->id));
        // Valores inválidos no rompen la página.
        $this->actingAs($this->gerente)->get('/reportes?periodo=mes&mes=basura')->assertOk();
        $this->actingAs($this->gerente)->get('/reportes?periodo=rango&desde=xx')->assertOk();
    }

    public function test_technician_report_is_operational_and_limited_to_assigned_resources(): void
    {
        $this->seedMoney();
        $other = \App\Models\Resource::create(['name' => 'Lab Ajeno', 'type' => 'laboratorio', 'status' => 'disponible', 'hourly_rate' => 5]);
        $this->pending(['resource_id' => $other->id, 'reservation_date' => '2027-03-08', 'status' => 'confirmada', 'user_id' => $this->makeUser('externo')->id]);

        $res = $this->actingAs($this->tecnico)->get('/reportes?periodo=mes&mes=2027-03')->assertOk();
        $this->assertNull($res->viewData('finanzas'));
        $this->assertSame(5, $res->viewData('resumen')['total']);        // sin Lab Ajeno
        $res->assertDontSee('Total efectivamente recaudado')->assertDontSee('Bs. 100.00');
        $this->actingAs($this->tecnico)->get('/reportes?recurso=' . $other->id)->assertOk();
        $this->assertSame(0, $this->actingAs($this->tecnico)->get('/reportes?recurso=' . $other->id . '&periodo=mes&mes=2027-03')->viewData('resumen')['total']);
    }

    public function test_csv_export_respects_filters_and_roles(): void
    {
        $this->seedMoney();

        $csv = $this->actingAs($this->gerente)->get('/reportes/exportar?periodo=mes&mes=2027-03')->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString('"Total efectivamente recaudado (Bs.)";100.00', $csv);
        $this->assertStringContainsString('"Recaudación neta (Bs.)";90.00', $csv);
        $this->assertStringContainsString('08/03/2027', $csv);
        $this->assertStringNotContainsString('05/04/2027', $csv);

        $techCsv = $this->actingAs($this->tecnico)->get('/reportes/exportar?periodo=mes&mes=2027-03')->streamedContent();
        $this->assertStringNotContainsString('recaudado', $techCsv);
        $this->assertStringNotContainsString('Monto (Bs.)', $techCsv);
        $this->assertStringContainsString('Total de reservas', $techCsv);

        $this->actingAs($this->externo)->get('/reportes/exportar')->assertForbidden();
    }

    public function test_csv_neutralizes_formula_injection(): void
    {
        $evil = $this->makeUser('externo', ['name' => '=HYPERLINK("http://x")']);
        $this->pending(['user_id' => $evil->id, 'reservation_date' => '2027-03-08']);

        $csv = $this->actingAs($this->gerente)->get('/reportes/exportar?periodo=mes&mes=2027-03')->streamedContent();
        $this->assertStringContainsString("'=HYPERLINK", $csv);
        $this->assertStringNotContainsString(';=HYPERLINK', $csv);
    }

    // ---------- F. QR / voucher ----------

    public function test_payment_page_does_not_invent_bank_data_and_voucher_labels_internal_qr(): void
    {
        config(['cistep.bank_qr_file' => null]);
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $p = $r->fresh()->payment;

        $this->actingAs($this->externo)->get("/qr/{$p->id}")->assertOk()
            ->assertSee('Pago por QR no disponible')->assertSee('Pagar en efectivo')->assertDontSee('/qr-banco', false);
        $this->actingAs($this->externo)->get('/qr-banco')->assertNotFound();
        $this->post("/pagos/{$p->id}/elegir-efectivo")->assertRedirect("/voucher/{$p->id}");

        $v = $this->actingAs($this->externo)->get("/voucher/{$p->id}")->assertOk();
        $v->assertSee('QR interno de identificación del voucher')->assertSee('no es un QR de pago')
            ->assertSee('<svg', false)->assertSee('Pendiente de recibir efectivo')
            ->assertSee($p->voucher_code)->assertSee('Estado del pago')->assertSee('Fecha de emisión')->assertSee('2.5 h');
    }

    public function test_configured_bank_qr_and_instructions_are_shown_and_protected(): void
    {
        config(['cistep.bank_qr_file' => 'payment/qr-banco.png', 'cistep.payment_instructions' => "Banco X\nCuenta de prueba"]);
        Storage::disk('local')->put('payment/qr-banco.png', UploadedFile::fake()->image('qr.png')->getContent());

        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $p = $r->fresh()->payment;

        $this->actingAs($this->externo)->get("/qr/{$p->id}?metodo=qr")->assertOk()->assertSee('/qr-banco', false)->assertSee('Cuenta de prueba');
        $this->actingAs($this->externo)->get('/qr-banco')->assertOk();
        $this->actingAs($this->tecnico)->get('/qr-banco')->assertForbidden();
    }
}
