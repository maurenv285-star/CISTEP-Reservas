<?php

namespace Tests\Feature;

use App\Models\Resource;

class CalendarWhatsappTest extends CistepTestCase
{
    public function test_calendar_views_and_filters_work(): void
    {
        $this->pending(['activity' => 'ACT-PROPIA']);
        $this->actingAs($this->tecnico)->post('/bloqueos', [
            'resource_id' => $this->free->id, 'block_date' => $this->monday(), 'start_time' => '10:00',
            'end_time' => '12:00', 'type' => 'mantenimiento', 'reason' => 'Limpieza',
        ]);

        foreach (['dia', 'semana', 'mes', 'agenda'] as $vista) {
            $this->actingAs($this->gerente)->get("/calendario?vista={$vista}&fecha={$this->monday()}")->assertOk();
        }

        $q = fn ($extra) => "/calendario?vista=agenda&fecha={$this->monday()}&" . $extra;
        $this->actingAs($this->gerente)->get($q('recurso=' . $this->free->id))->assertSee('Mantenimiento')->assertDontSee('ACT-PROPIA');
        $this->actingAs($this->gerente)->get($q('estado=pendiente'))->assertSee('ACT-PROPIA')->assertDontSee('Limpieza');
        $this->actingAs($this->gerente)->get($q('estado=mantenimiento'))->assertSee('Limpieza')->assertDontSee('ACT-PROPIA');
        $this->actingAs($this->gerente)->get($q('tecnico=' . $this->tecnico->id))->assertSee('ACT-PROPIA');
        $this->actingAs($this->gerente)->get($q('tipo=sala'))->assertDontSee('ACT-PROPIA');
        $this->actingAs($this->gerente)->get($q('desde_hora=12:00&hasta_hora=18:00'))->assertDontSee('ACT-PROPIA');
    }

    public function test_externo_sees_occupied_slots_without_other_peoples_details(): void
    {
        $other = $this->makeUser('externo', ['name' => 'Persona Ajena']);
        $this->pending(['user_id' => $other->id, 'activity' => 'SECRETO']);

        $this->actingAs($this->externo)->get("/calendario?vista=agenda&fecha={$this->monday()}")
            ->assertOk()->assertSee('Ocupado')->assertDontSee('SECRETO')->assertDontSee('Persona Ajena');
    }

    public function test_tecnico_calendar_is_limited_to_assigned_laboratories(): void
    {
        $other = Resource::create(['name' => 'Lab Ajeno', 'type' => 'laboratorio', 'status' => 'disponible']);
        $this->pending(['resource_id' => $other->id, 'activity' => 'NO-ASIGNADO']);

        $this->actingAs($this->tecnico)->get("/calendario?vista=agenda&fecha={$this->monday()}")->assertDontSee('NO-ASIGNADO');
    }

    public function test_confirmed_reservation_shows_a_whatsapp_draft_to_the_assigned_technician(): void
    {
        config(['cistep.country_code' => '591']);
        $this->externo->update(['phone' => '7123-4567']);
        $r = $this->pending(['status' => 'confirmada', 'access_code' => 'CISTEP-PRUEBA']);

        $url = $r->fresh()->whatsappUrl();
        $this->assertStringStartsWith('https://wa.me/59171234567?text=', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        foreach (['está confirmada', 'Lab Redes', '08/03/2027 de 09:00 a 11:30', 'Código de reserva CISTEP-PRUEBA'] as $text) {
            $this->assertStringContainsString($text, $query['text']);
        }

        $this->actingAs($this->tecnico)->get('/reservas?estado=confirmada')->assertOk()->assertSee($url, false)
            ->assertSee('target="_blank"', false);
        $this->actingAs($this->gerente)->get('/reservas')->assertOk()->assertSee($url, false);
        $this->actingAs($this->makeUser('tecnico'))->get('/reservas')->assertOk()->assertDontSee('wa.me/', false);
        $this->actingAs($this->externo)->get('/reservas')->assertOk()->assertDontSee('wa.me/', false);
    }

    public function test_recurring_request_has_one_whatsapp_draft_with_only_confirmed_dates(): void
    {
        $this->externo->update(['phone' => '+591 (7123) 4567']);
        $attrs = ['recurrence_group_id' => 'whatsapp-group'];
        $this->pending($attrs + ['status' => 'confirmada', 'access_code' => 'CISTEP-FECHA1']);
        $this->pending($attrs + ['status' => 'cancelada', 'reservation_date' => $this->monday(2), 'access_code' => 'CISTEP-CANCELADA']);
        $this->pending($attrs + ['status' => 'confirmada', 'reservation_date' => $this->monday(3), 'start_time' => '13:00', 'end_time' => '15:00', 'access_code' => 'CISTEP-FECHA3']);
        $this->pending($attrs + ['reservation_date' => $this->monday(4)]);

        $page = $this->actingAs($this->tecnico)->get('/reservas')->assertOk();
        $dom = new \DOMDocument();
        $dom->loadHTML('<?xml encoding="UTF-8">' . $page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $links = (new \DOMXPath($dom))->query('//a[starts-with(@href, "https://wa.me/")]');
        $this->assertSame(1, $links->length);
        $url = $links->item(0)->getAttribute('href');
        $this->assertStringStartsWith('https://wa.me/59171234567?text=', $url);
        parse_str(parse_url($url, PHP_URL_QUERY), $query);
        $this->assertStringContainsString('08/03/2027 de 09:00 a 11:30 · Código de reserva CISTEP-FECHA1', $query['text']);
        $this->assertStringContainsString('22/03/2027 de 13:00 a 15:00 · Código de reserva CISTEP-FECHA3', $query['text']);
        $this->assertStringNotContainsString('15/03/2027', $query['text']);
        $this->assertStringNotContainsString('29/03/2027', $query['text']);
    }

    public function test_whatsapp_explains_missing_or_invalid_phone_only_for_confirmed_reservations(): void
    {
        $pending = $this->pending();
        $this->externo->update(['phone' => '71234567']);
        $this->assertNull($pending->whatsappUrl());
        $this->actingAs($this->tecnico)->get('/reservas')->assertOk()->assertDontSee('wa.me/', false)
            ->assertDontSee('El solicitante no tiene un número de WhatsApp registrado');

        $confirmed = $this->pending(['status' => 'confirmada']);
        foreach ([null, '123', 'ext 71234567', '+59171234'] as $phone) {
            $this->externo->update(['phone' => $phone]);
            $this->assertNull($confirmed->fresh()->whatsappUrl());
            $this->get('/reservas?estado=confirmada')->assertOk()->assertDontSee('wa.me/', false)
                ->assertSee('El solicitante no tiene un número de WhatsApp registrado');
        }
    }
}
