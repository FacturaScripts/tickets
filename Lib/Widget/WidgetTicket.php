<?php
/**
 * Copyright (C) 2019-2025 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\Tickets\Lib\Widget;

use FacturaScripts\Core\Lib\Widget\WidgetTextarea;

/**
 * Widget de área de texto que muestra el cuerpo de un ticket, decodificándolo si está en base64.
 */
class WidgetTicket extends WidgetTextarea
{
    /**
     * Carga el valor del campo del modelo; si el ticket tiene base64 activo, lo decodifica.
     *
     * @param mixed $model Modelo del que se lee el valor.
     *
     * @return void
     */
    protected function setValue($model): void
    {
        $value = $model->{$this->fieldname} ?? null;

        if ($value !== null && $model->base64) {
            $value = base64_decode($value) ?? null;
        }

        $this->value = $value;
    }
}
