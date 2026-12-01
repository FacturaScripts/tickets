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
 * Formato de ticket completo: cabecera, líneas con precios según la impresora, impuestos, totales, formas de pago y pie.
 *
 * @author Carlos García Gómez      <carlos@facturascripts.com>
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
class Normal extends BaseTicket
{
    use ExtensionsTrait;

    /**
     * Genera el ticket y lo guarda como pendiente de imprimir (cuerpo en base64).
     *
     * @param ModelClass $model Documento de venta a imprimir.
     * @param TicketPrinter $printer Impresora de destino.
     * @param User $user Usuario que imprime.
     * @param Agente|null $agent Agente que se asocia al ticket, si lo hay.
     *
     * @return bool true si se ha guardado el ticket.
     */
    public static function print(ModelClass $model, TicketPrinter $printer, User $user, ?Agente $agent = null): bool
    {
        static::init();

        $ticket = new Ticket();
        $ticket->idprinter = $printer->id;
        $ticket->nick = $user->nick;
        $ticket->title = self::$i18n->trans($model->modelClassName() . '-min') . ' ' . $model->codigo;

        static::setHeader($model, $printer, $ticket->title);
        static::setBody($model, $printer);
        static::setFooter($model, $printer);
        $ticket->body = static::getBody();
        $ticket->base64 = true;
        $ticket->appversion = 1;

        if ($agent) {
            $ticket->codagente = $agent->codagente;
        }

        return $ticket->save();
    }
}
