<?php

namespace Pivel\Hydro2UI\Views\Components\Form;

use Pivel\Hydro2\Extensions\RequireScript;

#[RequireScript('/h2_modules/Pivel/Hydro2UI/components/Form/LabelledFormPasswordField.js')]
class LabelledFormPasswordField extends LabelledFormField
{

    public function __construct(
        protected ?string $Input=null,
        protected ?string $Name=null,
        protected ?string $IdPrefix=null,
        protected ?string $AutoComplete=null,
        protected ?string $Title=null,
        protected ?string $Label=null,
        protected ?string $Placeholder=null,
    ) {
        $this->IdPrefix ??= bin2hex(random_bytes(16));
    }

    protected function GetTemplateData(): array
    {
        return [
            'Name' => $this->Name,
            'IdPrefix' => $this->IdPrefix,
            'AutoComplete' => $this->AutoComplete,
            'Title' => $this->Title,
            'Label' => $this->Label,
            'Placeholder' => $this->Placeholder,
        ];
    }
}