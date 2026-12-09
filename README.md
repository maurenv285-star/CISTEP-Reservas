# Sistema web de reservas CISTEP

Sistema web para gestionar las reservas de laboratorios, salas y equipos del Centro Integral de Servicios Tecnológicos de Potosí (CISTEP). Centraliza el catálogo, la disponibilidad por fecha y hora, las solicitudes y el registro de pagos.

- **Autora:** Mauren Fernanda Villca Salas
- **Asignatura:** Taller de Desarrollo de Software (INF-760)
- **Docente:** M. Sc. Erick Sierra Caballero
- **Universidad:** Universidad Autónoma Tomás Frías, Facultad de Ciencias Puras, Ingeniería Informática

## Funciones principales

- Catálogo de recursos con tarifas, estado y horario.
- Calendario semanal de disponibilidad y bloqueos.
- Reservas únicas y recurrentes, con comprobación de cruces de horario.
- Flujo de solicitud: pendiente, aprobada y confirmada.
- Pagos en efectivo o con comprobante digital, con registro del responsable.
- Reportes con exportación.
- Cuatro perfiles: usuario externo, técnico, gerente y administrador.

## Tecnologías

PHP 8.4, Laravel 13, Blade, Bootstrap 5, Vite, SQLite, PHPUnit.

## Requisitos

- PHP 8.3 o superior
- Composer
- Node.js y npm

## Instalación

```bash
git clone https://github.com/maurenv285-star/CISTEP-RESERVAS.git
cd CISTEP-RESERVAS
composer install
copy .env.example .env
php artisan key:generate
php artisan migrate --seed
npm install
npm run build
php artisan serve
```

La aplicación queda disponible en http://127.0.0.1:8000. En Linux o macOS, usa `cp` en lugar de `copy`.

Si Laravel pregunta si desea crear el archivo de base de datos SQLite, responde que sí.

## Cuentas de prueba

Los datos de prueba los crea el seeder (`database/seeders/DatabaseSeeder.php`).

| Perfil | Correo | Contraseña |
| --- | --- | --- |
| Usuario externo | [correo] | [contraseña] |
| Técnico | [correo] | [contraseña] |
| Gerente | [correo] | [contraseña] |
| Administrador | [correo] | [contraseña] |

Son cuentas de demostración, no datos reales.

## Pruebas

```bash
php artisan test
```

La última ejecución registrada fue de 117 pruebas aprobadas de 125. Los ocho fallos están documentados en el informe.

## Documentación

El informe final del proyecto está en la carpeta `DocumentoFinal-INF760`.

## Estado y limitaciones

Es una versión local para demostración académica. El levantamiento de requisitos usó escenarios simulados, y las pruebas con Cypress y JMeter y la medición de cobertura quedaron pendientes.