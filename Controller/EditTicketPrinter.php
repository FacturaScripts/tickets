<?php
/**
 * Copyright (C) 2019-2026 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\Tickets\Controller;

use FacturaScripts\Core\Lib\ExtendedController\BaseView;
use FacturaScripts\Core\Lib\ExtendedController\EditController;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;

/**
 * Edición de una impresora de tickets, con la pestaña de descarga de la app y el listado de sus tickets.
 *
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
class EditTicketPrinter extends EditController
{
    /**
     * Clave de API de la impresora, que se introduce en la app.
     *
     * @return string
     */
    public function getAppKey(): string
    {
        return $this->getModel()->apikey;
    }

    /**
     * URL del sitio, que se introduce en la app.
     *
     * @return string
     */
    public function getAppUrl(): string
    {
        return Tools::siteUrl();
    }

    /**
     * Nombre del modelo que edita el controlador.
     *
     * @return string
     */
    public function getModelClassName(): string
    {
        return 'TicketPrinter';
    }

    /**
     * Datos de la página: menú de administración, título e icono.
     *
     * @return array
     */
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'admin';
        $data['title'] = 'printer';
        $data['icon'] = 'fa-solid fa-print';
        return $data;
    }

    /**
     * Crea la vista principal sin botones de opciones ni imprimir, y las pestañas de la app y de tickets.
     *
     * @return void
     */
    protected function createViews(): void
    {
        parent::createViews();

        // desactivamos el botón de opciones
        $this->tab($this->getMainViewName())
            ->setSettings('btnOptions', false)
            ->setSettings('btnPrint', false);

        $this->setTabsPosition('bottom');

        $this->createViewsDownloadApp();
        $this->createViewsTicket();
    }

    /**
     * Añade la pestaña con los enlaces de descarga de la app y la comprobación de conexión.
     *
     * @param string $viewName Nombre de la vista.
     *
     * @return void
     */
    protected function createViewsDownloadApp(string $viewName = 'app'): void
    {
        $this->addHtmlView($viewName, 'Tab/DownloadPrinterApp', 'TicketPrinter', 'app', 'fa-solid fa-desktop');
    }

    /**
     * Añade el listado de tickets de la impresora, con filtros de fecha y de estado de impresión.
     *
     * @param string $viewName Nombre de la vista.
     *
     * @return void
     */
    protected function createViewsTicket(string $viewName = 'ListTicket'): void
    {
        $this->addListView($viewName, 'Ticket', 'tickets', 'fa-solid fa-receipt')
            ->addOrderBy(['id'], 'id')
            ->addOrderBy(['title'], 'title')
            ->addOrderBy(['creationdate'], 'date', 2)
            ->addSearchFields(['title'])
            ->disableColumn('printer')
            ->setSettings('btnNew', false)
            ->addFilterPeriod('creationdate', 'creation-date', 'creationdate', true)
            ->addFilterSelectWhere('printed', [
                ['label' => Tools::trans('all'), 'where' => []],
                ['label' => Tools::trans('no'), 'where' => [Where::eq('printed', false)]],
                ['label' => Tools::trans('yes'), 'where' => [Where::eq('printed', true)]]
            ]);
    }

    /**
     * Carga los datos de cada vista: la impresora (asignando el usuario actual si es nueva) y sus tickets.
     *
     * @param string $viewName Nombre de la vista.
     * @param BaseView $view Vista a cargar.
     *
     * @return void
     */
    protected function loadData($viewName, $view)
    {
        $mvn = $this->getMainViewName();
        switch ($viewName) {
            case $mvn:
                parent::loadData($viewName, $view);
                if (false === $view->model->exists()) {
                    $view->model->nick = $this->user->nick;
                }
                break;

            case 'ListTicket':
                $id = $this->views[$mvn]->model->id();
                $where = [Where::eq('idprinter', $id)];
                $view->loadData('', $where);
                break;
        }
    }
}
