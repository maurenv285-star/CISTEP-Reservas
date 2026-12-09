<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\LaboratoryType;
use App\Models\Resource;
use App\Models\Reservation;
use App\Models\Payment;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // USUARIOS
        $tecnico = User::create([
            'name' => 'Tecnico',
            'email' => 'tecnico@cistep.com',
            'password' => Hash::make('12345678'),
            'role' => 'tecnico',
        ]);

        $admin = User::create([
            'name' => 'Administrador',
            'email' => 'admin@cistep.com',
            'password' => Hash::make('12345678'),
            'role' => 'admin',
        ]);

        $gerente = User::create([
            'name' => 'Gerente',
            'email' => 'gerente@cistep.com',
            'password' => Hash::make('12345678'),
            'role' => 'gerente',
        ]);

        $externo = User::create([
            'name' => 'Usuario Externo',
            'email' => 'externo@cistep.com',
            'password' => Hash::make('12345678'),
            'role' => 'externo',
            'phone' => '71234567',
        ]);

        // TIPOS DE LABORATORIO
        $computacion = LaboratoryType::create([
            'name' => 'Laboratorio de Computación',
            'description' => 'Espacio equipado con computadoras para prácticas, programación y capacitaciones.',
        ]);

        $informatica = LaboratoryType::create([
            'name' => 'Laboratorio de Informática',
            'description' => 'Ambiente destinado al uso de software, ofimática, programación y clases prácticas.',
        ]);

        $redes = LaboratoryType::create([
            'name' => 'Laboratorio de Redes',
            'description' => 'Espacio destinado a prácticas de redes, cableado estructurado y conectividad.',
        ]);

        $robotica = LaboratoryType::create([
            'name' => 'Laboratorio de Robótica',
            'description' => 'Espacio para prácticas con sensores, Arduino, prototipos y automatización.',
        ]);

        $fisica = LaboratoryType::create([
            'name' => 'Laboratorio de Física',
            'description' => 'Ambiente para prácticas experimentales de física.',
        ]);

        $quimica = LaboratoryType::create([
            'name' => 'Laboratorio de Química',
            'description' => 'Ambiente para actividades prácticas de química.',
        ]);

        $electronica = LaboratoryType::create([
            'name' => 'Laboratorio de Electrónica',
            'description' => 'Espacio para prácticas con circuitos, componentes electrónicos y mediciones.',
        ]);

        $multimedia = LaboratoryType::create([
            'name' => 'Sala Multimedia',
            'description' => 'Sala equipada para presentaciones, cursos, reuniones y talleres.',
        ]);

        // RECURSOS / LABORATORIOS
        $labComputacion1 = Resource::create([
            'hourly_rate' => 15,
            'laboratory_type_id' => $computacion->id,
            'name' => 'Laboratorio de Computación 1',
            'type' => 'laboratorio',
            'capacity' => 30,
            'location' => 'Bloque A - Planta Baja',
            'status' => 'disponible',
            'description' => 'Laboratorio equipado con 30 computadoras para clases prácticas.',
        ]);

        $labComputacion2 = Resource::create([
            'hourly_rate' => 15,
            'laboratory_type_id' => $computacion->id,
            'name' => 'Laboratorio de Computación 2',
            'type' => 'laboratorio',
            'capacity' => 35,
            'location' => 'Bloque A - Aula 202',
            'status' => 'disponible',
            'description' => 'Laboratorio para programación, desarrollo web y uso de software académico.',
        ]);

        $labInformatica = Resource::create([
            'hourly_rate' => 15,
            'laboratory_type_id' => $informatica->id,
            'name' => 'Laboratorio de Informática',
            'type' => 'laboratorio',
            'capacity' => 28,
            'location' => 'Bloque B - Aula 201',
            'status' => 'disponible',
            'description' => 'Ambiente para clases de informática, ofimática y prácticas de software.',
        ]);

        $labRedes = Resource::create([
            'hourly_rate' => 20,
            'laboratory_type_id' => $redes->id,
            'name' => 'Laboratorio de Redes',
            'type' => 'laboratorio',
            'capacity' => 25,
            'location' => 'Bloque B - Aula 204',
            'status' => 'disponible',
            'description' => 'Laboratorio con routers, switches y equipos de conectividad.',
        ]);

        $labRobotica = Resource::create([
            'hourly_rate' => 25,
            'laboratory_type_id' => $robotica->id,
            'name' => 'Laboratorio de Robótica',
            'type' => 'laboratorio',
            'capacity' => 20,
            'location' => 'Bloque D - Aula 301',
            'status' => 'disponible',
            'description' => 'Laboratorio para prácticas con Arduino, sensores y prototipos robóticos.',
        ]);

        $labFisica = Resource::create([
            'hourly_rate' => 0,
            'laboratory_type_id' => $fisica->id,
            'name' => 'Laboratorio de Física',
            'type' => 'laboratorio',
            'capacity' => 20,
            'location' => 'Bloque C - Aula 101',
            'status' => 'disponible',
            'description' => 'Laboratorio para prácticas de física experimental.',
        ]);

        $labQuimica = Resource::create([
            'laboratory_type_id' => $quimica->id,
            'name' => 'Laboratorio de Química',
            'type' => 'laboratorio',
            'capacity' => 18,
            'location' => 'Bloque C - Aula 102',
            'status' => 'mantenimiento',
            'description' => 'Laboratorio para prácticas de química. Actualmente se encuentra en mantenimiento.',
        ]);

        $labElectronica = Resource::create([
            'hourly_rate' => 20,
            'laboratory_type_id' => $electronica->id,
            'name' => 'Laboratorio de Electrónica',
            'type' => 'laboratorio',
            'capacity' => 22,
            'location' => 'Bloque D - Aula 302',
            'status' => 'disponible',
            'description' => 'Ambiente para prácticas con circuitos, protoboards, fuentes y multímetros.',
        ]);

        $salaMultimedia = Resource::create([
            'hourly_rate' => 25,
            'laboratory_type_id' => $multimedia->id,
            'name' => 'Sala Multimedia',
            'type' => 'sala',
            'capacity' => 40,
            'location' => 'Bloque A - Sala 3',
            'status' => 'disponible',
            'description' => 'Sala para exposiciones, cursos, reuniones y capacitaciones.',
        ]);

        $auditorio = Resource::create([
            'hourly_rate' => 40,
            'laboratory_type_id' => null,
            'name' => 'Auditorio CISTEP',
            'type' => 'sala',
            'capacity' => 100,
            'location' => 'Bloque Central',
            'status' => 'disponible',
            'description' => 'Espacio amplio para conferencias, seminarios y eventos institucionales.',
        ]);

        // EQUIPOS
        $proyector = Resource::create([
            'hourly_rate' => 5,
            'laboratory_type_id' => null,
            'name' => 'Proyector Epson X200',
            'type' => 'equipo',
            'capacity' => null,
            'location' => 'Depósito de equipos',
            'status' => 'disponible',
            'description' => 'Equipo multimedia para presentaciones y capacitaciones.',
        ]);

        $proyector2 = Resource::create([
            'hourly_rate' => 5,
            'laboratory_type_id' => null,
            'name' => 'Proyector BenQ MX560',
            'type' => 'equipo',
            'capacity' => null,
            'location' => 'Depósito de equipos',
            'status' => 'disponible',
            'description' => 'Proyector de apoyo para clases, exposiciones y reuniones.',
        ]);

        $laptop = Resource::create([
            'hourly_rate' => 5,
            'laboratory_type_id' => null,
            'name' => 'Laptop Institucional Lenovo',
            'type' => 'equipo',
            'capacity' => null,
            'location' => 'Depósito de equipos',
            'status' => 'disponible',
            'description' => 'Laptop para apoyo en actividades académicas y administrativas.',
        ]);

        $kitRobotica = Resource::create([
            'hourly_rate' => 10,
            'laboratory_type_id' => $robotica->id,
            'name' => 'Kit de Robótica Arduino',
            'type' => 'equipo',
            'capacity' => null,
            'location' => 'Laboratorio de Robótica',
            'status' => 'disponible',
            'description' => 'Kit con Arduino, sensores, cables y componentes para prácticas de robótica.',
        ]);

        $impresora3d = Resource::create([
            'laboratory_type_id' => null,
            'name' => 'Impresora 3D',
            'type' => 'equipo',
            'capacity' => null,
            'location' => 'Laboratorio de Robótica',
            'status' => 'mantenimiento',
            'description' => 'Equipo para impresión de prototipos. Actualmente en mantenimiento.',
        ]);

        // ASIGNACIÓN DE TÉCNICOS: el técnico de ejemplo atiende todos los recursos.
        $tecnico->assignedResources()->sync(Resource::pluck('id'));

        // RESERVAS DE EJEMPLO (fechas relativas a hoy; usar días de lunes a sábado)
        $dia = function (int $n) {
            $d = now()->addDays($n);
            return $d->isSunday() ? $d->addDay()->toDateString() : $d->toDateString();
        };

        Reservation::create([
            'user_id' => $externo->id,
            'resource_id' => $labComputacion1->id,
            'reservation_date' => $dia(3),
            'start_time' => '08:00',
            'end_time' => '10:00',
            'activity' => 'Práctica de programación',
            'description' => 'Uso del laboratorio para práctica académica.',
            'status' => 'pendiente',
            'review_deadline' => now()->addHours(config('cistep.review_hours')),
        ]);

        Reservation::create([
            'user_id' => $externo->id,
            'resource_id' => $labFisica->id,
            'reservation_date' => $dia(5),
            'start_time' => '14:00',
            'end_time' => '16:00',
            'activity' => 'Laboratorio de física experimental',
            'description' => 'Recurso gratuito: queda confirmada al aprobarse.',
            'status' => 'confirmada',
            'amount' => 0,
            'approved_by' => $tecnico->id,
            'approved_at' => now(),
            'access_code' => 'CISTEP-DEMO0001',
        ]);

        $porPagar = Reservation::create([
            'user_id' => $externo->id,
            'resource_id' => $labRedes->id,
            'reservation_date' => $dia(6),
            'start_time' => '10:00',
            'end_time' => '12:00',
            'activity' => 'Práctica de redes',
            'description' => 'Configuración de routers y switches.',
            'status' => 'aprobada_pago_pendiente',
            'amount' => 40.00,
            'approved_by' => $tecnico->id,
            'approved_at' => now(),
            'payment_deadline' => now()->addHours(config('cistep.payment_hours')),
        ]);

        Payment::create([
            'reservation_id' => $porPagar->id,
            'amount' => 40.00,
            'voucher_code' => 'VCH-DEMO-002',
            'status' => 'sin_comprobante',
        ]);

        $pagada = Reservation::create([
            'user_id' => $externo->id,
            'resource_id' => $salaMultimedia->id,
            'reservation_date' => $dia(7),
            'start_time' => '14:00',
            'end_time' => '16:00',
            'activity' => 'Capacitación externa',
            'description' => 'Curso de herramientas digitales.',
            'status' => 'confirmada',
            'amount' => 50.00,
            'approved_by' => $tecnico->id,
            'approved_at' => now(),
            'access_code' => 'CISTEP-DEMO0003',
        ]);

        // Solicitud de ejemplo con VARIOS recursos (una sola aprobación y un solo pago).
        $multi = Reservation::create([
            'user_id' => $externo->id,
            'resource_id' => $labInformatica->id,
            'reservation_date' => $dia(9),
            'start_time' => '16:00',
            'end_time' => '18:00',
            'activity' => 'Taller con proyección',
            'description' => 'Solicitud de ejemplo con dos recursos: laboratorio y sala multimedia.',
            'status' => 'pendiente',
            'review_deadline' => now()->addHours(config('cistep.review_hours')),
        ]);
        $multi->resources()->syncWithoutDetaching([$salaMultimedia->id]);

        Payment::create([
            'reservation_id' => $pagada->id,
            'amount' => 50.00,
            'voucher_code' => 'VCH-DEMO-001',
            'qr_code' => 'QR-SIMULADO-CISTEP-001',
            'status' => 'validado',
            'validated_by' => $gerente->id,
            'validated_at' => now(),
        ]);

        // Imágenes ilustrativas locales y características de los recursos de demostración.
        \App\Support\DemoImages::fillFeatures();
        \App\Support\DemoImages::attach();
    }
}
