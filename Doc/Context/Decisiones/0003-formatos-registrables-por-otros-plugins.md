# 0003. Formatos de ticket registrables y movidos a sus plugins

- Fecha: 2023-07-26
- Commits: `7b7780f`, `16d1929`, `e75dfc2`, `040889a`, `a3404a1`
- Estado: vigente

## Contexto

TicketBai, servicios técnicos y República Dominicana estaban dentro de Tickets aunque solo sirven a plugins concretos.

## Decisión

`SendTicket::addFormat()` permite a cualquier plugin registrar un formato (clase + modelo + etiqueta). Tickets solo
registra `normal`, `gift` y `receipt`; los demás formatos se movieron a sus plugins el 2024-02-20.
`Init::loadFormatTickets()` comprueba que `SendTicket` existe antes de usarlo (`a3404a1`).

## Consecuencias

Los formatos de otros plugins extienden `BaseTicket` y dependen de su API protegida y de los hooks `pipe(...)`.
Cambiar firmas de `BaseTicket` rompe plugins externos que no están en este repositorio.
