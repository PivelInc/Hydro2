<?php

namespace Pivel\Hydro2\Views\Rendering;

interface ITemplateRenderer
{
    /**
     * @param array<string, mixed> $data
     */
    public function Render(string $templatePath, array $data = [], string|bool $autoescape = 'html'): string;
}
