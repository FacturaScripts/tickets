# 0004. Retirada de la impresión desde el navegador (QZ Tray)

- Fecha: 2025-10-16
- Commits: `805598b`, `2329c08`, `ab49f8a`, `4aea04b`
- Estado: vigente

## Contexto

En el verano de 2025 se añadieron modales en `SendTicket` para imprimir desde el navegador con QZ Tray / WebUSB, con
selección de ancho de papel (58/80 mm) y generación de ESC/POS vía la acción `get-escpos`.

## Decisión

Se eliminó QZ Tray y el modal (`4aea04b`) y se mantuvo la entrega por app. Se añadió impresión de varias copias
(1 a 10) en la misma pantalla (`9a0f131`).

## Alternativas

La impresión desde el navegador (descartada, sin motivo explícito en el historial).

## Consecuencias

`SendTicket::getEscposAction()` y las traducciones del modal siguen en el código sin ninguna vista que los use.
