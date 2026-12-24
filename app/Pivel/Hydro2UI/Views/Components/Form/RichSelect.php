<?php

namespace Pivel\Hydro2UI\Views\Components\Form;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Extensions\RequireStyle;

#[RequireStyle('/assets/Pivel/Hydro2UI/components/Form/RichSelect.css')]
#[RequireScript('/h2_modules/Pivel/Hydro2UI/components/Form/RichSelect.js')]
class RichSelect extends FormField
{

    public function __construct(
        protected ?string $Input=null,
        protected ?string $Name=null,
        protected ?string $IdPrefix=null,
        protected ?string $Title=null,
        protected ?string $Label=null,
        protected bool $Multiple=false,
    ) {
        $this->IdPrefix ??= bin2hex(random_bytes(16));
    }

    protected function GetTemplateData(): array
    {
        return [
            'Name' => $this->Name,
            'IdPrefix' => $this->IdPrefix,
            'Title' => $this->Title,
            'Label' => $this->Label,
            'Multiple' => $this->Multiple,
        ];
    }
}