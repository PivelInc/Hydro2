<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2Tidal\Controllers\Hydro2ConfigurationController;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\HTTP\Request;
use Pivel\Hydro2\Models\HTTP\StatusCode;
use Pivel\Hydro2Identity\Models\Identity\User;
use Pivel\Hydro2Identity\Models\Identity\UserRole;
use Pivel\Hydro2Identity\Models\Permissions;
use Pivel\Hydro2\Services\IConfigurationService;
use Pivel\Hydro2\Services\ILoggerService;
use Pivel\Hydro2Identity\Services\Identity\IIdentityService;
use Pivel\Hydro2Tidal\Services\Tidal\ITidalService;
use Pivel\Hydro2Tidal\Services\Tidal\TidalStatus;
use RuntimeException;

#[CoversClass(Hydro2ConfigurationController::class)]
class Hydro2ConfigurationControllerTest extends TestCase
{
    private string $appDirectory;

    protected function setUp(): void
    {
        $this->appDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'hydro2-settings-'
            . bin2hex(random_bytes(8));
        mkdir($this->appDirectory);
    }

    protected function tearDown(): void
    {
        foreach ([
            $this->appDirectory . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'core.log',
            $this->appDirectory . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'tidal.log',
        ] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }

        $logsDirectory = $this->appDirectory . DIRECTORY_SEPARATOR . 'logs';
        if (is_dir($logsDirectory)) {
            rmdir($logsDirectory);
        }
        rmdir($this->appDirectory);
    }

    public function testSettingsCannotBeChangedWithoutPermission(): void
    {
        $identityService = $this->createStub(IIdentityService::class);
        $identityService->method('GetUserFromRequestOrVisitor')->willReturn(new User());
        $controller = new Hydro2ConfigurationController(
            new Hydro2($this->appDirectory, $this->appDirectory),
            $this->createStub(IConfigurationService::class),
            $identityService,
            $this->createStub(ILoggerService::class),
            $this->createStub(ITidalService::class),
            new Request([]),
        );

        $response = $controller->SaveSettings();

        $this->assertSame(StatusCode::NotFound, $response->getStatus());
    }

    public function testValidSettingsAreStoredAfterValidation(): void
    {
        $settings = [];
        $configurationService = $this->createMock(IConfigurationService::class);
        $configurationService->method('Get')->willReturnCallback(
            static fn (string $key, ?string $default = null): ?string => $settings[$key] ?? $default,
        );
        $configurationService->expects($this->exactly(10))
            ->method('Set')
            ->willReturnCallback(static function (string $key, string $value) use (&$settings): void {
                $settings[$key] = $value;
            });

        $identityService = $this->IdentityServiceWithConfigurationPermission();
        $logger = $this->createMock(ILoggerService::class);
        $logger->expects($this->once())
            ->method('Info')
            ->with('Pivel/Hydro2', 'Hydro2 configuration settings were saved.');

        $controller = new Hydro2ConfigurationController(
            new Hydro2($this->appDirectory, $this->appDirectory),
            $configurationService,
            $identityService,
            $logger,
            $this->createStub(ITidalService::class),
            $this->CreateRequest($this->ValidSettings()),
        );

        $response = $controller->SaveSettings();

        $this->assertSame(StatusCode::OK, $response->getStatus());
        $this->assertSame('127.0.0.1', $settings['tidal.listen_address']);
        $this->assertSame('18765', $settings['tidal.listen_port']);
        $this->assertSame('Production', $settings['system.environment_type']);
        $this->assertSame('INFO', $settings['logging.core.level']);
        $this->assertSame('', $settings['tidal.public_url']);
    }

    public function testInvalidTidalSettingsAreRejectedWithoutSaving(): void
    {
        $configurationService = $this->createMock(IConfigurationService::class);
        $configurationService->expects($this->never())->method('Set');
        $identityService = $this->IdentityServiceWithConfigurationPermission();
        $controller = new Hydro2ConfigurationController(
            new Hydro2($this->appDirectory, $this->appDirectory),
            $configurationService,
            $identityService,
            $this->createStub(ILoggerService::class),
            $this->createStub(ITidalService::class),
            $this->CreateRequest($this->ValidSettings(['tidal_listen_port' => '65536'])),
        );

        $response = $controller->SaveSettings();

        $this->assertSame(StatusCode::BadRequest, $response->getStatus());
    }

    public function testTidalControlsRequireConfigurationPermission(): void
    {
        $tidalService = $this->createMock(ITidalService::class);
        $tidalService->expects($this->never())->method('StartTidalWorker');
        $identityService = $this->createStub(IIdentityService::class);
        $identityService->method('GetUserFromRequestOrVisitor')->willReturn(new User());
        $controller = new Hydro2ConfigurationController(
            new Hydro2($this->appDirectory, $this->appDirectory),
            $this->createStub(IConfigurationService::class),
            $identityService,
            $this->createStub(ILoggerService::class),
            $tidalService,
            new Request([]),
        );

        $response = $controller->StartTidal();

        $this->assertSame(StatusCode::NotFound, $response->getStatus());
    }

    public function testAuthorizedUserCanStartTidalWorker(): void
    {
        $tidalService = $this->createMock(ITidalService::class);
        $tidalService->expects($this->once())->method('StartTidalWorker');
        $tidalService->method('GetStatus')->willReturn(TidalStatus::Running);
        $tidalService->method('IsRestartRequired')->willReturn(false);
        $controller = $this->CreateController($tidalService);

        $response = $controller->StartTidal();

        $this->assertSame(StatusCode::OK, $response->getStatus());
        $this->assertSame([
            'message' => 'Tidal worker started.',
            'status' => 'running',
            'restart_required' => false,
        ], json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR));
    }

    public function testAuthorizedUserCanStopTidalWorker(): void
    {
        $tidalService = $this->createMock(ITidalService::class);
        $tidalService->expects($this->once())->method('StopTidalService');
        $tidalService->method('GetStatus')->willReturn(TidalStatus::Stopped);
        $tidalService->method('IsRestartRequired')->willReturn(false);
        $controller = $this->CreateController($tidalService);

        $response = $controller->StopTidal();

        $this->assertSame(StatusCode::OK, $response->getStatus());
        $this->assertSame('stopped', json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR)['status']);
    }

    public function testRestartStopsExistingWorkerBeforeStartingReplacement(): void
    {
        $operations = [];
        $tidalService = $this->createMock(ITidalService::class);
        $tidalService->expects($this->exactly(2))->method('GetStatus')
            ->willReturnOnConsecutiveCalls(TidalStatus::Running, TidalStatus::Running);
        $tidalService->expects($this->once())->method('StopTidalService')
            ->willReturnCallback(static function () use (&$operations): void {
                $operations[] = 'stop';
            });
        $tidalService->expects($this->once())->method('StartTidalWorker')
            ->willReturnCallback(static function () use (&$operations): void {
                $operations[] = 'start';
            });
        $tidalService->method('IsRestartRequired')->willReturn(false);
        $logger = $this->createMock(ILoggerService::class);
        $logger->expects($this->never())->method('Error');
        $controller = $this->CreateController($tidalService, $logger);

        $response = $controller->RestartTidal();

        $this->assertSame(StatusCode::OK, $response->getStatus());
        $this->assertSame(['stop', 'start'], $operations);
    }

    public function testTidalControlErrorsAreLoggedAndReturned(): void
    {
        $tidalService = $this->createMock(ITidalService::class);
        $tidalService->expects($this->once())
            ->method('StartTidalWorker')
            ->willThrowException(new RuntimeException('worker failed'));
        $logger = $this->createMock(ILoggerService::class);
        $logger->expects($this->once())
            ->method('Error')
            ->with('Pivel/Hydro2', 'Unable to start Tidal. worker failed');
        $controller = $this->CreateController($tidalService, $logger);

        $response = $controller->StartTidal();

        $this->assertSame(StatusCode::ServiceUnavailable, $response->getStatus());
        $this->assertSame(
            ['message' => 'Unable to start Tidal.'],
            json_decode($response->getContent(), true, 512, JSON_THROW_ON_ERROR),
        );
    }

    private function CreateController(ITidalService $tidalService, ?ILoggerService $logger = null): Hydro2ConfigurationController
    {
        return new Hydro2ConfigurationController(
            new Hydro2($this->appDirectory, $this->appDirectory),
            $this->createStub(IConfigurationService::class),
            $this->IdentityServiceWithConfigurationPermission(),
            $logger ?? $this->createStub(ILoggerService::class),
            $tidalService,
            new Request([]),
        );
    }

    /**
     * @param array<string, string> $args
     */
    private function CreateRequest(array $args): Request
    {
        $request = new Request([]);
        $request->Args = $args;

        return $request;
    }

    private function IdentityServiceWithConfigurationPermission(): IIdentityService
    {
        $role = new UserRole();
        $role->GrantPermission(Permissions::ManageHydro2Configuration->value);
        $identityService = $this->createStub(IIdentityService::class);
        $identityService->method('GetUserFromRequestOrVisitor')->willReturn(new User(role: $role));

        return $identityService;
    }

    /**
     * @return array<string, string>
     */
    private function ValidSettings(array $overrides = []): array
    {
        return array_merge([
            'environment_type' => 'Production',
            'tidal_listen_address' => '127.0.0.1',
            'tidal_listen_port' => '18765',
            'tidal_internal_host' => '127.0.0.1',
            'tidal_path' => '/ws',
            'tidal_public_url' => '',
            'core_log_path' => 'logs/core.log',
            'core_log_level' => 'INFO',
            'tidal_log_path' => 'logs/tidal.log',
            'tidal_log_level' => 'DEBUG',
        ], $overrides);
    }
}
