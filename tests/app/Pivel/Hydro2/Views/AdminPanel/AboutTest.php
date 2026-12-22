<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\EnvironmentType;
use Pivel\Hydro2\Services\IEnvironmentService;
use Pivel\Hydro2\Services\PackageManifestService;
use Pivel\Hydro2Admin\Views\AdminPanel\About;
use Pivel\Hydro2\Views\Rendering\ITemplateRenderer;
use Pivel\Hydro2\Views\Rendering\TwigTemplateRenderer;

#[CoversClass(About::class)]
class AboutTest extends TestCase
{
    public function testRendersPackagesWithoutAuthorWebsitesWithoutWarnings(): void
    {
        $manifestService = $this->createStub(PackageManifestService::class);
        $manifestService->method('GetPackageManifest')->willReturn([
            'Pivel' => [
                'Hydro2' => [
                    'author' => ['website' => 'https://example.test'],
                    'version' => '2.4.0',
                    'release_date' => '2026-09-11',
                    'vendor' => 'Pivel',
                    'name' => 'Hydro2',
                    'description' => 'Hydro2 Core framework',
                ],
                'Hydro2MySql' => [
                    'version' => '1.0.0',
                    'vendor' => 'Pivel',
                    'name' => 'Hydro2MySql',
                    'description' => 'Optional MySQL persistence provider',
                ],
            ],
        ]);
        $manifestService->method('GetPackageDiagnostics')->willReturn([
            [
                'vendor' => 'Pivel',
                'name' => 'UnavailableAddon',
                'version' => '1.0.0',
                'description' => 'Requires an unavailable package',
                'errors' => ['Requires Pivel/Missing 2.0.0 or newer.'],
            ],
        ]);
        $environmentService = $this->createStub(IEnvironmentService::class);
        $environmentService->method('GetEnvironmentType')->willReturn(EnvironmentType::Production);

        $hadServerSoftware = array_key_exists('SERVER_SOFTWARE', $_SERVER);
        $originalServerSoftware = $_SERVER['SERVER_SOFTWARE'] ?? null;
        $_SERVER['SERVER_SOFTWARE'] = 'PHPUnit';

        try {
            $view = new About($manifestService, $environmentService);
            $app = new Hydro2(sys_get_temp_dir(), sys_get_temp_dir());
            $app->RegisterSingleton(TwigTemplateRenderer::class, ITemplateRenderer::class);
            $html = $view->Render($app);
        } finally {
            if ($hadServerSoftware) {
                $_SERVER['SERVER_SOFTWARE'] = $originalServerSoftware;
            } else {
                unset($_SERVER['SERVER_SOFTWARE']);
            }
        }

        $this->assertStringContainsString('<a href="https://example.test" title="Hydro2">Hydro2</a>', $html);
        $this->assertStringContainsString('Hydro2MySql', $html);
        $this->assertStringContainsString('UnavailableAddon', $html);
        $this->assertStringContainsString('Unavailable', $html);
        $this->assertStringContainsString('Requires Pivel/Missing 2.0.0 or newer.', $html);
        $this->assertStringNotContainsString('href="" title="Hydro2MySql"', $html);
    }
}
