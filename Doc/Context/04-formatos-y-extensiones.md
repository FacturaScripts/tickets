# Formatos de ticket y puntos de extensión

Otros plugins pueden añadir formatos y modificar los existentes.

## Cómo es hoy

- **Registro.** `SendTicket::addFormat($className, $modelName, $label)` guarda el formato (sin duplicar la misma clase
  para el mismo modelo) y `getFormats($modelName)` lo devuelve a la vista. `Init::loadFormatTickets()` registra:
  `normal` y `gift` para presupuesto, pedido, albarán y factura de cliente, y `receipt` para `ReciboCliente`.
- **Contrato.** Un formato extiende `BaseTicket` e implementa
  `print(ModelClass $model, TicketPrinter $printer, User $user, ?Agente $agent = null): bool`.
- **Hooks.** `Normal`, `Gift` y `PaymentReceipt` usan `ExtensionsTrait` y `BaseTicket` llama a
  `pipe('setHeaderBefore'|'setHeaderAfter'|'setBodyBefore'|'setBodyAfter'|'setFooterBefore'|'setFooterAfter', $model, $printer)`.
  Una extensión (`addExtension`) puede añadir texto al ESC/POS (`static::$escpos`) en esos puntos.
- **Integraciones con otros plugins** (comprobadas con `Plugins::isEnabled`): `PrePagos` (anticipos como formas de pago
  en documentos que no son factura), `Trazabilidad` (números de serie bajo cada línea) y `TPVneo` (nombre del terminal,
  pago en efectivo y cambio).

## Por qué

- El registro de formatos desde plugins llegó con `7b7780f` (tarea #1939). Antes, `SendTicket` tenía un `switch`.
- TicketBai, servicios técnicos y República Dominicana vivieron aquí como formatos propios y se movieron a sus plugins
  el 2024-02-20 (`16d1929`, `e75dfc2`, `040889a`): el plugin queda como base genérica.
- `Gift` y `PaymentReceipt` reescriben `setBody()`. `Gift` conserva los hooks `setBodyBefore/After`; `PaymentReceipt`
  no los invoca (los de cabecera y pie sí, porque vienen de `BaseTicket`).

## Al cambiarlo

- Un formato nuevo desde otro plugin: registrarlo en su `Init` con `addFormat` y usar la clase de `Dinamic`.
- Las propiedades estáticas de `BaseTicket` (`$escpos`, `$lines`, `$openDrawer`...) son estado compartido: cada `print()`
  debe empezar con `init()` y quien llame a `setLines()`/`setOpenDrawer()` debe limpiarlos después (lo hace `SendTicket`).
