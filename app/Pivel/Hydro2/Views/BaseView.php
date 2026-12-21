<?php

namespace Pivel\Hydro2\Views;

use InvalidArgumentException;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Views\Rendering\ITemplateRenderer;
use ReflectionClass;
use RuntimeException;

class BaseView
{
    protected array $viewClassesUsed = [];

    public function Render(Hydro2 $app, bool $isOuter = true): string
    {
        $reflection = new ReflectionClass($this);
        $this->viewClassesUsed = [];
        $className = $reflection->getName();
        while ($className !== false) {
            $this->viewClassesUsed[] = $className;
            $className = get_parent_class($className);
        }
        $this->viewClassesUsed = array_reverse($this->viewClassesUsed);

        $templatePath = str_replace('.php', '.template.twig', $reflection->getFileName());
        if (!file_exists($templatePath)) {
            throw new RuntimeException("Twig template '{$templatePath}' was not found.");
        }

        $renderer = $app->ResolveDependency(ITemplateRenderer::class);
        if (!$renderer instanceof ITemplateRenderer) {
            throw new RuntimeException('No template renderer is registered for Twig views.');
        }

        return $renderer->Render(
            $templatePath,
            $this->GetTemplateData(),
            viewRenderer: function (string|BaseView $view, array $arguments) use ($app): string {
                if (is_string($view)) {
                    $class = $view;
                    $view = $app->ResolveDependency($class, $arguments);
                    if (!$view instanceof BaseView) {
                        throw new InvalidArgumentException("Twig view component '{$class}' must extend BaseView.");
                    }
                }

                $rendered = $view->Render($app, isOuter: false);
                $this->viewClassesUsed = array_merge($this->viewClassesUsed, $view->GetViewClassesUsed());

                return $rendered;
            },
        );
    }

    /**
     * @return array<string, mixed>
     */
    protected function GetTemplateData(): array
    {
        return [];
    }

    public function GetViewClassesUsed(): array
    {
        return array_unique($this->viewClassesUsed);
    }
}
