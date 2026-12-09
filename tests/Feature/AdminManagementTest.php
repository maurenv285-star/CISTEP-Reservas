<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Resource;

class AdminManagementTest extends CistepTestCase
{
    private function resourcePayload(array $over = []): array
    {
        return $over + [
            'name' => 'Lab Nuevo', 'type' => 'laboratorio', 'status' => 'disponible',
            'hourly_rate' => 15.5, 'opening_time' => '08:30', 'closing_time' => '18:00',
            'open_days' => [1, 2, 3, 4, 5], 'technician_ids' => [],
        ];
    }

    public function test_technician_creates_resource_with_rate_schedule_and_technicians(): void
    {
        $this->actingAs($this->tecnico)->post('/recursos', $this->resourcePayload(['technician_ids' => [$this->tecnico->id, $this->externo->id]]))
            ->assertSessionHas('success');

        $r = Resource::where('name', 'Lab Nuevo')->first();
        $this->assertEquals(15.5, (float) $r->hourly_rate);
        $this->assertSame('08:30', $r->opening_time);
        $this->assertSame([1, 2, 3, 4, 5], $r->openDays());
        // Solo usuarios con rol técnico pueden quedar asignados.
        $this->assertSame([$this->tecnico->id], $r->technicians->pluck('id')->all());
    }

    public function test_closing_time_must_be_after_opening(): void
    {
        $this->actingAs($this->tecnico)->post('/recursos', $this->resourcePayload(['closing_time' => '07:00']))
            ->assertSessionHasErrors('closing_time');
    }

    public function test_changing_rate_is_logged_and_does_not_touch_old_reservations(): void
    {
        $r = $this->pending(['amount' => 50, 'status' => 'aprobada_pago_pendiente']);

        $this->actingAs($this->tecnico)->put("/recursos/{$this->lab->id}", $this->resourcePayload(['name' => 'Lab Redes', 'hourly_rate' => 99]));

        $this->assertEquals(50.00, (float) $r->fresh()->amount);
        $this->assertDatabaseHas('activity_logs', ['action' => 'recurso.actualizado', 'user_id' => $this->tecnico->id]);
    }

    public function test_resource_with_history_cannot_be_deleted(): void
    {
        $this->pending(['status' => 'cancelada']);

        $this->actingAs($this->tecnico)->delete("/recursos/{$this->lab->id}")->assertSessionHas('error');
        $this->assertDatabaseHas('resources', ['id' => $this->lab->id]);
    }

    public function test_user_changes_are_logged_and_demoted_technicians_lose_assignments(): void
    {
        $this->actingAs($this->admin)->put("/usuarios/{$this->tecnico->id}", [
            'name' => 'Tec', 'email' => $this->tecnico->email, 'role' => 'externo', 'phone' => '71234567',
        ])->assertSessionHas('success');

        $this->assertSame(0, $this->tecnico->fresh()->assignedResources()->count());
        $this->assertSame('71234567', $this->tecnico->fresh()->phone);
        $this->assertTrue(ActivityLog::where('action', 'usuario.actualizado')->exists());
    }

    public function test_admin_cannot_change_own_role(): void
    {
        $this->actingAs($this->admin)->put("/usuarios/{$this->admin->id}", [
            'name' => 'A', 'email' => $this->admin->email, 'role' => 'externo',
        ])->assertSessionHas('error');

        $this->assertSame('admin', $this->admin->fresh()->role);
    }

    public function test_sensitive_actions_are_logged_with_who_and_when(): void
    {
        $r = $this->pending();
        $this->actingAs($this->tecnico)->post("/reservas/{$r->id}/aprobar");

        $log = ActivityLog::where('action', 'reserva.aprobada')->first();
        $this->assertSame($this->tecnico->id, $log->user_id);
        $this->assertNotNull($log->created_at);
    }
}
