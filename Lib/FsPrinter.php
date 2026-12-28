<?php
/**
 * Copyright (C) 2026 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Plugins\Tickets\Lib;

use FacturaScripts\Core\Tools;
use FacturaScripts\Dinamic\Model\TicketPrinter;

/**
 * Calcula el canal y la URL del relay websocket con el que el servidor avisa a la app FSPrinter.
 *
 * El canal es único por instalación: se obtiene del hash de la URL del sitio normalizada.
 */
class FsPrinter
{
    /** @var string URL base del relay de FSPrinter si config.php no define FSPRINTER_URL. */
    private const BASE_URL = 'https://ai.factura.city/fsprinter/';

    /**
     * Devuelve el canal (hash md5) de una instalación a partir de la URL de su sitio.
     *
     * Si la URL es localhost, 127.0.0.1 o ::1 se añade la apikey de la primera impresora para evitar
     * que dos instalaciones locales compartan canal.
     *
     * @param string $siteUrl URL del sitio.
     *
     * @return string
     */
    public static function channel(string $siteUrl): string
    {
        $normalized = self::normalize($siteUrl);

        if (self::isLocalhost($normalized)) {
            $apikey = self::firstPrinterApiKey();
            if ($apikey !== '') {
                $normalized .= ':' . $apikey;
            }
        }

        return md5($normalized);
    }

    /**
     * Devuelve los últimos 4 caracteres del canal websocket usado por esta instalación,
     * para poder identificar visualmente a qué canal está conectada la app fsprinter.
     */
    public static function channelSuffix(): string
    {
        return substr(self::channel(Tools::siteUrl()), -4);
    }

    /**
     * Indica si la URL apunta a la propia máquina (localhost, 127.0.0.1 o ::1).
     *
     * @param string $url URL a comprobar.
     *
     * @return bool
     */
    public static function isLocalhost(string $url): bool
    {
        $parts = parse_url(trim($url));
        if ($parts === false || empty($parts['host'])) {
            return false;
        }

        $host = strtolower($parts['host']);
        return in_array($host, ['localhost', '127.0.0.1', '[::1]', '::1'], true);
    }

    /**
     * Normaliza una URL: recorta espacios, pasa esquema y host a minúsculas, quita el puerto por defecto,
     * la barra final, la query y el fragmento. Si no es una URL con esquema y host, la devuelve recortada.
     *
     * @param string $url URL original.
     *
     * @return string
     */
    public static function normalize(string $url): string
    {
        $url = trim($url);

        $parts = parse_url($url);
        if ($parts === false || empty($parts['scheme']) || empty($parts['host'])) {
            return $url;
        }

        $scheme = strtolower($parts['scheme']);
        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '';

        $result = $scheme . '://' . $host;

        if (isset($parts['port'])) {
            $defaultPort = ($scheme === 'http' && $parts['port'] === 80)
                || ($scheme === 'https' && $parts['port'] === 443);
            if (!$defaultPort) {
                $result .= ':' . $parts['port'];
            }
        }

        $result .= $path;

        if (substr($result, -1) === '/') {
            $result = substr($result, 0, -1);
        }

        return $result;
    }

    /**
     * Devuelve la URL del relay a la que se envían las peticiones para la app de esta instalación.
     *
     * Para usar otro servidor, por ejemplo uno local en desarrollo, se define en config.php:
     * define('FSPRINTER_URL', 'https://mi-servidor/fsprinter/');
     *
     * @return string
     */
    public static function printUrl(): string
    {
        $baseUrl = trim((string)Tools::config('fsprinter_url', '')) ?: self::BASE_URL;

        return rtrim($baseUrl, '/') . '/' . self::channel(Tools::siteUrl()) . '/print';
    }

    /**
     * Devuelve la apikey de la primera impresora (por id) o una cadena vacía si no hay ninguna.
     *
     * @return string
     */
    private static function firstPrinterApiKey(): string
    {
        $printers = (new TicketPrinter())->all([], ['id' => 'ASC'], 0, 1);
        if (empty($printers)) {
            return '';
        }

        return (string)$printers[0]->apikey;
    }
}
