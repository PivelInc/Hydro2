<?php

namespace Pivel\Hydro2\Views\EmailViews;

use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Views\BaseView;
use Pivel\Hydro2\Views\Rendering\ITemplateRenderer;
use RuntimeException;

class BaseEmailView extends BaseView
{
    protected ?string $Subject = null;

    public function Render(Hydro2 $app, bool $isOuter=true) : string {
        $templatePath = str_replace('.php', '.emailtemplate.html.twig', (new \ReflectionClass($this))->getFileName());
        $renderer = $app->ResolveDependency(ITemplateRenderer::class);
        if (!$renderer instanceof ITemplateRenderer) {
            throw new RuntimeException('No template renderer is registered for Twig email views.');
        }
        return $renderer->Render($templatePath, $this->GetTemplateData());
    }

    public function RenderPlaintext(Hydro2 $app) : string {
        $templatePath = str_replace('.php', '.emailtemplate.txt.twig', (new \ReflectionClass($this))->getFileName());
        $renderer = $app->ResolveDependency(ITemplateRenderer::class);
        if (!$renderer instanceof ITemplateRenderer) {
            throw new RuntimeException('No template renderer is registered for Twig email views.');
        }
        return $renderer->Render($templatePath, $this->GetTemplateData(), autoescape: false);
    }

    public function GetSubject() : ?string {
        return $this->Subject;
    }

    /**
     * @return array<string, mixed>
     */
    protected function GetTemplateData(): array
    {
        return ['Subject' => $this->Subject];
    }
}
