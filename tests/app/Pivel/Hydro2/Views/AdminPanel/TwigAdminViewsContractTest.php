<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\EnvironmentType;
use Pivel\Hydro2\Services\IEnvironmentService;
use Pivel\Hydro2\Services\PackageManifestService;
use Pivel\Hydro2\Views\AdminPanel\AdminPanelView;
use Pivel\Hydro2\Views\AdminPanel\About;
use Pivel\Hydro2\Views\AdminPanel\BaseAdminPanelViewPage;
use Pivel\Hydro2\Views\AdminPanel\OutboundEmailProfiles;
use Pivel\Hydro2\Views\Components\RichTable\RichTable;
use Pivel\Hydro2\Views\AdminPanel\UserRoles;
use Pivel\Hydro2\Views\AdminPanel\Users;
use Pivel\Hydro2\Views\Rendering\ITemplateRenderer;
use Pivel\Hydro2\Views\Rendering\TwigTemplateRenderer;

#[CoversNothing]
class TwigAdminViewsContractTest extends TestCase
{
    public function testAdminPanelRendersNestedNavigationAndViewObjects(): void
    {
        $view = new AdminPanelView([
            'hydro2' => ['name' => 'Hydro2'],
            'hydro2/about' => [
                'name' => 'About',
                'view' => new BaseAdminPanelViewPage(),
            ],
        ], 'hydro2/about');

        $html = $view->Render($this->CreateApp());

        $this->assertStringContainsString('<h2-master-detail', $html);
        $this->assertStringContainsString('data-masterdetailtarget="hydro2/about"', $html);
        $this->assertStringContainsString('data-default-node="hydro2/about"', $html);
        $this->assertStringContainsString('Admin panel page', $html);
    }

    public function testAboutPageEscapesPackageMetadataAndHandlesMissingAuthor(): void
    {
        $manifestService = $this->createStub(PackageManifestService::class);
        $manifestService->method('GetPackageManifest')->willReturn([
            'Pivel' => [
                'Hydro2' => [
                    'vendor' => 'Pivel',
                    'name' => 'Hydro2',
                    'version' => '2.4.0',
                    'release_date' => '2026-09-11',
                    'description' => 'Core',
                ],
                'Unsafe' => [
                    'vendor' => 'Pivel',
                    'name' => '<img src=x onerror=alert(1)>',
                    'version' => '1.0',
                    'description' => '<script>alert(1)</script>',
                    'author' => ['website' => 'javascript:alert(1)'],
                ],
            ],
        ]);
        $environmentService = $this->createStub(IEnvironmentService::class);
        $environmentService->method('GetEnvironmentType')->willReturn(EnvironmentType::Production);

        $view = new About($manifestService, $environmentService);
        $html = $view->Render($this->CreateApp());

        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('href="javascript:alert(1)"', $html);
    }

    public function testRichTableRendersMissingOptionalOverlays(): void
    {
        $view = new RichTable('users', ['<th>Email</th>'], IsDetailEnabled: true);

        $html = $view->Render($this->CreateApp());

        $this->assertStringContainsString('<th>Email</th>', $html);
        $this->assertStringContainsString('id="users_detail_overlay"', $html);
    }

    public function testAdminDataTablesRenderTwigFormsAndTheirExistingBehaviorScripts(): void
    {
        $app = $this->CreateApp();
        $views = [
            [new Users(), 'user_create_form'],
            [new UserRoles(), 'user_role_create_form'],
            [new OutboundEmailProfiles(), 'email_profile_create_form'],
        ];

        foreach ($views as [$view, $formId]) {
            $html = $view->Render($app);

            $this->assertStringContainsString('id="' . $formId . '"', $html);
            $this->assertStringContainsString('<h2-rich-table', $html);
            $this->assertStringContainsString('class="rich-table sortable-table"', $html);
        }
    }

    public function testAdminPanelPublishesNestedPageModulesAsExternalScripts(): void
    {
        $view = new AdminPanelView([
            'hydro2' => ['name' => 'Hydro2'],
            'hydro2/identity/users' => [
                'name' => 'Users',
                'view' => new Users(),
            ],
        ], 'hydro2/identity/users');

        $html = $view->Render($this->CreateApp());

        $this->assertStringContainsString('src="/h2_modules/Pivel/Hydro2/admin/Users.js"', $html);
        $this->assertStringContainsString('src="/h2_modules/Pivel/Hydro2/components/RichTable/RichTable.js"', $html);
        $this->assertStringNotContainsString('<script>', $html);
    }

    private function CreateApp(): Hydro2
    {
        $app = new Hydro2(sys_get_temp_dir(), sys_get_temp_dir());
        $app->RegisterSingleton(TwigTemplateRenderer::class, ITemplateRenderer::class);
        return $app;
    }
}
