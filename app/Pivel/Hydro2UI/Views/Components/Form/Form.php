<?php

namespace Pivel\Hydro2UI\Views\Components\Form;

use Pivel\Hydro2\Views\BaseView;

class Form extends BaseView
{

    public function __construct(
        protected string $Id,
        protected array $Fields,
    ) {
    }

    protected function GetTemplateData(): array
    {
        return [
            'Id' => $this->Id,
            'Fields' => $this->Fields,
        ];
    }
}