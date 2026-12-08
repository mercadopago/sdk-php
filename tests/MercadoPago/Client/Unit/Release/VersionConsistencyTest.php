<?php

namespace MercadoPago\Tests\Client\Unit\Release;

use MercadoPago\MercadoPagoConfig;
use PHPUnit\Framework\TestCase;

/**
 * Keeps every place that declares the SDK version in sync with the latest CHANGELOG release.
 */
final class VersionConsistencyTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../../../';

    public function testSdkVersionMatchesLatestChangelogRelease(): void
    {
        $changelog = file_get_contents(self::ROOT . 'CHANGELOG.md');
        $this->assertSame(1, preg_match('/^## \[(\d+\.\d+\.\d+[^\]]*)\]/m', $changelog, $match));
        $latest = $match[1];

        $composer = json_decode(file_get_contents(self::ROOT . 'composer.json'), true);
        $badge = file_get_contents(self::ROOT . 'assets/badges/package.svg');
        $readme = file_get_contents(self::ROOT . 'README.md');

        $this->assertSame($latest, MercadoPagoConfig::$CURRENT_VERSION, 'MercadoPagoConfig::$CURRENT_VERSION');
        $this->assertSame($latest, $composer['version'], 'composer.json version');
        $this->assertStringContainsString("aria-label=\"Packagist: v{$latest}\"", $badge, 'Packagist badge');
        $this->assertStringContainsString("mercadopago/dx-php:{$latest}", $readme, 'README install command');
    }
}
