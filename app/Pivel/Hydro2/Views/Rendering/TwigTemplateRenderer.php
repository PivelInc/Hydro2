<?php

namespace Pivel\Hydro2\Views\Rendering;

use InvalidArgumentException;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;

final class TwigTemplateRenderer implements ITemplateRenderer
{
    private Environment $environment;

    /**
     * @param string[] $templateDirectories
     */
    public function __construct(
        array $templateDirectories,
        ?string $cacheDirectory = null,
        bool $debug = false,
    ) {
        if ($templateDirectories === []) {
            throw new InvalidArgumentException('At least one template directory is required.');
        }

        $loader = new FilesystemLoader($templateDirectories);
        $this->environment = new Environment($loader, [
            'autoescape' => 'html',
            'cache' => $cacheDirectory ?? false,
            'debug' => $debug,
            'strict_variables' => true,
        ]);
    }

    public function Render(string $template, array $data = []): string
    {
        return $this->environment->render($template, $data);
    }
}
