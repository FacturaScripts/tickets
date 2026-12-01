<?php
/**
 * Copyright (C) 2019-2026 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\Tickets\Controller;

use FacturaScripts\Core\Lib\ExtendedController\ListController;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;

/**
 * Listado de impresoras y de tickets, con filtros de periodo y de estado de impresión.
 *
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
class ListTicketPrinter extends ListController
{
    /**
     * Datos de la página: menú de administración, título e icono.
     *
     * @return array
     */
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['title'] = 'tickets';
        $data['menu'] = 'admin';
        $data['icon'] = 'fa-solid fa-print';
        return $data;
    }

    /**
     * Crea las vistas de impresoras y de tickets.
     *
     * @return void
     */
    protected function createViews()
    {
        $this->createViewsTicketPrinter();
        $this->createViewsTicket();
    }

    /**
     * Añade el listado de tickets (sin botón de nuevo) con filtros de fecha y de impresos.
     *
     * @param string $viewName Nombre de la vista.
     *
     * @return void
     */
    protected function createViewsTicket(string $viewName = 'ListTicket'): void
    {
        $this->addView($viewName, 'Ticket', 'tickets', 'fa-solid fa-receipt')
            ->addOrderBy(['creationdate'], 'creation-date', 2)
            ->addOrderBy(['id'], 'id')
            ->addOrderBy(['title'], 'title')
            ->addSearchFields(['title'])
            ->setSettings('btnNew', false)
            ->addFilterPeriod('creationdate', 'creation-date', 'creationdate', true)
            ->addFilterSelectWhere('printed', [
                ['label' => Tools::trans('all'), 'where' => []],
                ['label' => Tools::trans('no'), 'where' => [Where::eq('printed', false)]],
                ['label' => Tools::trans('yes'), 'where' => [Where::eq('printed', true)]]
            ]);
    }

    /**
     * Añade el listado de impresoras.
     *
     * @param string $viewName Nombre de la vista.
     *
     * @return void
     */
    protected function createViewsTicketPrinter(string $viewName = 'ListTicketPrinter'): void
    {
        $this->addView($viewName, 'TicketPrinter', 'printers', 'fa-solid fa-print')
            ->addOrderBy(['creationdate'], 'creation-date')
            ->addOrderBy(['id'], 'id')
            ->addOrderBy(['name'], 'name', 1)
            ->addSearchFields(['id', 'name']);
    }
}
