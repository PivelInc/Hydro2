<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Services\PackageManifestService;
use Pivel\Hydro2\Views\BaseView;
use Pivel\Hydro2\Views\BaseWebView;
use Pivel\Hydro2\Views\FallbackView;
use Pivel\Hydro2\Views\Rendering\ITemplateRenderer;
use Pivel\Hydro2\Views\Rendering\TwigTemplateRenderer;

#[CoversClass(BaseView::class)]
#[CoversClass(BaseWebView::class)]
#[CoversClass(FallbackView::class)]
class FallbackViewContractTest extends TestCase
{
    public function testRendersPackageVersionInWebShell(): void
    {
        $manifestService = $this->createStub(PackageManifestService::class);
        $manifestService->method('GetPackageManifest')->willReturn([
            'Pivel' => [
                'Hydro2' => [
                    'version' => '2.5.0',
                ],
            ],
        ]);

        $view = new FallbackView($manifestService);
        $html = $view->Render($this->CreateApp());

        $this->assertStringContainsString('<title>No packages loaded</title>', $html);
        $this->assertStringContainsString('<main>', $html);
        $this->assertStringContainsString('Version: 2.5.0', $html);
        $this->assertStringContainsString('<link rel="stylesheet" href="/assets/Pivel/Hydro2/hydro2-2.5.0.0.css" />', $html);
        $this->assertStringNotContainsString('<script', $html);
    }

    public function testEscapesTemplateDataInWebShell(): void
    {
        $manifestService = $this->createStub(PackageManifestService::class);
        $manifestService->method('GetPackageManifest')->willReturn([
            'Pivel' => [
                'Hydro2' => [
                    'version' => '<script>alert(1)</script>',
                ],
            ],
        ]);

        $view = new FallbackView($manifestService);
        $html = $view->Render($this->CreateApp());

        $this->assertStringContainsString('Version: &lt;script&gt;alert(1)&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('Version: <script>alert(1)</script>', $html);
    }

    private function CreateApp(): Hydro2
    {
        $app = new Hydro2(sys_get_temp_dir(), sys_get_temp_dir());
        $app->RegisterSingleton(TwigTemplateRenderer::class, ITemplateRenderer::class);
        return $app;
    }
}
