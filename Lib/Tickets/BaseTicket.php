<?php

/**
 * Copyright (C) 2023-2026 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\Tickets\Lib\Tickets;

use FacturaScripts\Core\DataSrc\Divisas;
use FacturaScripts\Core\DataSrc\Paises;
use FacturaScripts\Core\Plugins;
use FacturaScripts\Core\Template\ModelClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Translator;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Lib\Calculator;
use FacturaScripts\Dinamic\Model\Agente;
use FacturaScripts\Dinamic\Model\FormaPago;
use FacturaScripts\Dinamic\Model\Impuesto;
use FacturaScripts\Dinamic\Model\PrePagoCli;
use FacturaScripts\Dinamic\Model\TicketPrinter;
use FacturaScripts\Dinamic\Model\User;
use Mike42\Escpos\PrintConnectors\DummyPrintConnector;
use Mike42\Escpos\Printer;
use FacturaScripts\Dinamic\Model\Contacto;

/**
 * Base de los formatos de ticket: construye con mike42/escpos-php, sobre una impresora virtual, los comandos
 * ESC/POS de la cabecera, el cuerpo y el pie, y los devuelve en base64.
 *
 * Ofrece los puntos de extensión setHeaderBefore/After, setBodyBefore/After y setFooterBefore/After
 * (mediante ExtensionsTrait en las clases hijas).
 *
 * @author Carlos García Gómez      <carlos@facturascripts.com>
 * @author Daniel Fernández Giménez <contacto@danielfg.es>
 */
abstract class BaseTicket
{
    /** @var DummyPrintConnector Conector virtual que acumula los comandos generados. */
    protected static $connector;

    /** @var Printer Impresora ESC/POS sobre el conector virtual. */
    protected static $escpos;

    /** @var Translator Traductor para los textos del ticket. */
    protected static $i18n;

    /** @var array|null Líneas a imprimir en lugar de las del documento (null usa las del documento). */
    protected static $lines;

    /** @var bool Si es true, se añade el comando de abrir cajón al cuerpo del ticket. */
    private static $openDrawer = false;

    /**
     * Genera el ticket del documento y lo guarda para que la app lo imprima.
     *
     * @param ModelClass $model Documento a imprimir.
     * @param TicketPrinter $printer Impresora de destino.
     * @param User $user Usuario que imprime.
     * @param Agente|null $agent Agente que se asocia al ticket, si lo hay.
     *
     * @return bool true si se ha guardado el ticket.
     */
    abstract public static function print(ModelClass $model, TicketPrinter $printer, User $user, ?Agente $agent = null): bool;

    /**
     * Establece las líneas a imprimir en lugar de las del documento (por ejemplo, para pre-tickets). Con null se vuelven a usar las del documento.
     *
     * @param array|null $lines Líneas del documento.
     *
     * @return void
     */
    public static function setLines(?array $lines = null): void
    {
        static::$lines = $lines;
    }

    /**
     * Esta función tiene que ser llamada antes que print() o getBody() para que tenga efecto.
     * 
     * Esto es debido a que modifica la variable $openDrawer que si está activada injecta el código de abrir
     * cajón en el body.
     */
    public static function setOpenDrawer(bool $openDrawer = true): void
    {
        static::$openDrawer = $openDrawer;
    }

    /**
     * Cierra el ticket: avanza papel, abre el cajón si procede, corta y devuelve los comandos en base64.
     *
     * @return string
     */
    protected static function getBody(): string
    {
        // dejamos espacio
        static::$escpos->feed(4);

        // abrimos el cajón
        if (static::$openDrawer) {
            static::$escpos->pulse();
        }

        // cortamos el papel
        static::$escpos->cut();

        // devolvemos los comandos de impresión
        $body = static::$escpos->getPrintConnector()->getData();

        // cerramos la impresora
        static::$escpos->close();

        // devolvemos los comandos de impresión en base64
        return base64_encode($body);
    }

    /**
     * Devuelve las líneas a imprimir: las establecidas con setLines() o las del documento.
     *
     * @param ModelClass $model Documento.
     *
     * @return array
     */
    protected static function getLines(ModelClass $model): array
    {
        return self::$lines ?? $model->getLines();
    }

    /**
     * Devuelve el texto con las formas de pago: los recibos si es factura o los anticipos (plugin PrePagos) si no.
     *
     * @param ModelClass $model Documento.
     * @param TicketPrinter $printer Impresora (ancho de línea).
     *
     * @return string Texto del bloque o cadena vacía si no hay formas de pago.
     */
    protected static function getPaymentMethods(ModelClass $model, TicketPrinter $printer): string
    {
        $paymentMethods = [];

        // si es una factura, obtenemos sus recibos
        if ($model->modelClassName() === 'FacturaCliente') {
            $receipts = $model->getReceipts();
            foreach ($receipts as $receipt) {
                if (isset($paymentMethods[$receipt->codpago])) {
                    $paymentMethods[$receipt->codpago] += $receipt->importe;
                    continue;
                }

                $paymentMethods[$receipt->codpago] = $receipt->importe;
            }
        } elseif (Plugins::isEnabled('PrePagos')) {
            // si no es una factura buscamos si tiene anticipos
            $where = [
                Where::eq('modelid', $model->id()),
                Where::eq('modelname', $model->modelClassName()),
            ];
            foreach (PrePagoCli::all($where) as $prepago) {
                if (isset($paymentMethods[$prepago->codpago])) {
                    $paymentMethods[$prepago->codpago] += $prepago->amount;
                    continue;
                }

                $paymentMethods[$prepago->codpago] = $prepago->amount;
            }
        }

        // si no hay formas de pago, salimos
        if (empty($paymentMethods)) {
            return '';
        }

        $txt = '';
        $cont = 0;
        $widthTotal = $printer->linelen - 22;

        // pintamos las formas de pago
        foreach ($paymentMethods as $codpago => $total) {
            $payment = new FormaPago();
            if (false === $payment->load($codpago)) {
                continue;
            }

            if (false === empty($txt)) {
                $txt .= "\n";
            }

            $cont++;
            $width = $cont === 1
                ? $printer->linelen - $widthTotal
                : $printer->linelen - $widthTotal - 1;

            $txt .= sprintf("%-" . $width . "s", $payment->descripcion) . " "
                . sprintf("%" . $widthTotal . "s", Tools::number($total));
        }

        // si no hay texto de las formas de pago, salimos
        if (empty($txt)) {
            return '';
        }

        return sprintf("%" . $printer->linelen . "s", static::$i18n->trans('payment-methods')) . "\n"
            . $printer->getDashLine() . "\n"
            . $txt
            . "\n\n";
    }

    /**
     * Devuelve el texto con los recibos de la factura: vencimiento, fecha de pago e importe, con totales pagado y pendiente.
     *
     * @param ModelClass $model Factura.
     * @param TicketPrinter $printer Impresora (ancho de línea).
     *
     * @return string Texto del bloque o cadena vacía si no hay recibos.
     */
    protected static function getReceipts(ModelClass $model, TicketPrinter $printer): string
    {
        $paid = 0;
        $total = 0;
        $receipts = '';
        $widthTotal = $printer->linelen - 22;

        foreach ($model->getReceipts() as $receipt) {
            if (false === empty($receipts)) {
                $receipts .= "\n";
            }

            $total += $receipt->importe;

            if (empty($receipt->fechapago)) {
                $datePaid = '';
            } else {
                $paid += $receipt->importe;
                $datePaid = Tools::date($receipt->fechapago);
            }

            $receipts .= sprintf("%10s", Tools::date($receipt->vencimiento)) . " "
                . sprintf("%10s", $datePaid) . " "
                . sprintf("%" . $widthTotal . "s", Tools::number($receipt->importe));
        }

        if (empty($receipts)) {
            return '';
        }

        return sprintf("%" . $printer->linelen . "s", static::$i18n->trans('receipts')) . "\n"
            . sprintf("%10s", static::$i18n->trans('expiration-abb')) . " "
            . sprintf("%10s", static::$i18n->trans('paid')) . " "
            . sprintf("%" . ($widthTotal - 1) . "s", static::$i18n->trans('total')) . "\n"
            . $printer->getDashLine() . "\n"
            . $receipts . "\n"
            . $printer->getDashLine() . "\n"
            . sprintf("%" . ($printer->linelen - $widthTotal - 1) . "s", static::$i18n->trans('total')) . " "
            . sprintf("%" . $widthTotal . "s", Tools::number($total)) . "\n"
            . sprintf("%" . ($printer->linelen - $widthTotal - 1) . "s", static::$i18n->trans('paid')) . " "
            . sprintf("%" . $widthTotal . "s", Tools::number($paid)) . "\n"
            . sprintf("%" . ($printer->linelen - $widthTotal - 1) . "s", static::$i18n->trans('pending')) . " "
            . sprintf("%" . $widthTotal . "s", Tools::number($total - $paid)) . "\n\n";
    }

    /**
     * Agrupa las líneas por IVA y recargo y calcula base, importe de IVA y de recargo aplicando el descuento global.
     *
     * @param ModelClass $model Documento.
     * @param array $lines Líneas del documento.
     *
     * @return array
     */
    protected static function getSubtotals(ModelClass $model, array $lines): array
    {
        $subtotals = [];
        $eud = $model->getEUDiscount();

        foreach ($lines as $line) {
            $key = $line->iva . '_' . $line->recargo;
            if (!isset($subtotals[$key])) {
                $subtotals[$key] = [
                    'tax' => $line->codimpuesto,
                    'taxp' => $line->iva . '%',
                    'taxbase' => 0,
                    'taxamount' => 0,
                    'taxsurcharge' => 0,
                    'taxsurchargep' => $line->recargo . '%',
                ];

                $impuesto = new Impuesto();
                if ($line->codimpuesto && $impuesto->load($line->codimpuesto)) {
                    $subtotals[$key]['tax'] = $impuesto->descripcion;
                }
            }


            $subtotals[$key]['taxbase'] += $line->pvptotal * $eud;
            $subtotals[$key]['taxamount'] += $line->pvptotal * $eud * $line->iva / 100;
            $subtotals[$key]['taxsurcharge'] += $line->pvptotal * $eud * $line->recargo / 100;
        }

        return $subtotals;
    }

    /**
     * Devuelve los números de serie de la línea (plugin Trazabilidad) ajustados al ancho indicado.
     *
     * @param ModelClass $line Línea del documento.
     * @param int $width Ancho disponible para el texto.
     *
     * @return string Texto o cadena vacía si no hay trazabilidad.
     */
    protected static function getTrazabilidad(ModelClass $line, int $width): string
    {
        if (empty($line->referencia) || false === Plugins::isEnabled('Trazabilidad')) {
            return '';
        }

        // obtenemos los movimientos de trazabilidad de la línea
        $MovimientosTraza = $line->getMovimientosLinea();
        if (empty($MovimientosTraza)) {
            return '';
        }

        $numSeries = [];
        foreach ($MovimientosTraza as $movimientoTraza) {
            $numSeries[] = $movimientoTraza->numserie;
        }

        $result = '';
        $txtLine = '';
        foreach ($numSeries as $numserie) {
            // añadimos el numserie carácter por carácter
            // cuando llegamos al ancho máximo, añadimos un salto de línea
            // y continuamos con el mismo numserie hasta terminar con el
            // después continuamos con el siguiente numserie
            // separamos cada numserie con una coma
            $numserieLength = strlen($numserie);
            for ($i = 0; $i < $numserieLength; $i++) {
                if (strlen($txtLine) + 1 > $width) {
                    $result .= sprintf("%5s", '') . " "
                        . sprintf("%-" . $width . "s", $txtLine) . " "
                        . sprintf("%10s", '') . "\n";
                    $txtLine = '';
                }

                $txtLine .= $numserie[$i];
            }

            if (strlen($txtLine) + 2 > $width) {
                $result .= sprintf("%5s", '') . " "
                    . sprintf("%-" . $width . "s", $txtLine) . " "
                    . sprintf("%10s", '') . "\n";
                $txtLine = ', ';
                continue;
            }

            $txtLine .= ', ';
        }

        // comprobamos si los 2 últimos caracteres son una coma y un espacio
        // si es así, los eliminamos
        if (substr($txtLine, -2) === ', ') {
            $txtLine = substr($txtLine, 0, -2);
        }

        if (empty($txtLine)) {
            return '';
        }

        return $result . sprintf("%5s", '') . " "
            . sprintf("%-" . $width . "s", $txtLine) . " "
            . sprintf("%10s", '') . "\n";
    }

    /**
     * Inicializa el traductor y la impresora virtual. Debe llamarse al principio de cada print().
     *
     * @return void
     */
    protected static function init(): void
    {
        static::$i18n = new Translator();

        // inicializamos la impresora virtual, para posteriormente obtener los comandos
        static::$connector = new DummyPrintConnector();
        static::$escpos = new Printer(static::$connector);
        static::$escpos->initialize();
    }

    /**
     * Imprime la tabla de líneas según las columnas activadas en la impresora (cantidad, referencia o descripción, neto o total, precios, descuento y trazabilidad).
     *
     * @param TicketPrinter $printer Impresora con las preferencias.
     * @param array $lines Líneas a imprimir.
     *
     * @return void
     */
    protected static function printLines(TicketPrinter $printer, array $lines): void
    {
        $th = '';
        $width = $printer->linelen;

        if ($printer->print_lines_quantity) {
            $th .= sprintf("%5s", static::$i18n->trans('quantity-abb')) . ' ';
            $width -= 6;
        }

        if ($printer->print_lines_net || $printer->print_lines_total) {
            $width -= 11;
        }

        if ($printer->print_lines_reference) {
            $th .= sprintf("%-" . $width . "s", static::$i18n->trans('reference-abb'));
        } elseif ($printer->print_lines_description) {
            $th .= sprintf("%-" . $width . "s", static::$i18n->trans('description-abb'));
        }

        if ($printer->print_lines_net) {
            $th .= sprintf("%11s", static::$i18n->trans('net-abb'));
        } elseif ($printer->print_lines_total) {
            $th .= sprintf("%11s", static::$i18n->trans('total-abb'));
        }
        if (empty($th)) {
            return;
        }

        static::$escpos->text(static::sanitize($th) . "\n");
        static::$escpos->text($printer->getDashLine() . "\n");

        foreach ($lines as $line) {
            $td = '';
            if ($printer->print_lines_quantity) {
                $td .= sprintf("%5s", $line->cantidad) . ' ';
            }

            if ($printer->print_lines_reference) {
                $td .= sprintf("%-" . $width . "s", $line->referencia);
            } elseif ($printer->print_lines_description) {
                $td .= sprintf("%-" . $width . "s", substr($line->descripcion, 0, $width));
            }

            if ($printer->print_lines_net) {
                $td .= sprintf("%11s", Tools::number($line->pvptotal));
            } elseif ($printer->print_lines_total) {
                $total = $line->pvptotal * (100 + $line->iva + $line->recargo) / 100;
                $td .= sprintf("%11s", Tools::number($total));
            }

            $jump = false;
            if ($printer->print_lines_reference && $printer->print_lines_description) {
                $td .= "\n" . sprintf("%-" . $printer->linelen . "s", substr($line->descripcion, 0, $printer->linelen));
                $jump = true;
            }

            if ($printer->print_lines_price) {
                $td .= "\n" . sprintf("%11s", Tools::lang()->trans('price-abb') . ': ' . Tools::number($line->pvpunitario));
                $jump = true;
            }

            if ($printer->print_lines_price_tax) {
                $priceVat = $line->pvpunitario * (100 + $line->iva + $line->recargo) / 100;
                $td .= "\n" . sprintf("%11s", Tools::lang()->trans('price-abb') . ': ' . Tools::number($priceVat));
                $jump = true;
            }

            if ($printer->print_lines_discount && $line->dtopor > 0) {
                $td .= $printer->print_lines_price ? ' ' : "\n";
                $td .= sprintf("%11s", Tools::lang()->trans('discount-abb') . ': ' . $line->dtopor . '%');
                $jump = true;
            }

            if ($printer->print_lines_net && $printer->print_lines_total) {
                $td .= $printer->print_lines_price ? ' ' : "\n";
                $td .= sprintf("%11s", Tools::lang()->trans('net-abb') . ': ' . Tools::number($line->pvptotal));
                $jump = true;
            }

            if ($jump) {
                $td .= "\n";
            }

            static::$escpos->text(static::sanitize($td) . "\n");
            static::$escpos->text(static::sanitize(static::getTrazabilidad($line, $width)));
        }

        static::$escpos->text($printer->getDashLine() . "\n");
    }

    /**
     * Prepara un texto para la impresora: lo convierte a UTF-8 válido y sustituye acentos y símbolos por caracteres ASCII.
     *
     * @param string|null $txt Texto original.
     *
     * @return string
     */
    protected static function sanitize(?string $txt): string
    {
        if ($txt === null || $txt === '') {
            return '';
        }

        // Primero, aseguramos que la cadena es UTF-8 válida
        // Si no lo es, la convertimos desde ISO-8859-1 (Latin1) a UTF-8
        if (!mb_check_encoding($txt, 'UTF-8')) {
            $txt = mb_convert_encoding($txt, 'UTF-8', 'ISO-8859-1');
        }

        // Si aún no es válida, eliminamos caracteres inválidos
        if (!mb_check_encoding($txt, 'UTF-8')) {
            $txt = mb_convert_encoding($txt, 'UTF-8', 'UTF-8');
        }

        $changes = [
            '/à/' => 'a',
            '/á/' => 'a',
            '/â/' => 'a',
            '/ã/' => 'a',
            '/ä/' => 'a',
            '/å/' => 'a',
            '/æ/' => 'ae',
            '/ç/' => 'c',
            '/è/' => 'e',
            '/é/' => 'e',
            '/ê/' => 'e',
            '/ë/' => 'e',
            '/ì/' => 'i',
            '/í/' => 'i',
            '/î/' => 'i',
            '/ï/' => 'i',
            '/ð/' => 'd',
            '/ñ/' => 'n',
            '/ò/' => 'o',
            '/ó/' => 'o',
            '/ô/' => 'o',
            '/õ/' => 'o',
            '/ö/' => 'o',
            '/ő/' => 'o',
            '/ø/' => 'o',
            '/ù/' => 'u',
            '/ú/' => 'u',
            '/û/' => 'u',
            '/ü/' => 'u',
            '/ű/' => 'u',
            '/ý/' => 'y',
            '/þ/' => 'th',
            '/ÿ/' => 'y',
            '/&quot;/' => '-',
            '/´/' => '/\'/',
            '/€/' => 'EUR',
            '/º/' => '.',
            '/À/' => 'A',
            '/Á/' => 'A',
            '/Â/' => 'A',
            '/Ä/' => 'A',
            '/Ç/' => 'C',
            '/È/' => 'E',
            '/É/' => 'E',
            '/Ê/' => 'E',
            '/Ë/' => 'E',
            '/Ì/' => 'I',
            '/Í/' => 'I',
            '/Î/' => 'I',
            '/Ï/' => 'I',
            '/Ñ/' => 'N',
            '/Ò/' => 'O',
            '/Ó/' => 'O',
            '/Ô/' => 'O',
            '/Ö/' => 'O',
            '/Ù/' => 'U',
            '/Ú/' => 'U',
            '/Û/' => 'U',
            '/Ü/' => 'U',
            '/Ý/' => 'Y',
            '/Ÿ/' => 'Y'
        ];

        $result = preg_replace(array_keys($changes), $changes, $txt);
        return $result !== null ? $result : $txt;
    }

    /**
     * Imprime el cuerpo de documentos de venta: líneas, descuentos globales, bases e impuestos, IRPF, total, formas de pago y recibos.
     * Para otros modelos solo ejecuta los hooks.
     *
     * @param ModelClass $model Documento.
     * @param TicketPrinter $printer Impresora.
     *
     * @return void
     */
    protected static function setBody(ModelClass $model, TicketPrinter $printer): void
    {
        $extensionVar = new static();
        $extensionVar->pipe('setBodyBefore', $model, $printer);

        if (false === in_array($model->modelClassName(), ['PresupuestoCliente', 'PedidoCliente', 'AlbaranCliente', 'FacturaCliente'])) {
            return;
        }

        // establecemos el tamaño de la fuente
        static::$escpos->setTextSize($printer->font_size, $printer->font_size);

        // añadimos las líneas
        $lines = self::getLines($model);
        static::printLines($printer, $lines);

        // obtenemos los subtotales
        $subtotals = Calculator::getSubTotals($model, $lines);

        // calculamos el descuento 1
        $totalDto1 = $model->dtopor1 > 0 ? $model->netosindto * $model->dtopor1 / 100 : 0;

        // calculamos el descuento 2
        $totalDto2 = $model->dtopor2 > 0 ? ($model->netosindto - $totalDto1) * $model->dtopor2 / 100 : 0;

        // mostramos el subtotal sin descuentos si hay algún descuento global
        if ($totalDto1 > 0 || $totalDto2 > 0) {
            $netoSinDto = sprintf("%" . ($printer->linelen - 10) . "s", static::$i18n->trans('subtotal')) . " "
                . sprintf("%9s", Tools::number($model->netosindto));
            static::$escpos->text(static::sanitize($netoSinDto) . "\n");
        }

        if ($totalDto1 > 0) {
            $textDto1 = sprintf("%" . ($printer->linelen - 10) . "s", static::$i18n->trans('discount') . ' ' . $model->dtopor1 . '%') . " "
                . sprintf("%9s", Tools::number($totalDto1));
            static::$escpos->text(static::sanitize($textDto1) . "\n");
        }

        if ($totalDto2 > 0) {
            $textDto2 = sprintf("%" . ($printer->linelen - 10) . "s", static::$i18n->trans('discount') . ' ' . $model->dtopor2 . '%') . " "
                . sprintf("%9s", Tools::number($totalDto2));
            static::$escpos->text(static::sanitize($textDto2) . "\n");
        }

        // mostramos el neto con descuentos si hay algún descuento global
        if (count($subtotals['iva']) > 1 && ($totalDto1 > 0 || $totalDto2 > 0)) {
            $netoConDto = sprintf("%" . ($printer->linelen - 10) . "s", static::$i18n->trans('net')) . " "
                . sprintf("%9s", Tools::number($model->neto));
            static::$escpos->text(static::sanitize($netoConDto) . "\n");

            $tax = sprintf("%" . ($printer->linelen - 10) . "s", static::$i18n->trans('taxes')) . " "
                . sprintf("%9s", Tools::number($subtotals['totaliva']));
            static::$escpos->text(static::sanitize($tax) . "\n");

            static::$escpos->text($printer->getDashLine() . "\n");
        }

        foreach ($subtotals['iva'] as $item) {
            $text = sprintf("%" . ($printer->linelen - 11) . "s", static::$i18n->trans('tax-base') . ' ' . $item['iva']) . "%"
                . sprintf("%10s", Tools::number($item['neto'])) . "\n"
                . sprintf("%" . ($printer->linelen - 11) . "s", static::$i18n->trans('tax') . ' ' . $item['iva']) . "%"
                . sprintf("%10s", Tools::number($item['totaliva']));
            static::$escpos->text(static::sanitize($text) . "\n");

            if ($item['recargo'] > 0) {
                $text = sprintf("%" . ($printer->linelen - 11) . "s", static::$i18n->trans('surcharge') . ' ' . $item['recargo']) . "%"
                    . sprintf("%10s", Tools::number($item['totalrecargo']));
                static::$escpos->text(static::sanitize($text) . "\n");
            }
        }

        // mostramos las retenciones de IRPF desglosadas por porcentaje, igual que el PDF
        $eud = $model->getEUDiscount();
        $irpfSubtotals = [];
        foreach ($lines as $line) {
            if (empty($line->irpf)) {
                continue;
            }

            $key = (string)$line->irpf;
            if (!isset($irpfSubtotals[$key])) {
                $irpfSubtotals[$key] = 0;
            }

            $irpfSubtotals[$key] += $line->pvptotal * $eud * $line->irpf / 100;
        }

        foreach ($irpfSubtotals as $irpf => $totalirpf) {
            $text = sprintf("%" . ($printer->linelen - 11) . "s", static::$i18n->trans('irpf') . ' ' . $irpf) . "%"
                . sprintf("%10s", '-' . Tools::number($totalirpf));
            static::$escpos->text(static::sanitize($text) . "\n");
        }

        static::$escpos->text($printer->getDashLine() . "\n");

        // añadimos los totales
        $text = sprintf("%" . ($printer->linelen - 11) . "s", static::$i18n->trans('total')) . " "
            . sprintf("%10s", Tools::number($model->total));

        if ($model->hasColumn('tpv_efectivo') && $model->tpv_efectivo > 0) {
            $text .= sprintf("%" . ($printer->linelen - 11) . "s", static::$i18n->trans('cash')) . " "
                . sprintf("%10s", Tools::number($model->tpv_efectivo)) . "\n";
        }
        if ($model->hasColumn('tpv_cambio') && $model->tpv_cambio > 0) {
            $text .= sprintf("%" . ($printer->linelen - 11) . "s", static::$i18n->trans('money-change')) . " "
                . sprintf("%10s", Tools::number($model->tpv_cambio)) . "\n";
        }

        static::$escpos->text(static::sanitize($text) . "\n\n");

        // añadimos las formas de pago
        if ($printer->print_payment_methods) {
            static::$escpos->text(static::sanitize(static::getPaymentMethods($model, $printer)));
        }

        // añadimos los recibos
        if ($printer->print_invoice_receipts && $model->modelClassName() === 'FacturaCliente') {
            static::$escpos->text(static::sanitize(static::getReceipts($model, $printer)));
        }

        $extensionVar->pipe('setBodyAfter', $model, $printer);
    }

    /**
     * Imprime el pie del ticket configurado en la impresora.
     *
     * @param ModelClass $model Documento.
     * @param TicketPrinter $printer Impresora.
     *
     * @return void
     */
    protected static function setFooter(ModelClass $model, TicketPrinter $printer): void
    {
        $extensionVar = new static();
        $extensionVar->pipe('setFooterBefore', $model, $printer);

        static::$escpos->setTextSize($printer->footer_font_size, $printer->footer_font_size);

        // añadimos el pie de página
        if ($printer->footer) {
            static::$escpos->setJustification(Printer::JUSTIFY_CENTER);
            static::$escpos->text("\n" . static::sanitize($printer->footer) . "\n");
            static::$escpos->setJustification(Printer::JUSTIFY_LEFT);
        }

        $extensionVar->pipe('setFooterAfter', $model, $printer);
    }

    /**
     * Imprime la cabecera: logo, datos de la empresa, título, fecha, divisa, datos del cliente, dirección de envío y texto de cabecera.
     *
     * @param ModelClass $model Documento.
     * @param TicketPrinter $printer Impresora.
     * @param string $title Título del ticket.
     *
     * @return void
     */
    protected static function setHeader(ModelClass $model, TicketPrinter $printer, string $title): void
    {
        $extensionVar = new static();
        $extensionVar->pipe('setHeaderBefore', $model, $printer);

        if ($printer->print_stored_logo) {
            static::$escpos->setJustification(Printer::JUSTIFY_CENTER);
            // imprimimos el logotipo almacenado en la impresora
            static::$connector->write("\x1Cp\x01\x00\x00");
            static::$escpos->feed();
        }

        // obtenemos los datos de la empresa
        $company = $model->getCompany();

        // establecemos el tamaño de la fuente
        static::$escpos->setTextSize($printer->title_font_size, $printer->title_font_size);

        // imprimimos el nombre corto de la empresa
        if ($printer->print_comp_shortname) {
            static::$escpos->text(static::sanitize($company->nombrecorto) . "\n");
            static::$escpos->setTextSize($printer->head_font_size, $printer->head_font_size);

            // imprimimos el nombre de la empresa
            static::$escpos->text(static::sanitize($company->nombre) . "\n");
        } else {
            // imprimimos el nombre de la empresa
            static::$escpos->text(static::sanitize($company->nombre) . "\n");
            static::$escpos->setTextSize($printer->head_font_size, $printer->head_font_size);
        }

        static::$escpos->setJustification();

        // imprimimos la dirección de la empresa
        static::$escpos->text(static::sanitize($company->direccion) . "\n");
        static::$escpos->text(static::sanitize("CP: " . $company->codpostal . ', ' . $company->ciudad) . "\n");
        static::$escpos->text(static::sanitize($company->tipoidfiscal . ': ' . $company->cifnif) . "\n\n");

        if ($printer->print_comp_tlf) {
            if (false === empty($company->telefono1) && false === empty($company->telefono2)) {
                static::$escpos->text(static::sanitize($company->telefono1 . ' / ' . $company->telefono2) . "\n");
            } elseif (false === empty($company->telefono1)) {
                static::$escpos->text(static::sanitize($company->telefono1) . "\n");
            } elseif (false === empty($company->telefono2)) {
                static::$escpos->text(static::sanitize($company->telefono2) . "\n");
            }
        }

        // imprimimos el título del documento
        static::$escpos->text(static::sanitize($title) . "\n");

        static::setHeaderTPV($model, $printer);

        // si es un documento de venta
        // imprimimos los datos del cliente
        if (in_array($model->modelClassName(), ['PresupuestoCliente', 'PedidoCliente', 'AlbaranCliente', 'FacturaCliente'])) {
            static::$escpos->text(static::sanitize(static::$i18n->trans('date') . ': ' . $model->fecha . ' ' . $model->hora) . "\n");
            static::$escpos->text(static::sanitize(static::$i18n->trans('currency') . ': ' . Divisas::get($model->coddivisa)->descripcion) . "\n");

            // si se permite imprimir los datos fiscales
            if ($printer->print_client_fiscal_data) {
                // Imprimir todos los datos fiscales
                static::$escpos->text(static::sanitize("\n" . static::$i18n->trans('billing-address') . "\n"));
                static::$escpos->text(static::sanitize($model->nombrecliente) . "\n");
                if (!empty($model->cifnif)) {
                    static::$escpos->text(static::sanitize($model->cifnif) . "\n");
                }

                $billingAddress = Tools::fixHtml($model->direccion);
                if (!empty($billingAddress)) {
                    $billingAddress .= empty($model->apartado) ? '' : ', ' . $model->apartado;
                    $billingAddress .= empty($model->codpostal) ? '' : ', ' . $model->codpostal;
                    $billingAddress .= empty($model->ciudad) ? '' : ', ' . Tools::fixHtml($model->ciudad);
                    $billingAddress .= empty($model->provincia) ? '' : ' (' . Tools::fixHtml($model->provincia) . ')';
                    $billingAddress .= empty($model->codpais) ? '' : ', ' . Paises::get($model->codpais)->nombre;
                    static::$escpos->text(static::sanitize($billingAddress) . "\n");
                }
            } else {
                // si es simplificada solo imprimir el nombre o no permitir imprimir los datos fiscales, solo imprimir el nombre del cliente
                static::$escpos->text(static::sanitize(static::$i18n->trans('customer') . ': ' . $model->nombrecliente) . "\n");
            }

            // si se debe imprimir la dirección de envio
            $shippingContact = new Contacto();
            if ($printer->print_shipping_address && $shippingContact->load($model->idcontactoenv)) {
                static::$escpos->text(static::sanitize("\n" . static::$i18n->trans('shipping-address') . "\n"));

                $shippingAddress = Tools::fixHtml($shippingContact->direccion);
                if (!empty($shippingAddress)) {
                    $shippingAddress .= empty($shippingContact->apartado) ? '' : ', ' . $shippingContact->apartado;
                    $shippingAddress .= empty($shippingContact->codpostal) ? '' : ', ' . $shippingContact->codpostal;
                    $shippingAddress .= empty($shippingContact->ciudad) ? '' : ', ' . Tools::fixHtml($shippingContact->ciudad);
                    $shippingAddress .= empty($shippingContact->provincia) ? '' : ' (' . Tools::fixHtml($shippingContact->provincia) . ')';
                    $shippingAddress .= empty($shippingContact->codpais) ? '' : ', ' . Paises::get($shippingContact->codpais)->nombre;
                    static::$escpos->text(static::sanitize($shippingAddress) . "\n");
                }
            }

            static::$escpos->text("\n");
        }

        // añadimos la cabecera
        if ($printer->head) {
            static::$escpos->setJustification(Printer::JUSTIFY_CENTER);
            static::$escpos->text(static::sanitize($printer->head) . "\n\n");
            static::$escpos->setJustification();
        }

        $extensionVar->pipe('setHeaderAfter', $model, $printer);
    }

    /**
     * Imprime el nombre del terminal si TPVneo está activo, la impresora lo pide y el documento viene de un terminal.
     *
     * @param ModelClass $model Documento.
     * @param TicketPrinter $printer Impresora.
     *
     * @return void
     */
    protected static function setHeaderTPV(ModelClass $model, TicketPrinter $printer): void
    {
        if (
            false === Plugins::isEnabled('TPVneo') ||
            false === isset($printer->print_name_terminal) ||
            false === $printer->print_name_terminal ||
            false === isset($model->idtpv) ||
            empty($model->idtpv)
        ) {
            return;
        }

        static::$escpos->text(
            static::sanitize(static::$i18n->trans('pos-terminal') . ': ' . $model->getTerminal()->name) . "\n"
        );
    }
}
