<?php
/**
 * Copyright (C) 2019-2026 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\Tickets\Controller;

use FacturaScripts\Core\Lib\ExtendedController\ListController;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;

/**
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
class ListTicketPrinter extends ListController
{
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['title'] = 'tickets';
        $data['menu'] = 'admin';
        $data['icon'] = 'fa-solid fa-print';
        return $data;
    }

    protected function createViews()
    {
        $this->createViewsTicketPrinter();
        $this->createViewsTicket();
    }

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

    protected function createViewsTicketPrinter(string $viewName = 'ListTicketPrinter'): void
    {
        $this->addView($viewName, 'TicketPrinter', 'printers', 'fa-solid fa-print')
            ->addOrderBy(['creationdate'], 'creation-date')
            ->addOrderBy(['id'], 'id')
            ->addOrderBy(['name'], 'name', 1)
            ->addSearchFields(['id', 'name']);
    }
}
