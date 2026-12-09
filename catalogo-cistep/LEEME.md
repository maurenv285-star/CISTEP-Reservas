# Actualización del catálogo CISTEP

El paquete contiene un tarifario estimado para 15 recursos y 15 fotografías de referencia con créditos. Las fotos muestran laboratorios, salas y equipos reales de distintas procedencias. Los proyectores se ilustran con modelos de la misma marca. Las tarifas son sugerencias para el proyecto académico y pueden sustituirse por las de la documentación del docente.

## Aplicar en Laragon

1. Extrae la carpeta `catalogo-cistep` dentro de `C:\laragon\www\cistep-reservas` y abre una terminal de VS Code en la raíz del proyecto.
2. Para revisar los precios antes de guardarlos, ejecuta `py .\catalogo-cistep\aplicar_catalogo.py .`. Usa `python` si ese es el comando de tu instalación. Requiere Python 3.8 o posterior.
3. Detén temporalmente el servidor de desarrollo y ejecuta `py .\catalogo-cistep\aplicar_catalogo.py . --aplicar`. Si tu proyecto usa otro archivo SQLite, añade `--base` con la ruta al archivo activo.
4. Vuelve a iniciar CISTEP y revisa **Recursos y tarifas**. Encontrarás el respaldo fechado junto a la base SQLite y los créditos en la raíz del proyecto.

El instalador actualiza las tarifas y portadas en la base existente. Retira de la ficha las ilustraciones que coinciden byte por byte con los archivos de demostración que trae el proyecto. Los archivos originales permanecen en disco para que se puedan recuperar con el respaldo. Las fotos propias que hubiera cargado el equipo se conservan en la galería. Las reservas, pagos, usuarios, asignaciones y estados de mantenimiento se mantienen. El código fuente y los seeders siguen disponibles en su versión actual.

## Tarifas propuestas

| Recurso | Bs. por hora |
| --- | ---: |
| Laboratorio de Computación 1 | 30 |
| Laboratorio de Computación 2 | 30 |
| Laboratorio de Informática | 30 |
| Laboratorio de Redes | 45 |
| Laboratorio de Robótica | 50 |
| Laboratorio de Física | 35 |
| Laboratorio de Química | 40 |
| Laboratorio de Electrónica | 45 |
| Sala Multimedia | 70 |
| Auditorio CISTEP | 100 |
| Proyector Epson X200 | 35 |
| Proyector BenQ MX560 | 35 |
| Laptop Institucional Lenovo | 20 |
| Kit de Robótica Arduino | 15 |
| Impresora 3D | 20 |

El auditorio usa la referencia municipal de Bs. 100 por hora. La sala multimedia se estimó en Bs. 70 por hora a partir de salas de reuniones de Bs. 60 y 75 por hora. Los proyectores se fijaron en Bs. 35 por hora tomando como referencia un servicio comercial de Bs. 45 por hora. La impresora 3D se fijó en Bs. 20 por hora teniendo en cuenta la referencia de Bs. 15 por hora para FDM, que cotiza el material aparte. Los laboratorios y otros equipos usan precios estimados de acuerdo con el equipamiento y el tipo de uso, pues la investigación no aportó precios locales directamente comparables para esos recursos. El programa cobra por tiempo de reserva.

- [Gobierno Autónomo Municipal de Santa Cruz, alquiler de auditorio](https://www.gmsantacruz.gob.bo/Tramites-Municipales/Secretaria-Municipal-de-Empresas-Municipales-Unidades-Desconcentradas-y-Descentralizadas/Unidad-Operativa-Desconcentrada-del-Jardin-Botanico/Tramite/?id=208)
- [Cowork Victoria, reservas](https://cowork-victoria.com/reservas.php)
- [Cowork Sopocachi, salas y tarifas](https://www.coworksopocachi.com/)
- [Merkabol, alquiler de proyector en La Paz](https://merkabol.com/imagen-y-sonido/proyectores-en-la-paz/alquiler-de-proyector-1644150633.html)
- [RealityHC, precios de impresión 3D](https://realityherramientascreativas.com/servicio-de-impresion-3d/)
