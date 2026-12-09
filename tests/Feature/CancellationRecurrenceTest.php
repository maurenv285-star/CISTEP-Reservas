<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Reservation;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CancellationRecurrenceTest extends CistepTestCase
{
    private function confirmedPaid(): array
    {
        Storage::fake('public');
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");
        $p = $r->fresh()->payment;
        $this->actingAs($this->externo)->post("/qr/{$p->id}/confirmar", ['comprobante' => UploadedFile::fake()->image('c.png')]);
        $this->actingAs($this->gerente)->post("/pagos/{$p->id}/validar");

        return [$r->fresh(), $p->fresh()];
    }

    public function test_externo_cancels_own_reservation_within_the_deadline(): void
    {
        [$r] = $this->confirmedPaid();   // empieza en 7 días: dentro del plazo

        $this->actingAs($this->externo)->post("/reservas/{$r->id}/cancelar")->assertSessionHas('success');

        $r->refresh();
        $this->assertSame('cancelada', $r->status);
        $this->assertSame($this->externo->id, $r->cancelled_by);
    }

    public function test_externo_cannot_cancel_after_the_deadline_or_other_peoples_reservations(): void
    {
        [$r] = $this->confirmedPaid();
        $this->actingAs($this->makeUser('externo'))->post("/reservas/{$r->id}/cancelar")->assertSessionHas('error');

        \Carbon\Carbon::setTestNow($this->monday() . ' 08:00:00'); // 1 h antes del inicio
        $this->actingAs($this->externo)->post("/reservas/{$r->id}/cancelar")->assertSessionHas('error');

        $this->assertSame('confirmada', $r->fresh()->status);
    }

    public function test_staff_cancellation_needs_a_reason_notifies_the_user_and_frees_the_slot(): void
    {
        $r = $this->pending();

        $this->actingAs($this->tecnico)->get('/reservas')->assertOk()
            ->assertSee('action="/reservas/' . $r->id . '/cancelar" method="POST" data-submit-once>', false)
            ->assertSee('name="cancel_reason"', false)
            ->assertDontSee('confirm(', false);
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/cancelar")->assertSessionHas('error');
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/cancelar", ['cancel_reason' => 'Falla eléctrica'])->assertSessionHas('success');

        $this->assertSame('cancelada', $r->fresh()->status);
        $this->assertCount(1, $this->externo->notifications);
        $this->actingAs($this->externo)->post('/reservas', $this->payload())->assertSessionHas('success');
    }

    public function test_admin_and_unassigned_technicians_cannot_cancel(): void
    {
        $r = $this->pending();

        $this->actingAs($this->admin)->post("/reservas/{$r->id}/cancelar", ['cancel_reason' => 'x'])->assertForbidden();
        $this->actingAs($this->makeUser('tecnico'))->post("/reservas/{$r->id}/cancelar", ['cancel_reason' => 'x'])->assertSessionHas('error');
        $this->assertSame('pendiente', $r->fresh()->status);
    }

    public function test_gerente_authorizes_refund_only_for_validated_and_cancelled(): void
    {
        [$r, $p] = $this->confirmedPaid();

        // Sin cancelar no hay devolución.
        $this->actingAs($this->gerente)->post("/pagos/{$p->id}/devolucion", ['reason' => 'x'])->assertSessionHas('error');

        $this->actingAs($this->gerente)->post("/reservas/{$r->id}/cancelar", ['cancel_reason' => 'Fuerza mayor']);

        $this->get('/pagos')->assertOk()
            ->assertSee('action="/pagos/' . $p->id . '/devolucion" method="POST" data-submit-once>', false)
            ->assertSee('name="reason"', false)
            ->assertDontSee('confirm(', false);
        $this->actingAs($this->gerente)->post("/pagos/{$p->id}/devolucion", [])->assertSessionHasErrors('reason');
        $this->actingAs($this->gerente)->post("/pagos/{$p->id}/devolucion", ['reason' => 'Fuerza mayor'])->assertSessionHas('success');
        $this->assertDatabaseHas('refunds', ['payment_id' => $p->id, 'authorized_by' => $this->gerente->id]);

        // Una sola devolución por pago.
        $this->actingAs($this->gerente)->post("/pagos/{$p->id}/devolucion", ['reason' => 'otra'])->assertSessionHas('error');
    }

    private function recurring(): \Illuminate\Testing\TestResponse
    {
        return $this->actingAs($this->externo)->post('/reservas', [
            'resource_id' => $this->lab->id,
            'reservation_type' => 'recurrente',
            'start_date' => $this->monday(0),            // 1 mar (lunes)
            'end_date' => $this->monday(2),              // 15 mar
            'days' => [1, 3],                            // lunes y miércoles
            'start_time' => '09:00',
            'end_time' => '10:00',
            'activity' => 'Curso semanal',
        ]);
    }

    public function test_recurring_request_creates_individual_dates_in_one_group(): void
    {
        // Hoy es lunes 1 a las 08:00; el lunes 1 a las 09:00 aún es futuro.
        $this->recurring()->assertSessionHas('success');

        $all = Reservation::orderBy('reservation_date')->get();
        $this->assertCount(5, $all);                      // 1,3,8,10,15
        $this->assertCount(1, $all->pluck('recurrence_group_id')->unique());
        $this->assertNotNull($all->first()->recurrence_group_id);
    }

    public function test_conflicting_dates_are_excluded_and_reported(): void
    {
        $this->pending(['reservation_date' => '2027-03-03', 'start_time' => '09:30', 'end_time' => '10:30', 'user_id' => $this->makeUser('externo')->id]);

        $res = $this->recurring();

        $res->assertSessionHas('success');
        $this->assertStringContainsString('03/03/2027', session('success'));
        $this->assertSame(4, Reservation::whereNotNull('recurrence_group_id')->count());
    }

    public function test_group_is_approved_with_a_single_payment_and_confirmed_together(): void
    {
        Storage::fake('public');
        $this->recurring();
        $first = Reservation::orderBy('reservation_date')->first();

        $this->actingAs($this->tecnico)->post("/reservas/{$first->id}/aprobar")->assertSessionHas('success');

        $this->assertSame(5, Reservation::where('status', 'aprobada_pago_pendiente')->count());
        $this->assertSame(1, Payment::count());
        $payment = Payment::first();
        $this->assertEquals(100.00, (float) $payment->amount);                 // 5 × 1 h × Bs. 20
        $this->assertSame('sin_comprobante', Reservation::latest('id')->first()->payment_status); // otra fecha del grupo

        $this->actingAs($this->externo)->post("/qr/{$payment->id}/confirmar", ['comprobante' => UploadedFile::fake()->image('c.png')]);
        $this->actingAs($this->gerente)->post("/pagos/{$payment->id}/validar");

        $this->assertSame(5, Reservation::where('status', 'confirmada')->count());
        $this->assertSame(5, Reservation::whereNotNull('access_code')->count());
    }

    public function test_group_is_rejected_together(): void
    {
        $this->recurring();
        $page = $this->actingAs($this->tecnico)->get('/reservas')->assertOk();
        $request = $page->viewData('requestRows')->sole();
        $path = "/reservas/{$request->id}/rechazar";
        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">' . $page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $html = new \DOMXPath($document);
        $form = $html->query("//form[@action='$path']")->item(0);
        $this->assertTrue($form->hasAttribute('data-submit-once'));
        $this->assertFalse($form->hasAttribute('onsubmit'));
        $this->assertStringContainsString('Se rechazarán todas las fechas pendientes', $form->textContent);
        $this->assertSame(1, $html->query('.//button[@type="button" and @data-bs-dismiss="modal" and normalize-space()="Volver"]', $form)->length);
        $this->assertSame(1, $html->query('.//button[@type="submit" and not(@onclick) and normalize-space()="Confirmar rechazo"]', $form)->length);

        $this->post($path, ['rejected_reason' => 'No hay cupo'])->assertSessionHas('success');
        $this->post($path, ['rejected_reason' => 'Otro motivo'])->assertSessionHas('error');

        $this->assertSame(5, Reservation::where('status', 'rechazada')->where('rejected_reason', 'No hay cupo')->count());
    }

    public function test_technician_sees_one_row_per_request_and_actions_preserve_its_dates(): void
    {
        config(['cistep.pending_holds_slot' => true, 'cistep.payment_hours' => 24]);
        $approvedDates = array_map(fn ($day) => '2027-03-' . $day, ['03', '05', '08', '10', '12', '15', '17', '19', '22']);
        $rejectedDates = ['2027-03-24', '2027-03-26'];
        $form = $this->payload(['reservation_type' => 'recurrente']);
        $this->actingAs($this->externo)->post('/reservas', ['dates' => $approvedDates, 'activity' => 'Primer curso'] + $form)
            ->assertSessionHas('success');
        $this->post('/reservas', ['dates' => $rejectedDates, 'activity' => 'Segundo curso'] + $form)
            ->assertSessionHas('success');

        $page = $this->actingAs($this->tecnico)->get('/reservas')->assertOk();
        $requests = $page->viewData('requestRows')->keyBy('activity');
        $first = $requests->get('Primer curso');
        $second = $requests->get('Segundo curso');
        $this->assertCount(2, $requests);
        $this->assertNotSame($first->recurrence_group_id, $second->recurrence_group_id);
        $this->assertSame($first->user_id, $second->user_id);
        $this->assertSame($first->resource_id, $second->resource_id);

        $document = new \DOMDocument();
        $document->loadHTML('<?xml encoding="UTF-8">' . $page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $html = new \DOMXPath($document);
        $this->assertSame(2, $html->query('//tbody/tr')->length);
        $row = $html->query('//tbody/tr[contains(., "Primer curso")]')->item(0);
        foreach ([$this->lab->name, '9 fechas', '03/03/2027 al 22/03/2027', '09:00 – 11:30', 'Pendiente'] as $label) {
            $this->assertStringContainsString($label, $row->textContent);
        }
        $dateList = $html->query("//*[@id='modal-det{$first->id}']//ul[contains(@class, 'list-group')]/li//strong");
        $exactDates = [];
        foreach ($dateList as $date) {
            $exactDates[] = $date->textContent;
        }
        $this->assertSame(array_map(fn ($date) => \Carbon\Carbon::parse($date)->format('d/m/Y'), $approvedDates), $exactDates);
        $this->assertSame(1, $html->query("//tbody//form[@action='/reservas/{$first->id}/aprobar']")->length);
        $this->assertSame(1, $html->query("//*[@id='modalRechazar{$second->id}']//form[@action='/reservas/{$second->id}/rechazar']")->length);

        $this->post("/reservas/{$first->id}/aprobar")->assertSessionHas('success');
        $this->assertSame(9, Reservation::where('recurrence_group_id', $first->recurrence_group_id)->where('status', 'aprobada_pago_pendiente')->count());
        $this->assertSame(2, Reservation::where('recurrence_group_id', $second->recurrence_group_id)->where('status', 'pendiente')->count());
        $this->post("/reservas/{$second->id}/rechazar", ['rejected_reason' => 'Sin personal'])->assertSessionHas('success');
        $this->assertSame(2, Reservation::where('recurrence_group_id', $second->recurrence_group_id)->where('status', 'rechazada')->count());
        $this->assertDatabaseCount('reservations', 11);
        $this->assertDatabaseCount('payments', 1);

        $calendar = $this->get('/calendario?vista=mes&fecha=2027-03-01')->assertOk();
        $this->assertSame($approvedDates, $calendar->viewData('events')->pluck('date')->all());
        $preview = $this->actingAs($this->externo)->postJson('/reservas/previsualizar', [
            'resource_ids' => [$this->lab->id], 'dates' => [$approvedDates[4], $rejectedDates[0]], 'start_time' => '09:00', 'end_time' => '11:30',
        ]);
        $preview->assertOk()->assertJsonPath('rows.0.ok', false)->assertJsonPath('rows.1.ok', true);
    }

    public function test_recurring_without_valid_dates_is_rejected(): void
    {
        $this->actingAs($this->externo)->post('/reservas', [
            'resource_id' => $this->lab->id, 'reservation_type' => 'recurrente',
            'start_date' => $this->monday(0), 'end_date' => $this->monday(0), 'days' => [5],
            'start_time' => '09:00', 'end_time' => '10:00', 'activity' => 'x',
        ])->assertSessionHas('error');
    }
}
