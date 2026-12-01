<?php
/**
 * Copyright (C) 2019-2026 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\Tickets\Controller;

use FacturaScripts\Core\Lib\ExtendedController\EditController;

/**
 * Edición (solo lectura) de un ticket: sin botones de nuevo, opciones ni imprimir.
 *
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
class EditTicket extends EditController
{
    /**
     * Nombre del modelo que edita el controlador.
     *
     * @return string
     */
    public function getModelClassName(): string
    {
        return 'Ticket';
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
        $data['title'] = 'Ticket';
        $data['icon'] = 'fa-solid fa-search';
        return $data;
    }

    /**
     * Crea la vista principal y desactiva los botones de nuevo, opciones e imprimir.
     *
     * @return void
     */
    protected function createViews()
    {
        parent::createViews();

        // desactivamos los botones de nuevo, opciones e imprimir
        $this->tab($this->getMainViewName())
            ->setSettings('btnNew', false)
            ->setSettings('btnOptions', false)
            ->setSettings('btnPrint', false);
    }
}
