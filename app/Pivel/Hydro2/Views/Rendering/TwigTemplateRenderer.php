<?php

namespace Pivel\Hydro2\Views\Rendering;

use InvalidArgumentException;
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

    /**
     * @param string[] $templateDirectories
     */
    public function __construct(
        array $templateDirectories,
        ?string $cacheDirectory = null,
        bool $debug = false,
        string|bool $autoescape = 'html',
    ) {
        if (!class_exists(Environment::class)) {
            throw new RuntimeException('Twig is required to render Twig templates. Install twig/twig in the application.');
        }

        if ($templateDirectories === []) {
            throw new InvalidArgumentException('At least one template directory is required.');
        }

        $environmentKey = hash('sha256', serialize([
            $templateDirectories,
            $cacheDirectory,
            $debug,
            $autoescape,
        ]));
        if (!isset(self::$environments[$environmentKey])) {
            $loader = new FilesystemLoader($templateDirectories);
            self::$environments[$environmentKey] = new Environment($loader, [
                'autoescape' => $autoescape,
                'cache' => $cacheDirectory ?? false,
                'debug' => $debug,
                'strict_variables' => true,
            ]);
        }

        $this->environment = self::$environments[$environmentKey];
    }

    public function Render(string $template, array $data = []): string
    {
        return $this->environment->render($template, $data);
    }
}
