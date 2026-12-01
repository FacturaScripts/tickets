# 0001. Los tickets se guardan en base de datos y los imprime una app externa

- Fecha: 2021-08-13
- Commits: `1f1f2ab`, `5926443`, `3c1ba52`
- Estado: vigente

## Contexto

FacturaScripts corre en un servidor y la impresora térmica suele estar en el equipo del mostrador, así que el servidor
no puede escribirle directamente.

## Decisión

El servidor genera el ticket (`Model/Ticket.php`, tabla `tickets_docs`) y una app de escritorio lo recoge por la API
y lo marca como impreso. Cada impresora (`TicketPrinter`) tiene su propia ApiKey, creada al guardarla, con solo GET y
PUT sobre `ticketes` y `ticketprinteres`. Al activar el plugin solo se habilita la API si no hay `FS_API_KEY` en la
configuración (`Init::setAPI`).

## Alternativas

Se creó primero una única clave de API `tickets` al activar el plugin; se eliminó al crear una clave por impresora
(`5926443`). En 2025 se probó imprimir desde el navegador (QZ Tray / WebUSB) y se retiró, ver
[0004](0004-retirada-de-qz-tray.md).

## Consecuencias

Borrar una impresora borra su ApiKey. Un cambio en el modelo de datos del ticket afecta a la app, cuyo código no está en
este repositorio (por eso existe `appversion`).
