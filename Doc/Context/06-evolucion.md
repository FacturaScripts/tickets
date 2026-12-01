# Evolución

Etapas según el historial (275 commits, 2021-08 a 2026-11, leídos completos; los de traducciones y versiones solo en título).

## Etapas

1. **Nacimiento (2021-08 a 2022).** Versión inicial con ticket normal y regalo dentro de `SendTicket`; los formatos pasan a
   clases (`9ec01bc`). Se añaden servicios, agente (`f3fc9fc`), tiempo de impresión (`63eceaf`) y la API automática
   (`3fd7fcc`, luego sustituida por una ApiKey por impresora, `5926443`). Se renombra la tabla a `tickets_docs`.
2. **Más formatos (2022-07 a 2023-05).** TicketBai y recibos de cliente (`5547c82`, `9534624`), trazabilidad, recargo
   de equivalencia y opciones de impresión por impresora (neto, logo, precios).
3. **Rediseño (2023-07 a 2023-12).** `BaseTicket` unifica la lógica (`2090a7b`), formatos registrables desde plugins
   (`7b7780f`), pre-tickets, nombre de terminal, tamaños de fuente. Compatibilidad PHP 8.2.
4. **Adelgazamiento (2024-02).** TicketBai, servicios y República Dominicana se mueven a sus plugins.
5. **Impresión desde el navegador (2025-07 a 2025-10).** Un colaborador externo añadió modales de impresión con ESC/POS,
   QZ Tray y ancho de papel (`805598b`, `2329c08`, `ab49f8a`). Todo se eliminó en `4aea04b` (2025-10-16) y se quedó la
   ruta app + base de datos, con copias múltiples (`9a0f131`). Quedó `get-escpos` sin uso.
6. **Relay websocket y FSPrinter (2025-11 a 2026-09).** Aviso a la app por websocket (`eeea259`), canal por instalación
   (`369894a`), cambio de mc20printer a FSPrinter (`3f15ced`), indicador de canal (`d523d09`).
7. **Datos del cliente y mantenimiento (2026).** Datos fiscales y dirección de envío (`41ec57f`...`e885e0d`), cajón por
   defecto desactivado, tests (desde `aa3785e`, 2025-05), workflow de release (`59f170e`), filtros de periodo y estado
   en las vistas (`60377f9`).

Versión actual: 3.22 (`facturascripts.ini`).

## Partes abandonadas

QZ Tray y los modales; las columnas `cutcommand`/`opencommand`; la clave de API global `tickets`; los formatos movidos a
otros plugins; `Cron.php` (borrado en `9ec01bc`).
