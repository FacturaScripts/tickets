# Modelo de datos

Dos tablas: las impresoras y los tickets que se les envían.

## Cómo es hoy

### `tickets_printers` (`Model/TicketPrinter.php`)

Una fila por impresora (por app conectada). Campos:

- `apikey` / `idapikey`: la clave de API propia de la impresora (FK `ca_tickets_printers_api`). Se crea sola al guardar
  una impresora nueva y se borra con ella.
- `lastactivity`: última vez que la app dio señales de vida. `isActive()` es verdadero si fue hace menos de
  `MAX_INACTIVITY` (600 s). Solo es de lectura en la edición; la actualiza la app por API (por el código, no hay otro
  escritor en el plugin).
- `linelen`: caracteres por línea (48 por defecto; 32 para papel de 58 mm). Condiciona todo el maquetado.
- `font_size`, `head_font_size`, `footer_font_size`, `title_font_size`: tamaños ESC/POS.
- `head`, `footer`: texto de cabecera y pie (se limpia el HTML al guardar).
- `print_*`: banderas de qué imprimir (datos de empresa, líneas, descuentos, precios, formas de pago, recibos, datos
  fiscales y dirección de envío del cliente, logo almacenado en la impresora). Los valores por defecto están en `clear()`.
- `print_name_terminal`: la lee `BaseTicket::setHeaderTPV()` con `isset()`; no es una propiedad de `TicketPrinter` ni
  columna de `tickets_printers.xml`, la aporta otro plugin (TPVneo) si existe.

### `tickets_docs` (`Model/Ticket.php`)

Un ticket por impresión.

- `body`: contenido. Con `base64 = true` son los comandos ESC/POS en base64 (lo que generan todos los formatos actuales);
  si no, texto plano que se normaliza (sin acentos ni HTML) al guardar.
- `printed`: la app lo marca al imprimir. `printdelay` (segundos) se calcula en `save()` como diferencia entre
  `creationdate` y ahora cuando `printed` pasa a verdadero (`63eceaf`).
- `idprinter` (FK con borrado en cascada), `nick`, `codagente` (FK a `agentes`), `title`.
- `appversion`: versión mínima de la app necesaria; los formatos actuales ponen 1 (`5547c82`).

Relaciones: `Ticket::getPrinter()` y `TicketPrinter::getApiKey()`. Al borrar una impresora se borra su ApiKey, y los
tickets caen por la FK.

## Por qué

- La tabla se llamaba `tickets` y se renombró a `tickets_docs` para evitar conflictos con otros plugins (`c7916d3`,
  `92f5871`).
- Las columnas `cutcommand` y `opencommand` de la impresora (comandos configurables) se eliminaron cuando se rehízo
  la impresión (`9a0f131`); hoy `TicketPrinter::getCommandStr()` los fija (ver [05-puntos-delicados.md](05-puntos-delicados.md)).
- Los permisos de la ApiKey de una impresora: solo GET y PUT sobre los recursos `ticketes` y `ticketprinteres`, sin
  acceso completo (`3c1ba52`, `5926443`).

## Al cambiarlo

- Añadir una opción `print_*`: columna en el XML, propiedad y valor en `clear()`, campo en `XMLView/EditTicketPrinter.xml`,
  uso en `BaseTicket` y traducción.
- Al ser tablas de plugin, probar la actualización en una instalación con datos y en MySQL y PostgreSQL.
