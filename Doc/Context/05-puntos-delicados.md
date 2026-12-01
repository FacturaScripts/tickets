# Puntos delicados

Lo que se rompe con facilidad o tiene deuda conocida.

## Cómo es hoy

- **Caracteres especiales.** Las impresoras térmicas no aceptan UTF-8. `BaseTicket::sanitize()` convierte a UTF-8 válido
  (desde ISO-8859-1 si hace falta) y transliteras acentos, `€` -> `EUR`, etc. `Ticket::sanitize()` hace algo parecido para
  cuerpos que no son base64. Se corrigió en `b63cedd` y `6b2d0bc` (bug con caracteres no UTF-8). Todo texto de usuario
  que se imprima debe pasar por `static::sanitize()`.
- **Comandos de corte y apertura.** Hubo tres versiones: columnas configurables por impresora (hasta `9a0f131`),
  bytes fijos (`9e99211`) y los actuales (`bc390fa`, «Corregidos los comandos de corte y apertura»). `getCommandStr()`
  solo se usa en `TicketPrinter::openDrawer()`; los formatos usan `Printer::pulse()` y `cut()` de la librería.
- **Abrir cajón.** Desactivado por defecto (`5d7d0a4`); se activa por petición con `setOpenDrawer()`. Está fijado a
  `static` y `SendTicket` lo restablece a falso al terminar.
- **Descuentos globales.** `netosindto`, `dtopor1` y `dtopor2` se imprimen en `setBody()`; hubo un fallo en que no se
  mostraban (`cfc80ab`). El IRPF se desglosa por porcentaje (`e4919ab`) y se arregló un `recargop` indefinido (`137f3f2`).
- **Prepagos.** `PrePago` pasó a `PrePagoCli` y `Where::column` a `Where::eq` (`02192fb`).
- **Compatibilidad.** `Mc20Printer` y la función Twig `mc20printerWs` se mantienen por compatibilidad (el plugin pasó de
  la app mc20printer a FSPrinter en `3f15ced`). La clase `FsPrinter` no puede ser `final` porque `Mc20Printer` la extiende
  (`f0bdfc5`, el error ya se produjo con `final` en la clase antigua).
- **Aviso de Mac.** FSPrinter no está notarizada: la pestaña de descarga avisa solo en Mac del comando para quitar la
  cuarentena (`02ebf78`, `03a76b2`). Los enlaces de descarga apuntan a las `releases/latest` de GitHub; se actualizaron
  muchas veces (`73549f3`, `6f8d0ed`...).

## Por qué

El historial muestra errores que se repiten: texto no imprimible, números de columna que no cuadran con 32/48
caracteres y diferencias entre impresoras al cortar/abrir cajón. Por eso hay tests de caracteres especiales en
`Test/main/Lib/Tickets/NormalTest.php`.

## Al cambiarlo

- Probar con `linelen` 32 y 48, con documentos con descuentos, recargo de equivalencia, IRPF y varias formas de pago.
- No usar `Tools::lang()` y `static::$i18n` indistintamente: ambos aparecen en `BaseTicket`.
