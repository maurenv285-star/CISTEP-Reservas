<?php

namespace Tests\Feature;

use App\Models\Payment;
use App\Models\Resource;

class PermissionsTest extends CistepTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/reservas')->assertRedirect('/');
    }

    public function test_only_externo_can_request_reservations(): void
    {
        foreach (['admin', 'gerente', 'tecnico'] as $rol) {
            $this->actingAs($this->$rol)->post('/reservas', $this->payload())->assertForbidden();
        }
        $this->assertDatabaseCount('reservations', 0);
    }

    public function test_admin_gerente_and_externo_cannot_approve_or_reject(): void
    {
        $r = $this->pending();

        foreach (['admin', 'gerente', 'externo'] as $rol) {
            $this->actingAs($this->$rol)->post("/reservas/{$r->id}/aprobar")->assertForbidden();
            $this->actingAs($this->$rol)->post("/reservas/{$r->id}/rechazar")->assertForbidden();
        }
        $this->assertSame('pendiente', $r->fresh()->status);
    }

    public function test_tecnico_only_acts_on_assigned_laboratories(): void
    {
        $other = Resource::create(['name' => 'Otro Lab', 'type' => 'laboratorio', 'status' => 'disponible', 'hourly_rate' => 10]);
        $r = $this->pending(['resource_id' => $other->id]);

        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar")->assertForbidden();
        $this->assertSame('pendiente', $r->fresh()->status);
    }

    public function test_tecnico_only_sees_reservations_of_assigned_laboratories(): void
    {
        $other = Resource::create(['name' => 'Otro Lab', 'type' => 'laboratorio', 'status' => 'disponible']);
        $this->pending(['activity' => 'VISIBLE-MINE']);
        $this->pending(['resource_id' => $other->id, 'activity' => 'HIDDEN-OTHER', 'start_time' => '15:00', 'end_time' => '16:00']);

        $this->actingAs($this->tecnico)->get('/reservas')
            ->assertOk()->assertSee('VISIBLE-MINE')->assertDontSee('HIDDEN-OTHER');
    }

    public function test_externo_only_sees_own_reservations(): void
    {
        $other = $this->makeUser('externo');
        $this->pending(['activity' => 'MIA']);
        $this->pending(['user_id' => $other->id, 'activity' => 'AJENA', 'start_time' => '15:00', 'end_time' => '16:00']);

        $this->actingAs($this->externo)->get('/reservas')->assertOk()->assertSee('MIA')->assertDontSee('AJENA');
    }

    public function test_payment_review_is_only_for_gerente(): void
    {
        foreach (['admin', 'tecnico', 'externo'] as $rol) {
            $this->actingAs($this->$rol)->post('/pagos/1/validar')->assertForbidden();
            $this->actingAs($this->$rol)->post('/pagos/1/observar')->assertForbidden();
            $this->actingAs($this->$rol)->post('/pagos/1/devolucion')->assertForbidden();
        }
        foreach (['admin', 'tecnico'] as $rol) {
            $this->actingAs($this->$rol)->get('/pagos')->assertForbidden();
        }
    }

    public function test_admin_manages_users_and_technician_manages_resources(): void
    {
        foreach (['gerente', 'tecnico', 'externo'] as $rol) {
            $this->actingAs($this->$rol)->get('/usuarios')->assertForbidden();
            $this->actingAs($this->$rol)->get('/configuracion')->assertForbidden();
        }
        // El administrador NO registra recursos ni gestiona fotos; eso es del técnico.
        foreach (['admin', 'gerente', 'externo'] as $rol) {
            $this->actingAs($this->$rol)->post('/recursos', [])->assertForbidden();
            $this->actingAs($this->$rol)->put("/recursos/{$this->lab->id}", [])->assertForbidden();
            $this->actingAs($this->$rol)->delete("/recursos/{$this->lab->id}")->assertForbidden();
        }
        $this->actingAs($this->admin)->get('/usuarios')->assertOk();
        $this->actingAs($this->admin)->get('/configuracion')->assertOk();
        $this->actingAs($this->tecnico)->post('/recursos', [])->assertSessionHasErrors();
    }

    public function test_reports_access_by_role(): void
    {
        $this->actingAs($this->externo)->get('/reportes')->assertForbidden();
        $this->actingAs($this->tecnico)->get('/reportes')->assertOk();
        $this->actingAs($this->tecnico)->get('/estadisticas')->assertForbidden();
        $this->actingAs($this->tecnico)->get('/actividad')->assertForbidden();
        foreach (['admin', 'gerente'] as $rol) {
            $this->actingAs($this->$rol)->get('/estadisticas')->assertOk();
            $this->actingAs($this->$rol)->get('/actividad')->assertOk();
        }
    }

    public function test_role_change_applies_immediately_even_with_open_session(): void
    {
        $this->actingAs($this->admin)->withSession(['rol' => 'admin'])->get('/usuarios')->assertOk();

        $this->admin->update(['role' => 'externo']);

        $this->actingAs($this->admin->fresh())->withSession(['rol' => 'admin'])->get('/usuarios')->assertForbidden();
    }

    public function test_all_main_pages_render_for_every_role(): void
    {
        $this->pending();
        $pages = [
            'admin' => ['/dashboard-admin', '/reservas', '/recursos', '/usuarios', '/calendario', '/reportes', '/estadisticas', '/actividad'],
            'gerente' => ['/dashboard-gerente', '/reservas', '/pagos', '/recursos', '/calendario', '/reportes', '/estadisticas', '/actividad'],
            'tecnico' => ['/dashboard-tecnico', '/reservas', '/recursos', '/calendario', '/reportes'],
            'externo' => ['/dashboard-externo', '/reservas', '/recursos', '/calendario', '/pagos'],
        ];

        foreach ($pages as $rol => $urls) {
            foreach ($urls as $url) {
                $this->actingAs($this->$rol)->get($url)->assertOk();
            }
        }
    }

    public function test_home_cards_open_matching_lists_under_each_roles_own_session(): void
    {
        $other = $this->makeUser('externo');
        $unassigned = Resource::create(['name' => 'Lab Ajeno', 'type' => 'laboratorio', 'status' => 'disponible']);
        $this->free->update(['status' => 'mantenimiento']);
        $this->pending(['recurrence_group_id' => 'pending-own']);
        $this->pending(['recurrence_group_id' => 'pending-own', 'reservation_date' => $this->monday(2)]);
        $this->pending(['user_id' => $other->id, 'resource_id' => $unassigned->id]);

        $awaiting = ['status' => 'aprobada_pago_pendiente', 'amount' => 50];
        $cash = $this->pending(['recurrence_group_id' => 'cash-own'] + $awaiting);
        $this->pending(['recurrence_group_id' => 'cash-own', 'reservation_date' => $this->monday(2)] + $awaiting);
        $otherPayment = $this->pending(['user_id' => $other->id, 'resource_id' => $unassigned->id] + $awaiting);
        $review = $this->pending($awaiting);
        $confirmed = $this->pending(['status' => 'confirmada', 'amount' => 50]);
        foreach ([[$cash, 'sin_comprobante'], [$otherPayment, 'sin_comprobante'], [$review, 'en_revision'], [$confirmed, 'validado']] as [$reservation, $status]) {
            Payment::create(['reservation_id' => $reservation->id, 'amount' => 50, 'voucher_code' => 'TEST-' . $reservation->id, 'status' => $status]);
        }

        $destinations = [
            'admin' => [
                '/usuarios' => ['users', 'totalUsuarios', 5], '/recursos' => ['resources', 'totalRecursos', 3],
                '/reservas' => ['requestRows', 'totalReservas', 6], '/reservas?estado=pendiente' => ['requestRows', 'reservasPendientes', 2],
            ],
            'gerente' => [
                '/pagos?estado=en_revision' => ['payments', 'pagosPorRevisar', 1], '/pagos?estado=validado' => ['payments', null, 1],
                '/reservas' => ['requestRows', 'totalReservas', 6], '/recursos?estado=disponible' => ['resources', 'recursosDisponibles', 2],
                '/recursos?estado=mantenimiento' => ['resources', 'recursosMantenimiento', 1],
            ],
            'tecnico' => [
                '/recursos?asignados=1' => ['resources', 'totalRecursos', 2], '/reservas?estado=pendiente' => ['requestRows', 'pendientes', 1],
                '/reservas?estado=aprobada_pago_pendiente' => ['requestRows', 'esperandoPago', 2], '/reservas?estado=confirmada' => ['requestRows', 'confirmadas', 1],
            ],
            'externo' => ['/reservas#form_reserva' => ['requestRows', null, 4], '/recursos' => ['resources', null, 3], '/calendario' => [null, null, null], '/pagos' => ['payments', null, 3]],
        ];

        foreach ($destinations as $role => $links) {
            $this->post('/login', ['email' => $this->$role->email, 'password' => 'password123'])->assertRedirect('/dashboard-' . $role);
            $home = $this->get('/dashboard-' . $role)->assertOk();
            $dom = new \DOMDocument();
            $dom->loadHTML('<?xml encoding="UTF-8">' . $home->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
            $cards = (new \DOMXPath($dom))->query('//a[contains(@class, "stat-card") and contains(@class, "focus-ring") and not(@tabindex)]');
            $this->assertSame(count($links), $cards->length);

            foreach ($cards as $card) {
                $url = $card->getAttribute('href');
                $this->assertArrayHasKey($url, $links);
                [$list, $counter, $expected] = $links[$url];
                $page = $this->get(explode('#', $url)[0])->assertOk();
                if ($list !== null) {
                    $this->assertCount($expected, $page->viewData($list), "$role · $url");
                }
                if ($counter !== null) {
                    $this->assertSame($expected, $home->viewData($counter));
                    $this->assertStringContainsString((string) $expected, trim($card->textContent));
                }
            }

            if ($role === 'admin') {
                $home->assertSee('/recursos?estado=disponible&amp;sin_tecnico=1', false);
                $this->get('/recursos?estado=disponible&sin_tecnico=1')->assertOk()
                    ->assertViewHas('resources', fn ($resources) => $resources->pluck('id')->all() === [$unassigned->id]);
            } elseif ($role === 'gerente') {
                $this->get('/pagos?estado=en_revision')->assertOk()->assertSee('TEST-' . $review->id)->assertDontSee('TEST-' . $confirmed->id);
                $this->get('/pagos?estado=validado')->assertOk()->assertSee('Pagos validados · Bs. 50.00')->assertDontSee('TEST-' . $review->id);
            } elseif ($role === 'externo') {
                $home->assertViewHas('pagosPendientes', 1)->assertSee('/pagos?estado=pendientes', false);
                $this->get('/pagos?estado=pendientes')->assertOk()
                    ->assertViewHas('payments', fn ($payments) => $payments->pluck('reservation_id')->all() === [$cash->id]);
                $this->get('/pagos?estado=en_revision')->assertOk()->assertDontSee('TEST-' . $otherPayment->id);
                $this->get('/reservas#form_reserva')->assertOk()->assertSee('id="form_reserva"', false);
            }

            $this->post('/logout')->assertRedirect('/');
        }
    }
}
