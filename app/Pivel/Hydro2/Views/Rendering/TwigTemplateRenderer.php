<?php

namespace Pivel\Hydro2\Views\Rendering;

use Closure;
use RuntimeException;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

final class TwigTemplateRenderer implements ITemplateRenderer
{
    /**
     * @var array<string, Environment>
     */
    private static array $environments = [];

    /**
     * @var array<string, TwigTemplateRenderContext>
     */
    private static array $contexts = [];

    private Environment $environment;
    private TwigTemplateRenderContext $renderContext;

    public function Render(
        string $templatePath,
        array $data = [],
        string|bool $autoescape = 'html',
        ?Closure $viewRenderer = null,
    ): string
    {
        $templateDirectory = dirname($templatePath);
        $template = basename($templatePath);
        $coreTemplateDirectory = dirname(__DIR__);
        if (!class_exists(Environment::class)) {
            throw new RuntimeException('Twig is required to render Twig templates. Install twig/twig in the application.');
        }

        $environmentKey = hash('sha256', serialize([
            $templateDirectory,
            $coreTemplateDirectory,
            $autoescape,
        ]));
        if (!isset(self::$environments[$environmentKey])) {
            $loader = new FilesystemLoader([$templateDirectory, $coreTemplateDirectory]);
            $environment = new Environment($loader, [
                'autoescape' => $autoescape,
                'cache' => false,
                'debug' => false,
                'strict_variables' => true,
            ]);
            self::$contexts[$environmentKey] = new TwigTemplateRenderContext();
            $renderContext = self::$contexts[$environmentKey];
            $environment->addFunction(new TwigFunction(
                'render_view',
                static fn(string|\Pivel\Hydro2\Views\BaseView $view, array $arguments = []) => $renderContext->RenderView($view, $arguments),
                ['is_safe' => ['html']],
            ));
            self::$environments[$environmentKey] = $environment;
        }

        $this->environment = self::$environments[$environmentKey];
        $this->renderContext = self::$contexts[$environmentKey];
        $this->renderContext->Push($viewRenderer);
        try {
            return $this->environment->render($template, $data);
        } finally {
            $this->renderContext->Pop();
        }
    }
}
