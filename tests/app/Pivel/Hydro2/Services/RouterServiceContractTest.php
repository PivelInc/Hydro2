<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Extensions\Route;
use Pivel\Hydro2\Extensions\RoutePrefix;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2Tidal\Controllers\TidalController;
use Pivel\Hydro2\Models\HTTP\Method;
use Pivel\Hydro2\Services\ILoggerService;
use Pivel\Hydro2\Services\PackageManifestService;
use Pivel\Hydro2\Services\RouterService;

#[CoversClass(RouterService::class)]
class RouterServiceContractTest extends TestCase
{
    public function testRouteCacheIsInvalidatedWhenPackageControllersChange(): void
    {
        $temporaryDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'hydro2-routes-'
            . bin2hex(random_bytes(8));
        mkdir($temporaryDirectory);
        $controllers = [ContractRouteController::class];
        $manifestService = $this->createStub(PackageManifestService::class);
        $manifestService->method('GetPackageManifest')->willReturnCallback(
            static function () use (&$controllers): array {
                return [
                    'Tests' => [
                        'Contract' => [
                            'controllers' => $controllers,
                        ],
                    ],
                ];
            },
        );
        $router = new RouterService(
            new Hydro2($temporaryDirectory, $temporaryDirectory),
            $this->createStub(ILoggerService::class),
            $manifestService,
        );

        try {
            $router->RegisterRoutesFromAttributes();
            $router->SaveRoutes();
            $this->assertTrue($router->LoadRoutes());

            $controllers[] = ContractRouteControllerTwo::class;
            $this->assertFalse($router->LoadRoutes());
        } finally {
            $routesFile = $temporaryDirectory . DIRECTORY_SEPARATOR . 'routes.json';
            if (is_file($routesFile)) {
                unlink($routesFile);
            }
            rmdir($temporaryDirectory);
        }
    }

    public function testMatchesMethodsPrefixesAndPathParameters(): void
    {
        $manifestService = $this->createStub(PackageManifestService::class);
        $manifestService->method('GetPackageManifest')->willReturn([
            'Tests' => [
                'Contract' => [
                    'controllers' => [ContractRouteController::class],
                ],
            ],
        ]);
        $router = new RouterService(
            new Hydro2(sys_get_temp_dir(), sys_get_temp_dir()),
            $this->createStub(ILoggerService::class),
            $manifestService,
        );
        $router->RegisterRoutesFromAttributes();

        $itemRoutes = $router->GetMatchingRoutes(Method::GET, '/api/items/42/');
        $this->assertCount(1, $itemRoutes);
        $this->assertSame('GetItem', $itemRoutes[0]['controller_method']);
        $this->assertSame(
            ['id' => '42'],
            RouterService::ParsePathParameters($itemRoutes[0]['path'], '/api/items/42'),
        );
        $this->assertCount(0, $router->GetMatchingRoutes(Method::POST, '/api/items/42'));

        $healthRoutes = $router->GetMatchingRoutes(Method::GET, '/health');
        $this->assertCount(1, $healthRoutes);
        $this->assertSame('Health', $healthRoutes[0]['controller_method']);
    }

    public function testTidalCliRouteUsesNormalizedEndpointWithoutRoutePrefixMarker(): void
    {
        $manifestService = $this->createStub(PackageManifestService::class);
        $manifestService->method('GetPackageManifest')->willReturn([
            'Pivel' => [
                'Hydro2' => [
                    'controllers' => [TidalController::class],
                ],
            ],
        ]);
        $router = new RouterService(
            new Hydro2(sys_get_temp_dir(), sys_get_temp_dir()),
            $this->createStub(ILoggerService::class),
            $manifestService,
        );
        $router->RegisterRoutesFromAttributes();

        $routes = $router->GetMatchingRoutes(Method::CLI, 'TidalStart');

        $this->assertCount(1, $routes);
        $this->assertSame('StartTidalService', $routes[0]['controller_method']);
        $this->assertCount(0, $router->GetMatchingRoutes(Method::CLI, '~TidalStart'));
    }
}

#[RoutePrefix('api')]
class ContractRouteController
{
    #[Route(Method::GET, 'items/{id}')]
    public function GetItem(): void
    {
    }

    #[Route(Method::GET, '~/health')]
    public function Health(): void
    {
    }
}

#[RoutePrefix('api')]
class ContractRouteControllerTwo
{
    #[Route(Method::POST, 'settings')]
    public function SaveSettings(): void
    {
    }
}
