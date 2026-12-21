<?php

namespace Tests;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Views\Rendering\TwigTemplateRenderer;
use Twig\Error\LoaderError;

#[CoversClass(TwigTemplateRenderer::class)]
class TwigTemplateRendererTest extends TestCase
{
    private string $templateDirectory;

    protected function setUp(): void
    {
        $this->templateDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'hydro2-twig-' . bin2hex(random_bytes(8));
        mkdir($this->templateDirectory);
        file_put_contents($this->templateDirectory . DIRECTORY_SEPARATOR . 'example.twig', '<p>{{ value }}</p>');
    }

    protected function tearDown(): void
    {
        foreach (glob($this->templateDirectory . DIRECTORY_SEPARATOR . '*') ?: [] as $file) {
            unlink($file);
        }
        rmdir($this->templateDirectory);
    }

    public function testRendersTemplatesWithHtmlEscaping(): void
    {
        $renderer = new TwigTemplateRenderer([$this->templateDirectory]);

        $this->assertSame('<p>&lt;script&gt;alert(1)&lt;/script&gt;</p>', $renderer->Render('example.twig', [
            'value' => '<script>alert(1)</script>',
        ]));
    }

    public function testMissingTemplateFailsExplicitly(): void
    {
        $renderer = new TwigTemplateRenderer([$this->templateDirectory]);

        $this->expectException(LoaderError::class);
        $renderer->Render('missing.twig');
    }

    public function testRequiresAtLeastOneTemplateDirectory(): void
    {
        $this->expectException(InvalidArgumentException::class);
        new TwigTemplateRenderer([]);
    }
}
