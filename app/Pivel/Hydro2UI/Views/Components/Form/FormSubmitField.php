<?php

namespace Pivel\Hydro2UI\Views\Components\Form;

class FormSubmitField extends FormField
{

    public function __construct(
        protected ?string $IdPrefix=null,
        protected ?string $Content=null,
    ) {
        $this->IdPrefix ??= bin2hex(random_bytes(16));
    }

    protected function GetTemplateData(): array
    {
        return [
            'IdPrefix' => $this->IdPrefix,
            'Content' => $this->Content,
        ];
    }
}