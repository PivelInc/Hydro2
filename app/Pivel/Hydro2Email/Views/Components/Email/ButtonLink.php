<?php

namespace Pivel\Hydro2Email\Views\Components\Email;

use Pivel\Hydro2\Views\BaseView;

class ButtonLink extends BaseView
{
    public function __construct(
        protected string $Url,
        protected string $Content,
        protected ?string $Color="#0000ff",
        protected ?string $TextColor="#ffffff",
    ) {
    }

    protected function GetTemplateData(): array
    {
        return array_merge(parent::GetTemplateData(), [
            'Url' => $this->Url,
            'Content' => $this->Content,
            'Color' => $this->Color,
            'TextColor' => $this->TextColor,
        ]);
    }
}