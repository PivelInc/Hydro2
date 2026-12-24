<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\EnvironmentType;
use Pivel\Hydro2\Services\IEnvironmentService;
use Pivel\Hydro2\Services\PackageManifestService;
use Pivel\Hydro2Admin\Views\AdminPanel\AdminPanelView;
use Pivel\Hydro2Admin\Views\AdminPanel\About;
use Pivel\Hydro2\Views\BaseAdminPanelViewPage;
use Pivel\Hydro2Admin\Views\AdminPanel\OutboundEmailProfiles;
use Pivel\Hydro2UI\Views\Components\RichTable\RichTable;
use Pivel\Hydro2Identity\Views\AdminPanel\UserRoles;
use Pivel\Hydro2Identity\Views\AdminPanel\Users;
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
        $this->assertStringContainsString('<aside class="master-nav', $html);
        $this->assertStringContainsString('<main class="master-content">', $html);
        $this->assertStringContainsString('aria-expanded="true"', $html);
        $this->assertStringContainsString('data-masterdetailtarget="hydro2/about"', $html);
        $this->assertStringContainsString('data-default-node="hydro2/about"', $html);
        $this->assertStringContainsString('class="page" data-page="hydro2/about"', $html);
        $this->assertStringNotContainsString('class="page active"', $html);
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

        $this->assertStringContainsString('name="password" type="password"', $views[2][0]->Render($app));
    }

    public function testAdminPanelPublishesNestedPageModulesAsExternalScripts(): void
    {
        $emailPage = new OutboundEmailProfiles();
        $rolesPage = new UserRoles();
        $usersPage = new Users();
        $view = new AdminPanelView([
            'hydro2' => ['name' => 'Hydro2'],
            'hydro2/config' => ['name' => 'Configuration'],
            'hydro2/config/email' => [
                'name' => 'Outbound Email Profiles',
                'view' => $emailPage,
            ],
            'hydro2/identity' => ['name' => 'Users & Security'],
            'hydro2/identity/roles' => [
                'name' => 'User Roles',
                'view' => $rolesPage,
            ],
            'hydro2/identity/users' => [
                'name' => 'Users',
                'view' => $usersPage,
            ],
        ], 'hydro2/identity/users');

        $html = $view->Render($this->CreateApp());
        preg_match_all('/<script[^>]+src="([^"]+)/', $html, $scriptMatches);

        $this->assertContains('/h2_modules/Pivel/Hydro2Admin/admin/OutboundEmailProfiles.js', $scriptMatches[1]);
        $this->assertContains('/h2_modules/Pivel/Hydro2Identity/admin/UserRoles.js', $scriptMatches[1]);
        $this->assertContains('/h2_modules/Pivel/Hydro2Identity/admin/Users.js', $scriptMatches[1]);
        $this->assertContains('/h2_modules/Pivel/Hydro2UI/components/Form/LabelledFormPasswordField.js', $scriptMatches[1]);
        $this->assertStringContainsString('src="/h2_modules/Pivel/Hydro2Admin/admin/OutboundEmailProfiles.js"', $html);
        $this->assertStringContainsString('src="/h2_modules/Pivel/Hydro2Identity/admin/UserRoles.js"', $html);
        $this->assertStringContainsString('src="/h2_modules/Pivel/Hydro2UI/components/Form/LabelledFormPasswordField.js"', $html);
        $this->assertStringContainsString('src="/h2_modules/Pivel/Hydro2Identity/admin/Users.js"', $html);
        $this->assertStringContainsString('src="/h2_modules/Pivel/Hydro2UI/components/RichTable/RichTable.js"', $html);
        $this->assertStringContainsString('href="/assets/Pivel/Hydro2UI/components/RichTable/RichTable.css"', $html);
        $this->assertStringContainsString('href="/assets/Pivel/Hydro2UI/components/SortableTable.css"', $html);
        $this->assertStringContainsString('href="/assets/Pivel/Hydro2UI/components/FormInputGroup.css"', $html);
        $this->assertStringContainsString('data-api-endpoint="/api/hydro2/identity/users"', $html);
        $this->assertStringContainsString('data-auto-load="false"', $html);
        $this->assertStringContainsString('type="search"', $html);
        $this->assertStringContainsString('type="submit" id="users_table_search_form_submit"', $html);
        $this->assertStringContainsString('<th class="context-header" scope="col">Actions</th>', $html);
        $tableStart = strpos($html, '<table class="sortable">', strpos($html, '<h2-rich-table id="users_table"'));
        $tableEnd = strpos($html, '</h2-rich-table>', strpos($html, '<h2-rich-table id="users_table"'));
        $this->assertNotFalse($tableStart);
        $this->assertNotFalse($tableEnd);
        $this->assertGreaterThan($tableStart, $tableEnd);
        $this->assertStringNotContainsString('<script>', $html);
    }

    private function CreateApp(): Hydro2
    {
        $app = new Hydro2(sys_get_temp_dir(), sys_get_temp_dir());
        $app->RegisterSingleton(TwigTemplateRenderer::class, ITemplateRenderer::class);
        return $app;
    }
}
