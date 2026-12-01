# Arquitectura

Tickets genera tickets de venta en formato ESC/POS en el servidor y los deja en la base de datos para que una app de
escritorio (FSPrinter) los recoja a través de la API de FacturaScripts y los imprima en la impresora térmica.

## Cómo es hoy

Dependencias: `require_php = 'intl'`, `min_version = 2026.4`, `compatible = 'PrePagos'` (no es un `require`) y la
librería de composer `mike42/escpos-php` (`composer.json`; `Init.php` carga `vendor/autoload.php`). No hay `require` de
plugins. Se integran de forma opcional `PrePagos`, `Trazabilidad` y `TPVneo` (se comprueba con `Plugins::isEnabled()`).

| Pieza | Archivo | Qué hace |
|---|---|---|
| Arranque | `Init.php` | Registra la opción de exportación `ticket`, los formatos de ticket y las funciones Twig; activa la API al actualizar |
| Modelos | `Model/Ticket.php`, `Model/TicketPrinter.php` | Tickets pendientes/impresos e impresoras con sus preferencias de impresión |
| Tablas | `Table/tickets_docs.xml`, `Table/tickets_printers.xml` | Estructura de ambos modelos |
| Controlador de envío | `Controller/SendTicket.php` | Pantalla (oculta del menú) para elegir formato, copias e impresora y generar el ticket |
| Controladores de admin | `Controller/ListTicketPrinter.php`, `EditTicketPrinter.php`, `EditTicket.php` | Listado y edición de impresoras y tickets (menú `admin`) |
| Formatos | `Lib/Tickets/BaseTicket.php`, `Normal.php`, `Gift.php`, `PaymentReceipt.php` | Construyen los comandos ESC/POS de cada tipo de ticket |
| Canal con la app | `Lib/FsPrinter.php` (y `Lib/Mc20Printer.php`, obsoleta) | Calcula la URL del relay websocket de FSPrinter |
| Exportación | `Lib/Export/TicketExport.php` | Hace que el botón «Ticket» del menú de impresión redirija a `SendTicket` |
| Widget | `Lib/Widget/WidgetTicket.php` | Muestra el cuerpo del ticket decodificado si está en base64 |
| Vistas | `View/SendTicket.html.twig`, `View/Tab/DownloadPrinterApp.html.twig`, `View/Error/SendTicket.html.twig`, `XMLView/*.xml` | Interfaz |
| Tests | `Test/main/**` | Modelos, formatos y `FsPrinter`; `.github/workflows/tests.yml` los lanza en PHP 8.1 a 8.5 con MySQL y PostgreSQL |
| Release | `.github/workflows/release.yml` | Workflow manual que actualiza traducciones y crea la release con el ZIP |

No hay workers, cron, `Mod/`, extensiones de modelos ni controladores de API propios: la API es la del core
(`ApiKey`, `ApiAccess`), ver [03-flujo-de-impresion.md](03-flujo-de-impresion.md).

Del core toca: `ExportManager::addOption`, `Html::addFunction` (Twig), `Tools::settingsSet('default', 'enable_api')`,
`ApiKey`/`ApiAccess`, `Calculator::getSubTotals`, y los modelos de venta (`PresupuestoCliente`, `PedidoCliente`,
`AlbaranCliente`, `FacturaCliente`, `ReciboCliente`).

## Por qué

El diseño es el de la primera versión (`1f1f2ab`): el servidor guarda el ticket y la app lo consulta por API. Los formatos
se separaron en clases en `9ec01bc` y se unificaron en `BaseTicket` en `2090a7b`.

## Al cambiarlo

- Las clases se cargan desde `Dinamic` (`FacturaScripts\Dinamic\...`), así que otro plugin puede sobrescribirlas.
- Tras tocar tablas, XMLView o clases nuevas hay que reconstruir `Dinamic`.
- `Init::loadFormatTickets()` comprueba que existe `SendTicket` en `Dinamic` antes de registrar formatos (`a3404a1`).
