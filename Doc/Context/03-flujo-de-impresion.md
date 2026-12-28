# Flujo de impresión

De pulsar «Ticket» en un documento a que salga el papel.

## Cómo es hoy

1. **Disparo.** `ExportManager::addOption('Ticket', 'ticket', ...)` (`Init.php`) añade «Ticket» al menú de impresión.
   `Lib/Export/TicketExport.php` no genera documento: su `show()` responde con una cabecera `Refresh` a
   `SendTicket?modelClassName=...&modelCode=...`.
2. **Pantalla `SendTicket`** (`Controller/SendTicket.php`, `View/SendTicket.html.twig`). Carga el documento; si falta
   o no existe la clase, muestra `View/Error/SendTicket.html.twig`. Lista las impresoras; las activas
   (`isActive()`) en verde y las demás en aviso con su última actividad. Se elige formato (los registrados para ese
   modelo), copias (1 a 10) y si abrir el cajón.
3. **Aviso a la app.** Al cargar, la página hace un `fetch` POST `{action: 'print'}` a la URL del relay
   (`fsprinterWs()`, ver más abajo). Si falla, muestra el error del websocket y un enlace a la descarga.
4. **Generación.** `printAction()` instancia el formato y llama a `print($model, $printer, $user)` tantas veces como
   copias; el cajón solo se abre en la primera (`setOpenDrawer`). Cada `print()` crea un `Ticket` con `base64 = true`
   y `printed = false`, y redirige al documento.
5. **Recogida.** La app (FSPrinter) consulta por la API de FacturaScripts los `ticketes` pendientes de su impresora
   con la apikey de esa impresora, los imprime y los marca como impresos (el plugin no contiene ese código).

### Dentro de un formato

`print()` -> `init()` crea un `Printer` de `mike42/escpos-php` sobre un `DummyPrintConnector` (no hay impresora real
en el servidor) -> `setHeader()` (empresa, título, cliente, dirección de envío, cabecera del usuario) -> `setBody()`
(líneas, subtotales, descuentos globales, IVA, recargo, IRPF por porcentaje, total, formas de pago, recibos) ->
`setFooter()` -> `getBody()` (avanza papel, abre cajón si procede, corta y devuelve los bytes en base64).

Formatos: `Normal` (todo), `Gift` (solo cantidad y descripción, sin precios), `PaymentReceipt` (recibo de cliente).
`BaseTicket::setLines()` permite imprimir unas líneas distintas a las del documento (pre-tickets, `98be536`).

### Canal con la app (`Lib/FsPrinter.php`)

La URL del relay es la base + `md5(siteUrl normalizada) + '/print'`. La base es la constante `FSPRINTER_URL` de
`config.php` si está definida (para probar con un ai-server local) y, si no, `BASE_URL`. La app debe compilarse contra
ese mismo servidor (`--dart-define=RELAY_HOST=...`). `normalize()` iguala mayúsculas, puerto por defecto,
barra final y query para que variaciones triviales no creen canales distintos. Si la URL es localhost/127.0.0.1/::1,
se añade la apikey de la primera impresora para que dos instalaciones locales no compartan canal (`369894a`).
`channelSuffix()` da los 4 últimos caracteres para comprobar visualmente que app y servidor usan el mismo canal.
Funciones Twig: `fsprinterWs`, `fsprinterChannel` y `mc20printerWs` (solo compatibilidad).

### Vía alternativa `get-escpos`

`SendTicket::getEscposAction()` genera el ESC/POS, lo devuelve en JSON y borra el ticket temporal. Era el camino de la
impresión directa desde el navegador (modal con QZ Tray / WebUSB); esos modales se eliminaron (`4aea04b`) y hoy
ninguna vista del plugin lo invoca.

## Por qué

- Imprimir en el servidor a una impresora local es imposible, de ahí el intercambio por base de datos + app.
- El relay websocket avisa a la app para que no dependa solo de sondear (por el código y los commits `eeea259`,
  `211085c`; el protocolo de la app no está en este repositorio).
- Se quitó la petición `<img>` a 127.0.0.1:8089 porque disparaba el aviso de acceso a la red local del navegador
  (`b884893`).

## Al cambiarlo

- Probar con una impresora conectada y con ninguna; con copias > 1 y con cajón.
- Cualquier cambio en la normalización de `siteUrl` cambia el canal de todas las instalaciones y obliga a reconectar
  las apps: ver `Test/main/Lib/FsPrinterTest.php`.
