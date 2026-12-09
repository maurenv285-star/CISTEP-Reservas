# Actividad 12 · Registro de verificación

**Fecha:** 8 de diciembre de 2026. **Alcance:** instalación activa en consulta y copia aislada con SQLite y datos de prueba.

## Qué se comprobó

- **Usuario.** Reserva única del 21/12 con efectivo. El externo eligió el método, el técnico registró la recepción y la reserva quedó confirmada. Reserva recurrente del 23/12 y 25/12. Gerencia abrió un comprobante sintético, validó el único pago por las dos fechas y ambas quedaron confirmadas. Se comprobó la consulta de Recursos con los cuatro roles. La fila recurrente incluyó el enlace de WhatsApp con las dos fechas y apertura prevista en otra pestaña.
- **Administración.** Consulta de Usuarios y cuentas, Configuración general y Registro de actividad. Se creó, editó, desactivó y reactivó una cuenta de prueba. Guardar 09:15 a 19:45 hizo que Nuevo recurso propusiera ese horario. El Auditorio de la copia conservó 08:00 a 20:00.
- **Instalación.** PHP 8.4.21, Laravel 13.9.0, Composer 2.8.9, Node.js 26.13.0 y npm 11.20.0. Instalación activa con 14 migraciones aplicadas y cero pendientes. /up respondió HTTP 200 tanto en la instalación activa (8000) como en la copia (8127). En la copia con dependencias existentes se generó una clave independiente, se aplicaron las 14 migraciones a SQLite vacía, se cargaron datos de prueba y se compiló con Vite. schedule:list mostró reservations:expire cada minuto. La zona efectiva era UTC.
- **Base de datos.** C:/laragon/www/cistep-reservas/database/database.sqlite y C:/laragon/www/cistep-reservas/storage/app/private. Se verificaron 22 tablas y 178 columnas. Comprueban presencia 15 de 15 fotos y 2 de 2 comprobantes sin mostrar sus archivos. integrity_check devolvió ok y foreign_key_check cero filas. En la restauración aislada se compararon los datos de las 22 tablas y los archivos mediante SHA-256. Laravel leyó una foto y el comprobante sintético del directorio recuperado.

## Pendientes

- Abrir el cliente externo de WhatsApp y revisar el borrador allí. La prueba local llegó hasta verificar el destino y el contenido del enlace. No se envió ningún mensaje.
- Comprobar el QR bancario oficial. La versión activa carece de un archivo configurado para ese QR.
- Ejecutar una instalación sin dependencias previamente disponibles y verificar el planificador en el servidor final.
- Ejecutar CISTEP_respaldo.py con su interfaz propia cuando se disponga del archivo. El respaldo y la restauración con SQLite ya se comprobaron en la copia aislada.

## Capturas

Las imágenes operativas muestran datos de demostración. Los recortes ocultan correos, teléfonos, códigos y archivos de comprobantes. E15 registra la consulta a /up de la instalación activa.

- [E01](capturas/01-catalogo-externo.jpg) **Externo · Recursos y laboratorios.** Ver ficha y Reservar en el catálogo de Recursos y tarifas.
- [E02](capturas/02-reserva-unica.jpg) **Externo · Nueva reserva.** Reserva única, franja, actividad, estimación y botón Enviar solicitud.
- [E03](capturas/03-reserva-recurrente.jpg) **Externo · Nueva reserva.** Generar fechas con estos días llenó Fechas solicitadas con dos fechas.
- [E04](capturas/04-opciones-de-pago.jpg) **Externo · Pago de la solicitud.** Opciones Enviar comprobante y Elegir efectivo para una reserva aprobada.
- [E05](capturas/05-eleccion-efectivo.jpg) **Externo · Voucher de pago.** Después de Elegir efectivo se muestran Efectivo y Pendiente de recibir efectivo.
- [E06](capturas/06-tecnico-recepcion.jpg) **Técnico · Detalle de Solicitudes esperando pago.** Cobro en efectivo y Confirmar recepción de efectivo.
- [E07](capturas/07-gerencia-comprobante.jpg) **Gerente · Pagos y comprobantes.** En Comprobantes en revisión se muestran Comprobante, Validar, Observar y Rechazar.
- [E08](capturas/08-admin-usuarios.jpg) **Administrador · Usuarios y cuentas.** La fila de prueba queda Activa después de crear, editar, desactivar y reactivar.
- [E09](capturas/09-admin-configuracion.jpg) **Administrador · Configuración general.** Estado del sistema y valores guardados de apertura 09:15 y cierre 19:45.
- [E10](capturas/10-horario-recurso.jpg) **Técnico · Nuevo recurso.** El formulario propone 09:15 en Abre y 19:45 en Cierra.
- [E11](capturas/11-estado-up-aislada.jpg) **Soporte · Comprobación de arranque de la copia.** /up respondió HTTP 200 en el puerto aislado 8127.
- [E12](capturas/12-admin-actividad.jpg) **Administrador · Registro de actividad.** Filtro Tipo de acción y registro configuracion.actualizada.
- [E13](capturas/13-whatsapp-confirmadas.jpg) **Técnico · Solicitudes confirmadas.** WhatsApp está disponible para la recurrente confirmada de dos fechas.
- [E14](capturas/14-gerencia-validado.jpg) **Gerente · Pagos validados.** Los dos pagos de prueba aparecen validados con su método: Digital o Efectivo.
- [E15](capturas/15-estado-up-activa.jpg) **Soporte · Comprobación de arranque de la instalación activa.** /up respondió HTTP 200 en el puerto 8000.
- [E16](capturas/16-tecnico-inicio.jpg) **Técnico · Panel del técnico.** Tarjetas Mis recursos, Por revisar, Esperando pago y Confirmadas.
