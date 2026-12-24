<?php

namespace Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Services\IConfigurationService;
use Pivel\Hydro2\Services\LoggerService;

#[CoversClass(LoggerService::class)]
class LoggerServiceTest extends TestCase
{
    private string $temporaryDirectory;

    protected function setUp(): void
    {
        $this->temporaryDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'hydro2-logger-'
            . bin2hex(random_bytes(8));
    }

    protected function tearDown(): void
    {
        foreach ([
            $this->temporaryDirectory . DIRECTORY_SEPARATOR . '.logs' . DIRECTORY_SEPARATOR . 'hydro2.log',
            $this->temporaryDirectory . DIRECTORY_SEPARATOR . 'custom' . DIRECTORY_SEPARATOR . 'core.log',
            $this->temporaryDirectory . DIRECTORY_SEPARATOR . 'custom' . DIRECTORY_SEPARATOR . 'tidal.log',
        ] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        foreach ([
            $this->temporaryDirectory . DIRECTORY_SEPARATOR . '.logs',
            $this->temporaryDirectory . DIRECTORY_SEPARATOR . 'custom',
            $this->temporaryDirectory,
        ] as $directory) {
            if (is_dir($directory)) {
                rmdir($directory);
            }
        }
    }

    public function testConfiguredChannelsFilterLogsAndTidalLogsReachCli(): void
    {
        $settings = [
            'logging.core.path' => 'custom/core.log',
            'logging.core.level' => 'ERROR',
            'logging.tidal.path' => 'custom/tidal.log',
            'logging.tidal.level' => 'INFO',
        ];
        $configurationService = $this->ConfigurationStub($settings);
        $logger = new LoggerService(new Hydro2($this->temporaryDirectory, $this->temporaryDirectory));
        $logger->Configure($configurationService);

        ob_start();
        $logger->Info('Pivel/Hydro2', 'filtered core message');
        $logger->Error('Pivel/Hydro2', 'retained core error');
        $logger->Debug('TidalServer', 'filtered Tidal message');
        $logger->Info('Hydro2/Tidal', 'retained Tidal message');
        $cliOutput = ob_get_clean();

        $coreLog = file_get_contents($this->temporaryDirectory . DIRECTORY_SEPARATOR . 'custom' . DIRECTORY_SEPARATOR . 'core.log');
        $tidalLog = file_get_contents($this->temporaryDirectory . DIRECTORY_SEPARATOR . 'custom' . DIRECTORY_SEPARATOR . 'tidal.log');

        $this->assertIsString($coreLog);
        $this->assertIsString($tidalLog);
        $this->assertStringContainsString('retained core error', $coreLog);
        $this->assertStringNotContainsString('filtered core message', $coreLog);
        $this->assertStringNotContainsString('retained Tidal message', $coreLog);
        $this->assertStringContainsString('retained Tidal message', $tidalLog);
        $this->assertStringNotContainsString('filtered Tidal message', $tidalLog);
        $this->assertStringContainsString('retained Tidal message', $cliOutput);
        $this->assertStringNotContainsString('retained core error', $cliOutput);
    }

    public function testRejectsUnknownLogLevel(): void
    {
        $configurationService = $this->ConfigurationStub([
            'logging.core.level' => 'TRACE',
        ]);
        $logger = new LoggerService(new Hydro2($this->temporaryDirectory, $this->temporaryDirectory));

        $this->expectException(InvalidArgumentException::class);
        $logger->Configure($configurationService);
    }

    public function testRejectsSharedCoreAndTidalLogFile(): void
    {
        $configurationService = $this->ConfigurationStub([
            'logging.core.path' => 'shared.log',
            'logging.tidal.path' => 'shared.log',
        ]);
        $logger = new LoggerService(new Hydro2($this->temporaryDirectory, $this->temporaryDirectory));

        $this->expectException(InvalidArgumentException::class);
        $logger->Configure($configurationService);
    }

    /**
     * @param array<string, string> $settings
     */
    private function ConfigurationStub(array $settings): IConfigurationService
    {
        $configurationService = $this->createStub(IConfigurationService::class);
        $configurationService->method('Get')->willReturnCallback(
            static fn (string $key, ?string $default = null): ?string => $settings[$key] ?? $default,
        );

        return $configurationService;
    }
}
