<?php

namespace Tests\Feature;

use App\Models\Reservation;
use App\Models\Resource;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

abstract class CistepTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected User $gerente;
    protected User $tecnico;
    protected User $externo;
    protected Resource $lab;      // Bs. 20/h, técnico asignado
    protected Resource $free;     // gratuito, técnico asignado

    protected function setUp(): void
    {
        // La caché de configuración es estática: se vacía para que una prueba no contamine a la siguiente.
        \App\Support\Settings::forget();

        parent::setUp();

        // Las pruebas nunca escriben en el almacenamiento real.
        Storage::fake('local');
        Storage::fake('public');

        // Los flujos de pago digital necesitan una imagen bancaria configurada.
        config(['cistep.bank_qr_file' => 'payment/qr-prueba.png']);
        Storage::disk('local')->put('payment/qr-prueba.png', UploadedFile::fake()->image('qr.png')->getContent());

        // Lunes 1 de marzo de 2027, 08:00.
        Carbon::setTestNow('2027-03-01 08:00:00');

        $this->admin = $this->makeUser('admin');
        $this->gerente = $this->makeUser('gerente');
        $this->tecnico = $this->makeUser('tecnico');
        $this->externo = $this->makeUser('externo');

        $this->lab = Resource::create(['name' => 'Lab Redes', 'type' => 'laboratorio', 'status' => 'disponible', 'hourly_rate' => 20]);
        $this->free = Resource::create(['name' => 'Sala Libre', 'type' => 'sala', 'status' => 'disponible', 'hourly_rate' => 0]);

        $this->tecnico->assignedResources()->attach([$this->lab->id, $this->free->id]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        \App\Support\Settings::forget();
        parent::tearDown();
    }

    protected function makeUser(string $role, array $extra = []): User
    {
        static $n = 0;
        $n++;

        return User::create($extra + [
            'name' => ucfirst($role) . $n,
            'email' => "{$role}{$n}@test.com",
            'password' => 'password123',
            'role' => $role,
        ]);
    }

    /** Lunes 8 de marzo de 2027. */
    protected function monday(int $weeks = 1): string
    {
        return Carbon::parse('2027-03-01')->addWeeks($weeks)->toDateString();
    }

    protected function payload(array $over = []): array
    {
        return $over + [
            'resource_id' => $this->lab->id,
            'reservation_type' => 'unica',
            'reservation_date' => $this->monday(),
            'start_time' => '09:00',
            'end_time' => '11:30',
            'activity' => 'Práctica',
        ];
    }

    protected function pending(array $over = []): Reservation
    {
        return Reservation::create($over + [
            'user_id' => $this->externo->id,
            'resource_id' => $this->lab->id,
            'reservation_date' => $this->monday(),
            'start_time' => '09:00',
            'end_time' => '11:30',
            'activity' => 'Práctica',
            'status' => 'pendiente',
            'review_deadline' => now()->addHours(48),
        ]);
    }
}
