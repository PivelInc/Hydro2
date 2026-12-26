<?php

namespace Pivel\Hydro2\Views\Rendering;

use Closure;

/**
 * Renders a template with data and optional nested-view rendering support.
 */
interface ITemplateRenderer
{
    /**
     * Renders the template at the supplied path.
     *
     * @param array<string, mixed> $data
     * @param string|bool $autoescape Twig-compatible autoescape mode.
     * @param ?Closure $viewRenderer Callback for rendering nested Hydro2 views.
     */
    public function Render(
        string $templatePath,
        array $data = [],
        string|bool $autoescape = 'html',
        ?Closure $viewRenderer = null,
    ): string;
}
