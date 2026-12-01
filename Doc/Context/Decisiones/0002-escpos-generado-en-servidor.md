# 0002. El ESC/POS se genera en el servidor con mike42/escpos-php

- Fecha: 2022-07-30
- Commits: `5547c82`, `2090a7b`
- Estado: vigente

## Contexto

Los primeros formatos construían texto y comandos a mano (por ejemplo, el comando de corte venía de una columna de la
impresora). La librería llegó junto al formato TicketBai (con QR); el historial no explica más el motivo.

## Decisión

`Lib/Tickets/BaseTicket.php` usa `Mike42\Escpos\Printer` sobre un `DummyPrintConnector` y guarda los bytes en base64
(`Ticket::base64 = true`, `appversion = 1`). La librería llegó con `composer.json` en `5547c82`; en `2090a7b` toda la
lógica común pasó a `BaseTicket`.

## Consecuencias

El texto se debe pasar por `BaseTicket::sanitize()` (la impresora no admite UTF-8). El ancho de línea sale de
`TicketPrinter::linelen`. Hay que mantener la dependencia de composer en el ZIP de la release (el workflow ejecuta
`composer install --no-dev`).
