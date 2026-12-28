<?php
/**
 * Copyright (C) 2025-2026 Carlos García Gómez <carlos@facturascripts.com>
 */

namespace FacturaScripts\Test\Plugins\Tickets\Lib;

use FacturaScripts\Plugins\Tickets\Lib\FsPrinter;
use PHPUnit\Framework\TestCase;

final class FsPrinterTest extends TestCase
{
    public function testTrimsSurroundingWhitespace(): void
    {
        $this->assertSame(
            'https://example.com',
            FsPrinter::normalize("  https://example.com  \n")
        );
    }

    public function testLowercasesSchemeAndHost(): void
    {
        $this->assertSame(
            'https://example.com',
            FsPrinter::normalize('HTTPS://Example.COM')
        );
    }

    public function testPreservesPathCase(): void
    {
        $this->assertSame(
            'https://example.com/MyPath/CaseSensitive',
            FsPrinter::normalize('HTTPS://EXAMPLE.com/MyPath/CaseSensitive')
        );
    }

    public function testStripsDefaultHttpPort(): void
    {
        $this->assertSame(
            'http://example.com/api',
            FsPrinter::normalize('http://example.com:80/api')
        );
    }

    public function testStripsDefaultHttpsPort(): void
    {
        $this->assertSame(
            'https://example.com',
            FsPrinter::normalize('https://example.com:443/')
        );
    }

    public function testKeepsNonDefaultPort(): void
    {
        $this->assertSame(
            'http://example.com:8080/api',
            FsPrinter::normalize('http://example.com:8080/api')
        );
    }

    public function testKeepsHttpsOnNonDefaultPort(): void
    {
        $this->assertSame(
            'https://example.com:8443',
            FsPrinter::normalize('https://example.com:8443')
        );
    }

    public function testDropsQueryAndFragment(): void
    {
        $this->assertSame(
            'https://example.com/path',
            FsPrinter::normalize('https://example.com/path?foo=bar&x=1#section')
        );
    }

    public function testRemovesTrailingSlashOnPath(): void
    {
        $this->assertSame(
            'https://example.com/api',
            FsPrinter::normalize('https://example.com/api/')
        );
    }

    public function testRemovesTrailingSlashWhenPathIsOnlySlash(): void
    {
        $this->assertSame(
            'https://example.com',
            FsPrinter::normalize('https://example.com/')
        );
    }

    public function testNoTrailingSlashIsKept(): void
    {
        $this->assertSame(
            'https://example.com',
            FsPrinter::normalize('https://example.com')
        );
    }

    public function testCombinedRules(): void
    {
        $this->assertSame(
            'https://example.com/Path',
            FsPrinter::normalize('  HTTPS://Example.COM:443/Path/?q=1#frag  ')
        );
    }

    public function testIsLocalhostDetectsLocalhost(): void
    {
        $this->assertTrue(FsPrinter::isLocalhost('http://localhost'));
        $this->assertTrue(FsPrinter::isLocalhost('https://LOCALHOST/'));
        $this->assertTrue(FsPrinter::isLocalhost('http://localhost:8080/api'));
    }

    public function testIsLocalhostDetectsIpv4Loopback(): void
    {
        $this->assertTrue(FsPrinter::isLocalhost('http://127.0.0.1'));
        $this->assertTrue(FsPrinter::isLocalhost('http://127.0.0.1:80/'));
    }

    public function testIsLocalhostDetectsIpv6Loopback(): void
    {
        $this->assertTrue(FsPrinter::isLocalhost('http://[::1]/'));
        $this->assertTrue(FsPrinter::isLocalhost('http://[::1]:8080/api'));
    }

    public function testIsLocalhostFalseForPublicHost(): void
    {
        $this->assertFalse(FsPrinter::isLocalhost('https://example.com'));
        $this->assertFalse(FsPrinter::isLocalhost('https://127.0.0.2'));
        $this->assertFalse(FsPrinter::isLocalhost('https://my-localhost.com'));
    }

    public function testIsLocalhostFalseForInvalidUrl(): void
    {
        $this->assertFalse(FsPrinter::isLocalhost(''));
        $this->assertFalse(FsPrinter::isLocalhost('not-a-url'));
    }

    public function testMd5MatchesNormalizedForm(): void
    {
        $a = md5(FsPrinter::normalize('HTTPS://Example.COM:443/'));
        $b = md5(FsPrinter::normalize('https://example.com'));
        $this->assertSame($a, $b);
    }

    public function testPrintUrlUsesConfigConstant(): void
    {
        // sin la constante se usa el relay de siempre
        $this->assertFalse(defined('FSPRINTER_URL'));
        $this->assertStringStartsWith('https://ai.factura.city/fsprinter/', FsPrinter::printUrl());
        $this->assertStringEndsWith('/print', FsPrinter::printUrl());

        // con ella cambia el servidor, pero no el canal, y da igual la barra final
        $path = substr(FsPrinter::printUrl(), strlen('https://ai.factura.city/fsprinter/'));
        define('FSPRINTER_URL', 'https://relay.example.com/fsprinter');
        $this->assertSame('https://relay.example.com/fsprinter/' . $path, FsPrinter::printUrl());
    }
}
