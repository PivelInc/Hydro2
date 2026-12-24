<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\HTTP\Request;
use Pivel\Hydro2\Models\HTTP\StatusCode;
use Pivel\Hydro2\Services\PackageManifestService;
use Pivel\Hydro2Admin\Controllers\AdminPanelController;
use Pivel\Hydro2Identity\Models\Identity\Session;
use Pivel\Hydro2Identity\Models\Identity\User;
use Pivel\Hydro2Identity\Models\Identity\UserRole;
use Pivel\Hydro2Identity\Services\Identity\IIdentityService;

#[CoversClass(AdminPanelController::class)]
class AdminPanelControllerTest extends TestCase
{
    public function testRedirectsUnauthenticatedRequestsToLoginWithReturnUrl(): void
    {
        $request = new Request([]);
        $request->fullUrl = 'https://example.test/admin/users?search=alice';
        $identityService = $this->createStub(IIdentityService::class);
        $identityService->method('GetSessionFromRequest')->willReturn(null);

        $response = $this->CreateController($identityService, $request)->GetAdminPanelView();

        $this->assertSame(StatusCode::Found, $response->getStatus());
        $this->assertSame(
            '/login?next=' . urlencode($request->fullUrl),
            $response->getHeaders()['Location'],
        );
    }

    public function testForbidsAuthenticatedUsersWithoutAdminPermission(): void
    {
        $request = new Request([]);
        $identityService = $this->createStub(IIdentityService::class);
        $identityService->method('GetSessionFromRequest')->willReturn($this->createStub(Session::class));
        $identityService->method('GetUserFromRequestOrVisitor')->willReturn(
            new User(role: new UserRole('Visitor')),
        );

        $response = $this->CreateController($identityService, $request)->GetAdminPanelView();

        $this->assertSame(StatusCode::Forbidden, $response->getStatus());
    }

    private function CreateController(IIdentityService $identityService, Request $request): AdminPanelController
    {
        return new AdminPanelController(
            $this->createStub(Hydro2::class),
            $this->createStub(PackageManifestService::class),
            $identityService,
            $request,
        );
    }
}
