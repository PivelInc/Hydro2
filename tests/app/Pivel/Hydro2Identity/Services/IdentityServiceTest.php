<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Services\Entity\IEntityService;
use Pivel\Hydro2\Services\ILoggerService;
use Pivel\Hydro2\Services\PackageManifestService;
use Pivel\Hydro2Email\Services\Email\EmailService;
use Pivel\Hydro2Identity\Services\IdentityService;
use Pivel\Hydro2Identity\Services\UserNotificationService;

#[CoversClass(IdentityService::class)]
#[CoversClass(UserNotificationService::class)]
class IdentityServiceTest extends TestCase
{
    public function testIdentityServiceAcceptsRegisteredCoreServiceDependencies(): void
    {
        $service = new IdentityService(
            $this->createStub(PackageManifestService::class),
            $this->createStub(ILoggerService::class),
            $this->createStub(IEntityService::class),
        );

        $this->assertInstanceOf(IdentityService::class, $service);
    }

    public function testUserNotificationServiceAcceptsCoreLoggerDependency(): void
    {
        $service = new UserNotificationService(
            new Hydro2(sys_get_temp_dir(), sys_get_temp_dir()),
            $this->createStub(ILoggerService::class),
            $this->createStub(EmailService::class),
        );

        $this->assertInstanceOf(UserNotificationService::class, $service);
    }
}
