<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\EnvironmentType;
use Pivel\Hydro2\Services\IConfigurationService;
use Pivel\Hydro2\Services\IEnvironmentService;
use Pivel\Hydro2Tidal\Services\Tidal\ITidalService;
use Pivel\Hydro2Tidal\Services\Tidal\TidalConfiguration;
use Pivel\Hydro2Tidal\Services\Tidal\TidalStatus;
use Pivel\Hydro2Tidal\Views\AdminPanel\Hydro2Configuration;
use Pivel\Hydro2\Views\Rendering\ITemplateRenderer;
use Pivel\Hydro2\Views\Rendering\TwigTemplateRenderer;

#[CoversClass(Hydro2Configuration::class)]
class Hydro2ConfigurationTest extends TestCase
{
    public function testRendersSettingsAndEscapesStoredValues(): void
    {
        $configurationService = $this->createStub(IConfigurationService::class);
        $configurationService->method('Get')->willReturnCallback(
            static fn (string $key, ?string $default = null): ?string => match ($key) {
                'logging.core.path' => '"><script>',
                default => $default,
            },
        );
        $environmentService = $this->createStub(IEnvironmentService::class);
        $environmentService->method('GetEnvironmentType')->willReturn(EnvironmentType::Staging);
        $tidalService = $this->createStub(ITidalService::class);
        $tidalService->method('GetStatus')->willReturn(TidalStatus::Running);
        $tidalService->method('IsRestartRequired')->willReturn(true);
        $app = new Hydro2(sys_get_temp_dir(), sys_get_temp_dir());
        $app->RegisterSingleton(TwigTemplateRenderer::class, ITemplateRenderer::class);
        $tidalConfiguration = new TidalConfiguration(
            app: $app,
            configurationService: $configurationService,
        );
        $view = new Hydro2Configuration(
            $app,
            $configurationService,
            $environmentService,
            $tidalConfiguration,
            $tidalService,
        );

        $html = $view->Render($app);

        $this->assertStringContainsString('id="tidal-restart-required"', $html);
        $this->assertStringContainsString('<option value="Staging" selected>Staging</option>', $html);
        $this->assertStringContainsString('value="&quot;&gt;&lt;script&gt;"', $html);
        $this->assertStringNotContainsString('value=""><script>"', $html);
        $this->assertStringContainsString('action="/api/hydro2/configuration/settings"', $html);
        $this->assertStringContainsString('data-tidal-action="start" disabled', $html);
        $this->assertStringContainsString('data-tidal-action="stop"', $html);
        $this->assertStringContainsString('data-tidal-action="restart"', $html);
    }
}
