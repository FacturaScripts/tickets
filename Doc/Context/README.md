# Tickets: contexto del equipo

Esta carpeta guarda **por qué el código es como es**: las decisiones que no se ven leyendo una sola clase, para que
todo el equipo y los agentes trabajen con el mismo contexto. Lee este índice y abre solo el tema o la decisión que
necesites.

Se puede dividir en tantos archivos y subcarpetas como haga falta; este índice dice qué hay en cada uno y se actualiza
en el mismo trabajo que cambia el código.

## Temas

- [`01-arquitectura.md`](01-arquitectura.md): piezas del plugin, dependencias y qué toca del core.
- [`02-modelo-de-datos.md`](02-modelo-de-datos.md): tablas `tickets_printers` y `tickets_docs`, campos y relaciones.
- [`03-flujo-de-impresion.md`](03-flujo-de-impresion.md): de pulsar «Ticket» a que la app imprima; canal websocket.
- [`04-formatos-y-extensiones.md`](04-formatos-y-extensiones.md): formatos, registro desde otros plugins y hooks.
- [`05-puntos-delicados.md`](05-puntos-delicados.md): caracteres, comandos de corte/cajón, compatibilidad y trampas.
- [`06-evolucion.md`](06-evolucion.md): etapas del código según el historial.

## Decisiones

- [`0001`](Decisiones/0001-tickets-en-base-de-datos-y-app-externa.md): por qué el ticket va a base de datos y lo imprime una app.
- [`0002`](Decisiones/0002-escpos-generado-en-servidor.md): por qué el ESC/POS se genera en el servidor.
- [`0003`](Decisiones/0003-formatos-registrables-por-otros-plugins.md): formatos registrables y movidos a otros plugins.
- [`0004`](Decisiones/0004-retirada-de-qz-tray.md): por qué se quitó la impresión desde el navegador.
- [`0005`](Decisiones/0005-canal-websocket-por-instalacion.md): canal del relay por instalación y paso a FSPrinter.
