<?php

namespace Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Models\EnvironmentType;
use Pivel\Hydro2\Services\EnvironmentService;
use Pivel\Hydro2\Services\IConfigurationService;

#[CoversClass(EnvironmentService::class)]
class EnvironmentServiceTest extends TestCase
{
    public function testEnvironmentTypeComesFromStoredConfiguration(): void
    {
        $configurationService = $this->createMock(IConfigurationService::class);
        $configurationService->expects($this->once())
            ->method('Get')
            ->with('system.environment_type', EnvironmentType::Production->value)
            ->willReturn(EnvironmentType::Development->value);

        $service = new EnvironmentService($configurationService);

        $this->assertSame(EnvironmentType::Development, $service->GetEnvironmentType());
    }

    public function testEnvironmentTypeDefaultsToProduction(): void
    {
        $configurationService = $this->createMock(IConfigurationService::class);
        $configurationService->expects($this->once())
            ->method('Get')
            ->with('system.environment_type', EnvironmentType::Production->value)
            ->willReturn(null);

        $service = new EnvironmentService($configurationService);

        $this->assertSame(EnvironmentType::Production, $service->GetEnvironmentType());
    }

    public function testInvalidStoredEnvironmentTypeIsRejected(): void
    {
        $configurationService = $this->createMock(IConfigurationService::class);
        $configurationService->expects($this->once())
            ->method('Get')
            ->with('system.environment_type', EnvironmentType::Production->value)
            ->willReturn('Invalid');
        $service = new EnvironmentService($configurationService);

        $this->expectException(InvalidArgumentException::class);
        $service->GetEnvironmentType();
    }
}
