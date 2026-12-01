<?php
/**
 * Copyright (C) 2019-2025 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\Tickets\Lib\Tickets;

use FacturaScripts\Core\Template\ExtensionsTrait;
use FacturaScripts\Core\Template\ModelClass;
use FacturaScripts\Dinamic\Model\Agente;
use FacturaScripts\Dinamic\Model\Ticket;
use FacturaScripts\Dinamic\Model\TicketPrinter;
use FacturaScripts\Dinamic\Model\User;

/**
 * Ticket de un recibo de cliente: factura, cliente, número, fecha, importe y fecha de pago o vencimiento.
 *
 * @author Carlos García Gómez      <carlos@facturascripts.com>
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class PaymentReceipt extends BaseTicket
{
    use ExtensionsTrait;

    /**
     * Genera el ticket y lo guarda como pendiente de imprimir (cuerpo en base64).
     *
     * @param ModelClass $model Recibo de cliente.
     * @param TicketPrinter $printer Impresora de destino.
     * @param User $user Usuario que imprime.
     * @param Agente|null $agent Agente que se asocia al ticket (no se usa en este formato).
     *
     * @return bool true si se ha guardado el ticket.
     */
    public static function print(ModelClass $model, TicketPrinter $printer, User $user, ?Agente $agent = null): bool
    {
        static::init();

        $ticket = new Ticket();
        $ticket->idprinter = $printer->id;
        $ticket->nick = $user->nick;
        $ticket->title = static::$i18n->trans('receipt') . ' ' . $model->codigofactura;

        static::setHeader($model, $printer, $ticket->title);
        static::setBody($model, $printer);
        static::setFooter($model, $printer);
        $ticket->body = static::getBody();
        $ticket->base64 = true;
        $ticket->appversion = 1;

        return $ticket->save();
    }

    /**
     * Imprime los datos del recibo (factura, cliente, importe, fechas y observaciones).
     *
     * @param ModelClass $model Documento.
     * @param TicketPrinter $printer Impresora.
     *
     * @return void
     */
    protected static function setBody(ModelClass $model, TicketPrinter $printer): void
    {
        static::$escpos->setTextSize($printer->font_size, $printer->font_size);

        // imprimimos los datos del recibo
        static::$escpos->text(static::sanitize(static::$i18n->trans('invoice') . ': ' . $model->codigofactura) . "\n");
        static::$escpos->text(static::sanitize(static::$i18n->trans('customer') . ': ' . $model->getInvoice()->nombrecliente) . "\n");
        static::$escpos->text(static::sanitize(static::$i18n->trans('receipt') . ': ' . $model->numero) . "\n");
        static::$escpos->text(static::sanitize(static::$i18n->trans('date') . ': ' . $model->fecha) . "\n\n");
        static::$escpos->text(static::sanitize(static::$i18n->trans('amount') . ': ' . $model->importe . ' ' . $model->coddivisa) . "\n");

        if ($model->pagado) {
            static::$escpos->text(static::sanitize(static::$i18n->trans('payment-date') . ': ' . $model->fechapago) . "\n\n");
        } else {
            static::$escpos->text(static::sanitize(static::$i18n->trans('expiration') . ': ' . $model->vencimiento) . "\n\n");
        }

        if ($model->observaciones) {
            static::$escpos->text(static::sanitize(static::$i18n->trans('observations') . ': ' . $model->observaciones) . "\n\n");
        }
    }
}
