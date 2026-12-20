<?php

namespace Tests;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Services\Tidal\TidalConfiguration;
use Pivel\Hydro2\Services\Tidal\TidalServer;
use Pivel\Hydro2\Services\Tidal\TidalStatus;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

#[CoversClass(TidalConfiguration::class)]
#[CoversClass(TidalServer::class)]
class TidalConfigurationTest extends TestCase
{
    private string $stateDirectory;

    protected function setUp(): void
    {
        $temporaryFile = tempnam(sys_get_temp_dir(), 'hydro2-tidal-');
        if ($temporaryFile === false || !unlink($temporaryFile) || !mkdir($temporaryFile)) {
            $this->fail('Unable to create a temporary Tidal state directory.');
        }

        $this->stateDirectory = $temporaryFile;
    }

    protected function tearDown(): void
    {
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->stateDirectory, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getPathname());
            } else {
                unlink($item->getPathname());
            }
        }

        rmdir($this->stateDirectory);
    }

    public function testDerivesPublicWebsocketUrlFromHttpOrigin(): void
    {
        $configuration = new TidalConfiguration(path: '/socket');

        $this->assertSame('wss://example.test:8443/socket', $configuration->GetPublicUrl('https://example.test:8443'));
        $this->assertSame('ws://localhost:8000/socket', $configuration->GetPublicUrl('http://localhost:8000'));
    }

    public function testUsesConfiguredPublicUrlOverride(): void
    {
        $configuration = new TidalConfiguration(publicUrl: 'wss://socket.example.test/events');

        $this->assertSame('wss://socket.example.test/events', $configuration->GetPublicUrl('https://example.test'));
    }

    public function testRejectsInvalidListenerConfiguration(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TidalConfiguration(listenPort: 65536);
    }

    public function testRejectsInvalidWebsocketPath(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TidalConfiguration(path: "/ws\r\nInjected: true");
    }

    public function testRejectsPublicUrlWithOutOfRangePort(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        new TidalConfiguration(publicUrl: 'wss://socket.example.test:65536/ws');
    }

    public function testReportsFreshAndStaleServerState(): void
    {
        $configuration = new TidalConfiguration(
            listenAddress: '127.0.0.1',
            listenPort: 18765,
            stateDirectory: $this->stateDirectory,
        );
        file_put_contents($configuration->GetStateFilePath(), json_encode([
            'status' => TidalStatus::Running->value,
            'updated_at' => time(),
        ], JSON_THROW_ON_ERROR));

        $this->assertSame(TidalStatus::Running, TidalServer::GetStatus($configuration));

        file_put_contents($configuration->GetStateFilePath(), json_encode([
            'status' => TidalStatus::Running->value,
            'updated_at' => time() - 10,
        ], JSON_THROW_ON_ERROR));

        $this->assertSame(TidalStatus::Stopped, TidalServer::GetStatus($configuration));
    }
}
