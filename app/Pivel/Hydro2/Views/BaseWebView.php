<?php

namespace Pivel\Hydro2\Views;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Extensions\RequireStyle;
use Pivel\Hydro2\Hydro2;
use ReflectionClass;

#[RequireStyle('/assets/Pivel/Hydro2/hydro2-2.4.0.0.css')]
class BaseWebView extends BaseView
{
    protected string $Scripts = '';
    protected string $Styles = '';

    /**
     * @var array<string, RequireScript>
     */
    protected array $RequiredScripts = [];

    /**
     * @var array<string, RequireStyle>
     */
    protected array $RequiredStyles = [];

    public function __construct(
        protected ?string $Head=null,
        protected ?string $Title=null,
        protected ?string $Body=null,
    )
    {
        
    }

    protected function GetTemplateData(): array
    {
        return [
            'Head' => $this->Head ?? null,
            'Title' => $this->Title ?? null,
            'Body' => $this->Body ?? null,
        ];
    }

    public function Render(Hydro2 $app, bool $isOuter = true): string
    {
        if ($isOuter) {
            BaseView::ClearRenderedViewClasses();
        }

        $renderedContent = parent::Render($app, isOuter:false);
        if (!$isOuter) {
            return $renderedContent;
        }

        $this->RequiredScripts = [];
        $this->RequiredStyles = [];
        foreach (BaseView::GetRenderedViewClasses() as $className) {
            $rc = new ReflectionClass($className);
            foreach ($rc->getAttributes(RequireScript::class) as $attribute) {
                $script = $attribute->newInstance();
                $this->RequiredScripts[$script->Path] = $script;
            }
            foreach ($rc->getAttributes(RequireStyle::class) as $attribute) {
                $style = $attribute->newInstance();
                $this->RequiredStyles[$style->Path] = $style;
            }
        }

        $this->Scripts = '';
        $this->Styles = '';
        foreach ($this->RequiredScripts as $script) {
            $path = htmlspecialchars($script->Path, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $this->Scripts .= "<script type=\"module\" src=\"{$path}\"></script>\n";
        }

        foreach ($this->RequiredStyles as $style) {
            $path = htmlspecialchars($style->Path, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $this->Styles .= "<link rel=\"stylesheet\" href=\"{$path}\" />\n";
        }

        $renderedContent = str_replace('{!Scripts!}', $this->Scripts, $renderedContent);
        $renderedContent = str_replace('{!Styles!}', $this->Styles, $renderedContent);

        return $renderedContent;
    }
}