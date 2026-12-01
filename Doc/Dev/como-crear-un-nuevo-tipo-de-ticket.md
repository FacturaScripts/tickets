El plugin Tickets permite que otros plugins añadan formatos de ticket propios, que aparecen en la lista **Formato** de la pantalla **Imprimir ticket** del documento que elijas. Un formato es una clase que extiende `BaseTicket`, genera los comandos de impresión (ESC/POS) con la librería `mike42/escpos-php` y los guarda como un `Ticket`; la app de impresión los recoge después de la base de datos.

## ⚙️ Requisitos

Tu plugin depende de Tickets, así que añade en su `facturascripts.ini`:

```ini
require = 'Tickets'
```

Si el soporte de tickets es opcional en tu plugin, no lo declares en `require`: comprueba `Plugins::isEnabled('Tickets')` antes de registrar el formato, como hace el plugin Servicios.

## 1. Crear la clase del ticket

La clase extiende `FacturaScripts\Dinamic\Lib\Tickets\BaseTicket` (usa siempre `Dinamic`, no `Plugins\Tickets`) y **debe usar el trait** `FacturaScripts\Core\Template\ExtensionsTrait`: `setHeader()`, `setBody()` y `setFooter()` de `BaseTicket` lanzan los hooks de extensión (`pipe()`) sobre la clase del formato, y sin el trait fallan con un error de método inexistente.

Es obligatorio implementar `print()`, que `BaseTicket` declara así:

```php
abstract public static function print(ModelClass $model, TicketPrinter $printer, User $user, ?Agente $agent = null): bool;
```

Cada método de `BaseTicket` que usarás desde `print()` y `setBody()`:

- **`static::init()`**: prepara la impresora virtual (`static::$escpos`, sobre `static::$connector`) y el traductor `static::$i18n`. Se llama siempre al principio de `print()`.
- **`static::setHeader($model, $printer, $title)`**: imprime el logotipo guardado en la impresora (si está activado), los datos de la empresa, el título que le pases, los datos del cliente (en presupuestos, pedidos, albaranes y facturas de cliente) y la cabecera de la impresora.
- **`static::setBody($model, $printer)`**: imprime las líneas, los subtotales y el total. La versión de `BaseTicket` solo imprime algo para presupuestos, pedidos, albaranes y facturas de cliente. Sobrescríbelo para personalizar el cuerpo.
- **`static::setFooter($model, $printer)`**: imprime el pie de página de la impresora.
- **`static::getBody()`**: deja espacio, abre el cajón si se ha pedido, corta el papel y devuelve los comandos en base64, listos para guardarlos en `$ticket->body`.
- **`static::sanitize($texto)`**: convierte el texto a caracteres que la impresora soporta. Pásale todo el texto que imprimas.

`setHeader()`, `setBody()` y `setFooter()` son `protected static`, así que puedes sobrescribirlos en tu clase.

Ejemplo de un ticket `Resumen`, que imprime la cabecera y el pie estándar y, en el cuerpo, el cliente y el total:

```php
<?php

namespace FacturaScripts\Plugins\MiPlugin\Lib\Tickets;

use FacturaScripts\Core\Template\ExtensionsTrait;
use FacturaScripts\Core\Template\ModelClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Lib\Tickets\BaseTicket;
use FacturaScripts\Dinamic\Model\Agente;
use FacturaScripts\Dinamic\Model\Ticket;
use FacturaScripts\Dinamic\Model\TicketPrinter;
use FacturaScripts\Dinamic\Model\User;

class Resumen extends BaseTicket
{
    use ExtensionsTrait;

    public static function print(ModelClass $model, TicketPrinter $printer, User $user, ?Agente $agent = null): bool
    {
        // prepara la impresora virtual y el traductor
        static::init();

        // el ticket guarda los comandos de impresión y los envía la aplicación
        $ticket = new Ticket();
        $ticket->idprinter = $printer->id;
        $ticket->nick = $user->nick;
        $ticket->title = static::$i18n->trans('summary') . ' ' . $model->codigo;

        // el agente es opcional
        if ($agent) {
            $ticket->codagente = $agent->codagente;
        }

        static::setHeader($model, $printer, $ticket->title);
        static::setBody($model, $printer);
        static::setFooter($model, $printer);

        // getBody() añade el avance de papel, abre el cajón si se ha pedido y corta
        $ticket->body = static::getBody();
        $ticket->base64 = true;
        $ticket->appversion = 1;

        return $ticket->save();
    }

    protected static function setBody(ModelClass $model, TicketPrinter $printer): void
    {
        static::$escpos->setTextSize($printer->font_size, $printer->font_size);

        // sanitize() quita los caracteres que la impresora no soporta
        static::$escpos->text(static::sanitize(static::$i18n->trans('customer') . ': ' . $model->nombrecliente) . "\n\n");

        // alinea el total a la derecha usando el ancho de la impresora
        $left = static::$i18n->trans('total');
        $right = Tools::number($model->total);
        $spaces = max(1, $printer->linelen - strlen($left) - strlen($right));
        static::$escpos->text(static::sanitize($left . str_repeat(' ', $spaces) . $right) . "\n");
    }
}
```

Algunas claves del ejemplo:

- `$ticket->save()` devuelve `true` cuando el ticket queda guardado como pendiente de imprimir; la app lo imprime después.
- `$printer->linelen` es el ancho del ticket en caracteres (48 por defecto): úsalo para alinear columnas.
- Las copias y el cajón **no** se gestionan dentro de `print()`: lo hace el controlador `SendTicket`, que llama a `print()` una vez por copia y activa el cajón solo en la primera. No llames a `setOpenDrawer()` desde `print()`.
- Para traducir dentro del ticket usa `static::$i18n->trans()`, que es el traductor que inicializa `init()` y el que usan los formatos del plugin (`summary`, `customer` y `total` son claves del programa). Mantén una sola forma de traducir en toda la clase.

## 2. Registrar el formato

El formato se registra en el método `init()` de la clase `Init` de tu plugin con `SendTicket::addFormat()`, cuya firma es:

```php
public static function addFormat(string $className, string $modelName, string $label): void
```

- **`$className`**: nombre completo de la clase del formato (`Resumen::class`).
- **`$modelName`**: nombre de la clase del modelo al que se aplica, sin espacio de nombres (`'FacturaCliente'`). Es el valor de `modelClassName()` del documento.
- **`$label`**: texto de la opción en la lista **Formato**. La vista lo pasa por `trans()`, así que puede ser una clave de traducción (del programa o de la carpeta `Translation` de tu plugin) o un texto directo.

Si ya hay un formato con la misma clase para ese modelo, `addFormat()` no lo repite. Registra el formato una vez por cada modelo en el que quieras ofrecerlo. Igual que hace el plugin Tickets, comprueba antes con `class_exists` que el controlador existe:

```php
<?php

namespace FacturaScripts\Plugins\MiPlugin;

use FacturaScripts\Core\Template\InitClass;
use FacturaScripts\Dinamic\Lib\Tickets\Resumen;

final class Init extends InitClass
{
    public function init(): void
    {
        $sendTicketClass = '\\FacturaScripts\\Dinamic\\Controller\\SendTicket';
        if (false === class_exists($sendTicketClass)) {
            return;
        }

        $models = ['PresupuestoCliente', 'PedidoCliente', 'AlbaranCliente', 'FacturaCliente'];
        foreach ($models as $model) {
            $sendTicketClass::addFormat(Resumen::class, $model, 'summary');
        }
    }

    public function uninstall(): void
    {
    }

    public function update(): void
    {
    }
}
```

Con esto, al elegir **Ticket** en el botón **Imprimir** de uno de esos documentos, la lista **Formato** ofrece **Resumen**.

⚠️ El cuerpo estándar (`BaseTicket::setBody()`) solo sabe imprimir las líneas de los documentos de venta de cliente. Si registras tu formato para otro modelo (un recibo, un servicio, una factura de proveedor), sobrescribe `setBody()` e imprime tú los datos de ese modelo, como hace el formato de recibo del plugin.

## 3. Modificar los formatos existentes con extensiones

Para añadir contenido a un formato sin reemplazarlo, registra una extensión en su clase. Los formatos `Normal`, `Gift` y `PaymentReceipt` usan `ExtensionsTrait` y `BaseTicket` lanza estos hooks:

- `setHeaderBefore` y `setHeaderAfter`, al inicio y al final de la cabecera.
- `setBodyBefore` y `setBodyAfter`, al inicio y al final del cuerpo. `Gift` también los lanza; `PaymentReceipt` no, porque sustituye el cuerpo.
- `setFooterBefore` y `setFooterAfter`, al inicio y al final del pie.

Cada hook recibe `$model` y `$printer`. Una extensión es una clase con un método público por hook, que devuelve un `Closure`. Dentro del closure, `static::$escpos` y `static::sanitize()` funcionan igual que en el formato. El closure **no debe devolver ningún valor**: si devuelve algo distinto de `null`, se detiene la ejecución del resto de extensiones del hook.

```php
<?php

namespace FacturaScripts\Plugins\MiPlugin\Extension\Lib\Tickets;

use Closure;
use FacturaScripts\Core\Template\ModelClass;
use FacturaScripts\Dinamic\Model\TicketPrinter;

class NormalFooter
{
    public function setFooterAfter(): Closure
    {
        return function (ModelClass $model, TicketPrinter $printer) {
            static::$escpos->text("\n" . static::sanitize('Gracias por su visita') . "\n");
        };
    }
}
```

Se registra en el `init()` de tu `Init`, sobre la clase del formato:

```php
use FacturaScripts\Dinamic\Lib\Tickets\Normal;
use FacturaScripts\Plugins\MiPlugin\Extension\Lib\Tickets\NormalFooter;

Normal::addExtension(new NormalFooter());
```

Cada formato guarda sus extensiones por separado: la de `Normal` no afecta a `Gift` ni a tu propio formato.

## 4. Imprimir desde tu código

Para generar un ticket sin pasar por la pantalla **Imprimir ticket**, llama a `print()` del formato con una impresora y un usuario. Los ajustes `setOpenDrawer()` y `setLines()` guardan su valor en una propiedad estática, así que hay que restablecerlos al terminar:

```php
use FacturaScripts\Dinamic\Lib\Tickets\Normal;

// abre el cajón con este ticket (hay que llamarla antes que print())
Normal::setOpenDrawer(true);

// imprime estas líneas en lugar de las del documento
Normal::setLines($lines);

$ok = Normal::print($model, $printer, $user);

// restablece los valores
Normal::setOpenDrawer(false);
Normal::setLines();
```

- **`setOpenDrawer(bool $openDrawer = true)`**: si está activo, `getBody()` añade al ticket el comando de abrir el cajón. Debe llamarse antes que `print()`.
- **`setLines(?array $lines = null)`**: indica las líneas que imprimen los formatos de venta en lugar de `$model->getLines()`. Sin parámetros vuelve a las líneas del documento.

## Ver también

- [Imprimir un ticket de factura](../User/imprimir-un-ticket-de-factura.md)
