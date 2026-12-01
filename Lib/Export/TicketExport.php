<?php
/**
 * Copyright (C) 2019-2025 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\Tickets\Lib\Export;

use FacturaScripts\Core\Lib\Export\ExportBase;
use FacturaScripts\Core\Response;

/**
 * Exportador «Ticket» del menú de impresión: no genera ningún documento, solo redirige a SendTicket
 * con el modelo y el código del documento a imprimir.
 *
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
class TicketExport extends ExportBase
{
    /**
     * Parámetros (modelClassName y modelCode) que se pasan a SendTicket.
     *
     * @var array
     */
    protected $sendParams = [];

    /**
     * Guarda el modelo y el código del documento de negocio a imprimir.
     *
     * @param mixed $model Documento de negocio.
     *
     * @return bool Siempre false.
     */
    public function addBusinessDocPage($model): bool
    {
        $this->sendParams['modelClassName'] = $model->modelClassName();
        $this->sendParams['modelCode'] = $model->id();
        return false;
    }

    /**
     * No hace nada: un listado no se imprime como ticket.
     *
     * @param mixed $model
     * @param mixed $where
     * @param mixed $order
     * @param mixed $offset
     * @param mixed $columns
     * @param string $title
     *
     * @return bool Siempre true.
     */
    public function addListModelPage($model, $where, $order, $offset, $columns, $title = ''): bool
    {
        return true;
    }

    /**
     * Guarda el modelo y el código del registro a imprimir.
     *
     * @param mixed $model Modelo a imprimir.
     * @param mixed $columns Sin uso.
     * @param string $title Sin uso.
     *
     * @return bool Siempre true.
     */
    public function addModelPage($model, $columns, $title = ''): bool
    {
        $this->sendParams['modelClassName'] = $model->modelClassName();
        $this->sendParams['modelCode'] = $model->id();
        return true;
    }

    /**
     * No hace nada: una tabla no se imprime como ticket.
     *
     * @param mixed $headers
     * @param mixed $rows
     * @param array $options
     * @param string $title
     *
     * @return bool Siempre true.
     */
    public function addTablePage($headers, $rows, $options = [], $title = ''): bool
    {
        return true;
    }

    /**
     * No hay documento que devolver.
     *
     * @return string Cadena vacía.
     */
    public function getDoc()
    {
        return '';
    }

    /**
     * No crea ningún documento.
     *
     * @param string $title
     * @param int $idformat
     * @param string $langcode
     *
     * @return void
     */
    public function newDoc(string $title, int $idformat, string $langcode)
    {
    }

    /**
     * La orientación no aplica a los tickets.
     *
     * @param string $orientation
     *
     * @return void
     */
    public function setOrientation(string $orientation)
    {
    }

    /**
     * Redirige (cabecera Refresh) a SendTicket con los parámetros del documento.
     *
     * @param Response $response Respuesta HTTP.
     *
     * @return void
     */
    public function show(Response &$response)
    {
        $response->headers->set('Refresh', '0; SendTicket?' . http_build_query($this->sendParams));
    }
}
