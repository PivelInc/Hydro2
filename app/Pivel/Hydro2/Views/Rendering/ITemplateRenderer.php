<?php

namespace Pivel\Hydro2\Views\Rendering;

interface ITemplateRenderer
{
    /**
     * @param array<string, mixed> $data
     */
    public function Render(string $template, array $data = []): string;
}
