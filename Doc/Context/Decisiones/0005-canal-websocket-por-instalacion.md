# 0005. Canal websocket por instalación y cambio a FSPrinter

- Fecha: 2026-05-22
- Commits: `eeea259`, `369894a`, `b2195a7`, `3f15ced`, `f0bdfc5`, `d523d09`
- Estado: vigente

## Contexto

La página de envío avisa a la app mediante un relay externo. El canal debe identificar a cada instalación sin
colisiones.

## Decisión

El canal es `md5` de la URL del sitio normalizada (`Lib/FsPrinter.php`). Para localhost se añade la apikey de la primera
impresora. La clase se llamó `Mc20Printer` hasta `3f15ced`; ahora es `FsPrinter` y `Mc20Printer` queda obsoleta.

## Consecuencias

Cambiar la normalización cambia el canal y obliga a reconfigurar las apps. Se mantiene `mc20printerWs` en Twig por
compatibilidad.
