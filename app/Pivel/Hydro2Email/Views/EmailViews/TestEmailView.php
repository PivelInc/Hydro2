<?php

namespace Pivel\Hydro2Email\Views\EmailViews;

class TestEmailView extends BaseEmailView
{
    protected string $ProfileKey;

    public function __construct(string $profileKey) {
        $this->ProfileKey = $profileKey;
        $this->Subject = 'Email test';
    }

    protected function GetTemplateData(): array
    {
        return array_merge(parent::GetTemplateData(), ['ProfileKey' => $this->ProfileKey]);
    }
}