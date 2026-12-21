<?php

namespace Pivel\Hydro2\Views\Rendering;

use Closure;
use InvalidArgumentException;
use Pivel\Hydro2\Views\BaseView;
use RuntimeException;
use Twig\Markup;

final class TwigTemplateRenderContext
{
    /**
     * @var array<Closure|null>
     */
    private array $viewRenderers = [];

    public function Push(?Closure $viewRenderer): void
    {
        $this->viewRenderers[] = $viewRenderer;
    }

    public function Pop(): void
    {
        array_pop($this->viewRenderers);
    }

    /**
     * @param array<string, mixed> $arguments
     */
    public function RenderView(string|BaseView $view, array $arguments = []): Markup
    {
        $viewRenderer = end($this->viewRenderers);
        if (!$viewRenderer instanceof Closure) {
            throw new RuntimeException('render_view() is only available while rendering a Hydro2 view.');
        }

        if ($view instanceof BaseView && $arguments !== []) {
            throw new InvalidArgumentException('Constructor arguments cannot be passed when rendering a view instance.');
        }

        return new Markup($viewRenderer($view, $arguments), 'UTF-8');
    }
}
