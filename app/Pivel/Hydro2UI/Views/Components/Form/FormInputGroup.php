<?php

namespace Pivel\Hydro2UI\Views\Components\Form;

use Pivel\Hydro2\Extensions\RequireStyle;
use Pivel\Hydro2\Views\BaseView;

#[RequireStyle('/assets/Pivel/Hydro2UI/components/FormInputGroup.css')]
class FormInputGroup extends BaseView
{

    public function __construct(
        protected ?array $Inputs=null,
    ) {
    }

    protected function GetTemplateData(): array
    {
        return ['Inputs' => $this->Inputs ?? []];
    }
}