<?php

namespace Pivel\Hydro2\Views\Rendering;

use Closure;

interface ITemplateRenderer
{
    /**
     * @param array<string, mixed> $data
     */
    public function Render(
        string $templatePath,
        array $data = [],
        string|bool $autoescape = 'html',
        ?Closure $viewRenderer = null,
    ): string;
}
