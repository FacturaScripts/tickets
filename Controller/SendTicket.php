<?php
/**
 * Copyright (C) 2019-2025 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\Tickets\Controller;

use FacturaScripts\Core\Base\Controller;
use FacturaScripts\Core\Template\ModelClass;
use FacturaScripts\Core\Tools;
use FacturaScripts\Core\Where;
use FacturaScripts\Dinamic\Model\Ticket;
use FacturaScripts\Dinamic\Model\TicketPrinter;

/**
 * Pantalla para imprimir un documento como ticket: permite elegir formato, número de copias, impresora y
 * si abrir el cajón, y crea los tickets que luego recoge la app FSPrinter.
 *
 * @author Carlos García Gómez <carlos@facturascripts.com>
 */
class SendTicket extends Controller
{
    /** @var string Nombre de la clase del modelo del documento a imprimir. */
    public $modelClassName = '';

    /** @var string Código (clave primaria) del documento a imprimir. */
    public $modelCode = '';

    /** @var TicketPrinter[] Impresoras disponibles, de la más nueva a la más antigua. */
    public $printers = [];

    /** @var array Formatos registrados, agrupados por nombre de modelo. */
    private static $formats = [];

    /**
     * Registra un formato de ticket para un modelo. Si esa clase ya está registrada para el modelo, no hace nada.
     *
     * @param string $className Clase del formato (extiende BaseTicket).
     * @param string $modelName Nombre del modelo de documento (por ejemplo FacturaCliente).
     * @param string $label Etiqueta (clave de traducción) que se muestra al usuario.
     *
     * @return void
     */
    public static function addFormat(string $className, string $modelName, string $label): void
    {
        // si ya existe un formato con la misma className, no hacemos nada
        if (isset(self::$formats[$modelName])) {
            foreach (self::$formats[$modelName] as $format) {
                if ($format['className'] === $className) {
                    return;
                }
            }
        }

        // añadimos el formato
        self::$formats[$modelName][] = [
            'className' => $className,
            'label' => $label,
            'modelName' => $modelName,
        ];
    }

    /**
     * Devuelve los formatos registrados para un modelo.
     *
     * @param string $modelClassName Nombre del modelo.
     *
     * @return array Lista de formatos con className, label y modelName.
     */
    public static function getFormats(string $modelClassName): array
    {
        return self::$formats[$modelClassName] ?? [];
    }

    /**
     * Datos de la página: menú de ventas (oculta del menú), título e icono.
     *
     * @return array
     */
    public function getPageData(): array
    {
        $data = parent::getPageData();
        $data['menu'] = 'sales';
        $data['title'] = 'print-ticket';
        $data['icon'] = 'fa-solid fa-receipt';
        $data['showonmenu'] = false;
        return $data;
    }

    /**
     * Carga el documento y las impresoras y ejecuta la acción pedida (print o get-escpos).
     * Si el documento no existe, muestra la plantilla de error.
     *
     * @param mixed $response Respuesta HTTP.
     * @param mixed $user Usuario conectado.
     * @param mixed $permissions Permisos de la página.
     *
     * @return void
     */
    public function privateCore(&$response, $user, $permissions)
    {
        parent::privateCore($response, $user, $permissions);

        $this->modelClassName = $this->request->get('modelClassName');
        $this->modelCode = $this->request->get('modelCode');
        $this->loadPrinters();

        $modelClass = '\\FacturaScripts\\Dinamic\\Model\\' . $this->modelClassName;
        if (empty($this->modelClassName) || empty($this->modelCode) || false === class_exists($modelClass)) {
            $this->setTemplate('Error/SendTicket');
            return;
        }

        $model = new $modelClass();
        if (false === $model->load($this->modelCode)) {
            $this->setTemplate('Error/SendTicket');
            return;
        }

        $action = $this->request->request->get('action', '');
        if ($action === 'print') {
            $openDrawer = $this->request->request->has('printer_drawer');
            $this->printAction($model, $openDrawer);
        } elseif ($action === 'get-escpos') {
            $this->getEscposAction($model);
        }
    }

    /**
     * Genera el ESC/POS del documento y lo devuelve en JSON ({ok, data} o {ok, error}), borrando el ticket temporal.
     * Ya no tiene ninguna vista que lo use en el plugin.
     *
     * @param ModelClass $model Documento a imprimir.
     *
     * @return void
     */
    protected function getEscposAction(ModelClass $model): void
    {
        $this->setTemplate(false);

        $printerId = (int)$this->request->request->get('printer');
        $printer = new TicketPrinter();
        if (false === $printer->load($printerId)) {
            $this->response->setContent(json_encode(['ok' => false, 'error' => Tools::trans('printer-not-found')]));
            return;
        }

        // Modificamos la longitud de línea según el ancho de papel seleccionado en el frontend.
        $paperWidth = (string)$this->request->request->get('paperWidth', $printer->linelen);
        $originalPaperWidth = $printer->linelen;
        if ($paperWidth === '58') {
            $printer->linelen = 32;
        } elseif ($paperWidth === '80') {
            $printer->linelen = 48;
        }

        // Obtiene la clase de formato dinámicamente desde la petición.
        $formatClass = $this->request->request->get('format', '');
        if (empty($formatClass)) {
            $this->response->setContent(json_encode(['ok' => false, 'error' => Tools::trans('format-class-not-provided')]));
            return;
        }

        $formatClass = '\\' . $formatClass;
        if (false === class_exists($formatClass)) {
            $this->response->setContent(json_encode(['ok' => false, 'error' => Tools::trans('invalid-format-class')]));
            return;
        }

        // Obtener el número de copias (por defecto 1)
        $copies = max(1, min(10, (int)$this->request->request->get('copies', 1)));
        $allRawData = '';

        // Generar los datos ESC/POS para cada copia
        for ($i = 0; $i < $copies; $i++) {
            // 1. Llama a la función print de la clase dinámica para guardar el ticket.
            if (false === $formatClass::print($model, $printer, $this->user)) {
                $this->response->setContent(json_encode(['ok' => false, 'error' => Tools::trans('failed-to-create-temporary-ticket')]));
                return;
            }

            // 2. Busca el ticket recién creado para esta impresora, ordenado por fecha de creación.
            $where = [Where::column('printed', false)];
            $tickets = Ticket::all($where, ['creationdate' => 'DESC'], 0, 1);
            if (empty($tickets)) {
                $this->response->setContent(json_encode(['ok' => false, 'error' => Tools::trans('could-not-retrieve-temporary-ticket')]));
                return;
            }

            $tempTicket = $tickets[0];
            $rawData = base64_decode($tempTicket->body);

            // 3. Borra el ticket temporal de la base de datos.
            if (false === $tempTicket->delete()) {
                Tools::log()->error(Tools::trans('failed-to-delete-temporary-ticket') . ': ' . $tempTicket->id);
            }

            // 4. Comprueba que el cuerpo del ticket no esté vacío.
            if (empty($rawData)) {
                $this->response->setContent(json_encode(['ok' => false, 'error' => Tools::trans('generated-ticket-body-is-empty')]));
                return;
            }

            // Concatenar los datos de cada copia
            $allRawData .= $rawData;
        }

        // Restaura la longitud de línea original.
        $printer->linelen = $originalPaperWidth;

        // 5. Devuelve una respuesta JSON correcta con todas las copias concatenadas.
        $this->response->setContent(json_encode(['ok' => true, 'data' => $allRawData]));
    }

    /**
     * Devuelve la impresora cargada con ese id, o una vacía si no está.
     *
     * @param int $id Identificador de la impresora.
     *
     * @return TicketPrinter
     */
    protected function getPrinter(int $id): TicketPrinter
    {
        foreach ($this->printers as $printer) {
            if ($printer->id === $id) {
                return $printer;
            }
        }

        return new TicketPrinter();
    }

    /**
     * Carga todas las impresoras, de la más nueva a la más antigua.
     *
     * @return void
     */
    protected function loadPrinters(): void
    {
        $this->printers = TicketPrinter::all([], ['creationdate' => 'DESC']);
    }

    /**
     * Crea los tickets (una o varias copias) del documento con el formato e impresora elegidos y redirige al documento.
     * El cajón solo se abre en la primera copia.
     *
     * @param ModelClass $model Documento a imprimir.
     * @param bool $openDrawer Si es true, se abre el cajón al imprimir.
     *
     * @return void
     */
    protected function printAction(ModelClass $model, bool $openDrawer = false): void
    {
        $formatClass = $this->request->request->get('format', '');
        if (empty($formatClass)) {
            return;
        }

        $formatClass = '\\' . $formatClass;
        if (false === class_exists($formatClass)) {
            return;
        }

        $printerId = (int)($this->request->request->get('printer_drawer')
            ?: $this->request->request->get('printer'));
        $printer = $this->getPrinter($printerId);
        if (false === $printer->exists()) {
            return;
        }

        // Obtener el número de copias (por defecto 1)
        $copies = max(1, min(10, (int)$this->request->request->get('copies', 1)));

        $format = new $formatClass();
        $success = true;

        // Imprimir el número de copias solicitadas, abriendo el cajón solo en la primera
        for ($i = 0; $i < $copies; $i++) {
            $formatClass::setOpenDrawer($openDrawer && $i === 0);
            if (false === $format::print($model, $printer, $this->user)) {
                $success = false;
                break;
            }
        }
        $formatClass::setOpenDrawer(false);

        if ($success) {
            if ($copies > 1) {
                Tools::log()->notice('sending-copies-to-printer', ['%copies%' => $copies]);
            } else {
                Tools::log()->notice('sending-to-printer');
            }
            $this->redirect($model->url(), 1);
        }
    }
}
