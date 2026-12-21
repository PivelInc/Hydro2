<?php

namespace Pivel\Hydro2\Views\Rendering;

use RuntimeException;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class TwigTemplateRenderer implements ITemplateRenderer
{
    /**
     * @var array<string, Environment>
     */
    private static array $environments = [];

    private Environment $environment;

    public function Render(string $templatePath, array $data = [], string|bool $autoescape = 'html'): string
    {
        $templateDirectory = dirname($templatePath);
        $template = basename($templatePath);
        if (!class_exists(Environment::class)) {
            throw new RuntimeException('Twig is required to render Twig templates. Install twig/twig in the application.');
        }

        $environmentKey = hash('sha256', serialize([
            $templateDirectory,
            $autoescape,
        ]));
        if (!isset(self::$environments[$environmentKey])) {
            $loader = new FilesystemLoader($templateDirectory);
            self::$environments[$environmentKey] = new Environment($loader, [
                'autoescape' => $autoescape,
                'cache' => false,
                'debug' => false,
                'strict_variables' => true,
            ]);
        }

        $this->environment = self::$environments[$environmentKey];
        return $this->environment->render($template, $data);
    }
}
