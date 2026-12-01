<?php
/**
 * Copyright (C) 2019-2026 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\Tickets;

require_once __DIR__ . '/vendor/autoload.php';

use FacturaScripts\Core\Html;
use FacturaScripts\Core\Template\InitClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Lib\ExportManager;
use FacturaScripts\Dinamic\Lib\FsPrinter;
use FacturaScripts\Dinamic\Lib\Tickets\Gift;
use FacturaScripts\Dinamic\Lib\Tickets\Normal;
use FacturaScripts\Dinamic\Lib\Tickets\PaymentReceipt;
use Twig\TwigFunction;

/**
 * Arranque del plugin Tickets: registra la opción de exportación «Ticket», los formatos de ticket
 * de los documentos de venta, las funciones Twig para comunicar con la app FSPrinter y activa la API.
 *
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
final class Init extends InitClass
{
    /**
     * Se ejecuta en cada carga: añade la exportación «Ticket», registra los formatos y las funciones Twig.
     *
     * @return void
     */
    public function init(): void
    {
        ExportManager::addOption('Ticket', 'ticket', 'fa-solid fa-receipt');
        $this->loadFormatTickets();
        $this->loadTwigFunctions();
    }

    /**
     * Se ejecuta al desinstalar el plugin. No hace nada: las tablas y las claves de API se conservan.
     *
     * @return void
     */
    public function uninstall(): void
    {
    }

    /**
     * Se ejecuta al instalar o actualizar el plugin: activa la API de FacturaScripts, necesaria para que la app recoja los tickets.
     *
     * @return void
     */
    public function update(): void
    {
        // activamos la API
        $this->setAPI();
    }

    /**
     * Registra en SendTicket los formatos «normal» y «gift» de presupuestos, pedidos, albaranes y facturas de cliente,
     * y «receipt» para los recibos de cliente. No hace nada si SendTicket no está disponible en Dinamic.
     *
     * @return void
     */
    private function loadFormatTickets(): void
    {
        $sendTicketClass = '\\FacturaScripts\\Dinamic\\Controller\\SendTicket';
        if (false === class_exists($sendTicketClass)) {
            return;
        }

        $models = ['PresupuestoCliente', 'PedidoCliente', 'AlbaranCliente', 'FacturaCliente'];
        foreach ($models as $model) {
            $sendTicketClass::addFormat(Normal::class, $model, 'normal');
            $sendTicketClass::addFormat(Gift::class, $model, 'gift');
        }

        $sendTicketClass::addFormat(PaymentReceipt::class, 'ReciboCliente', 'receipt');
    }

    /**
     * Añade las funciones Twig mc20printerWs (obsoleta), fsprinterWs y fsprinterChannel.
     *
     * @return void
     */
    private function loadTwigFunctions(): void
    {
        // se mantiene por compatibilidad hacia atrás, pero se recomienda usar fsprinterWs
        Html::addFunction(new TwigFunction('mc20printerWs', function () {
            return FsPrinter::printUrl();
        }));

        Html::addFunction(new TwigFunction('fsprinterWs', function () {
            return FsPrinter::printUrl();
        }));

        // últimos 4 caracteres del canal websocket, para identificar visualmente la conexión
        Html::addFunction(new TwigFunction('fsprinterChannel', function () {
            return FsPrinter::channelSuffix();
        }));
    }

    /**
     * Activa la API en los ajustes por defecto, salvo que la clave de API esté definida en la configuración (FS_API_KEY).
     *
     * @return void
     */
    private function setAPI(): void
    {
        // si hay clave de API en el config, no hacemos nada
        if (defined('FS_API_KEY')) {
            return;
        }

        // activamos la API
        Tools::settingsSet('default', 'enable_api', true);
        Tools::settingsSave();
    }
}
