<?php

namespace Tests;

use FilesystemIterator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2Tidal\Services\Tidal\TidalConfiguration;
use Pivel\Hydro2Tidal\Services\Tidal\TidalServer;
use Pivel\Hydro2Tidal\Services\Tidal\TidalStatus;
use Pivel\Hydro2\Services\IConfigurationService;
use RuntimeException;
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

    public function testReadsListenerSettingsFromStoredConfiguration(): void
    {
        $settings = [
            'tidal.listen_address' => '127.0.0.2',
            'tidal.listen_port' => '18766',
            'tidal.internal_host' => '127.0.0.1',
            'tidal.path' => '/admin-ws',
            'tidal.public_url' => 'wss://socket.example.test/admin-ws',
            'tidal.state_directory' => $this->stateDirectory,
        ];
        $configurationService = $this->createStub(IConfigurationService::class);
        $configurationService->method('Get')->willReturnCallback(
            static fn (string $key, ?string $default = null): ?string => $settings[$key] ?? $default,
        );

        $configuration = new TidalConfiguration(configurationService: $configurationService);

        $this->assertSame('127.0.0.2', $configuration->listenAddress);
        $this->assertSame(18766, $configuration->listenPort);
        $this->assertSame('127.0.0.1', $configuration->internalHost);
        $this->assertSame('/admin-ws', $configuration->path);
        $this->assertSame('wss://socket.example.test/admin-ws', $configuration->publicUrl);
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
            'configuration_fingerprint' => $configuration->GetConfigurationFingerprint(),
        ], JSON_THROW_ON_ERROR));

        $this->assertSame(TidalStatus::Running, TidalServer::GetStatus($configuration));
        $this->assertFalse(TidalServer::IsRestartRequired($configuration));

        file_put_contents($configuration->GetStateFilePath(), json_encode([
            'status' => TidalStatus::Running->value,
            'updated_at' => time() - 10,
        ], JSON_THROW_ON_ERROR));

        $this->assertSame(TidalStatus::Stopped, TidalServer::GetStatus($configuration));
        $this->assertFalse(TidalServer::IsRestartRequired($configuration));
    }

    public function testTreatsInvalidServerStateAsStopped(): void
    {
        $configuration = new TidalConfiguration(
            listenAddress: '127.0.0.1',
            listenPort: 18765,
            stateDirectory: $this->stateDirectory,
        );

        foreach ([
            "\0\0\0\0",
            '{invalid json',
            '{"status":"unknown","updated_at":1}',
            '{"status":"running","updated_at":"invalid"}',
        ] as $contents) {
            file_put_contents($configuration->GetStateFilePath(), $contents);

            $this->assertSame(TidalStatus::Stopped, TidalServer::GetStatus($configuration));
        }
    }

    public function testWorkerIdentityAndRestartFlagAreIndependentOfListenerPort(): void
    {
        $runningConfiguration = new TidalConfiguration(
            listenAddress: '127.0.0.1',
            listenPort: 18765,
            stateDirectory: $this->stateDirectory,
        );
        $updatedConfiguration = new TidalConfiguration(
            listenAddress: '127.0.0.1',
            listenPort: 18766,
            stateDirectory: $this->stateDirectory,
        );
        file_put_contents($runningConfiguration->GetStateFilePath(), json_encode([
            'status' => TidalStatus::Running->value,
            'updated_at' => time(),
            'configuration_fingerprint' => $runningConfiguration->GetConfigurationFingerprint(),
        ], JSON_THROW_ON_ERROR));

        $this->assertSame($runningConfiguration->GetStateFilePath(), $updatedConfiguration->GetStateFilePath());
        $this->assertTrue(TidalServer::IsRestartRequired($updatedConfiguration));

        $configurationService = $this->createStub(IConfigurationService::class);
        $configurationService->method('Get')->willReturnCallback(
            static fn (string $key, ?string $default = null): ?string => $key === 'logging.tidal.level'
                ? 'ERROR'
                : $default,
        );
        $updatedLoggingConfiguration = new TidalConfiguration(
            configurationService: $configurationService,
            listenAddress: '127.0.0.1',
            listenPort: 18765,
            stateDirectory: $this->stateDirectory,
        );
        $this->assertTrue(TidalServer::IsRestartRequired($updatedLoggingConfiguration));

        try {
            TidalServer::Stop($updatedConfiguration, 0);
            $this->fail('Stop should time out because no worker is running.');
        } catch (RuntimeException) {
            $this->assertTrue(TidalServer::IsRestartRequired($updatedConfiguration));
        }
    }
}
