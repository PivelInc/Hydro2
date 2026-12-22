<?php

namespace Pivel\Hydro2Identity\Views\EmailViews\Identity;

use Pivel\Hydro2Email\Views\EmailViews\BaseEmailView;

class PasswordResetEmailView extends BaseEmailView
{
    protected string $ResetUrl;
    protected string $Name;
    protected string $ValidForString;

    public function __construct(string $resetUrl, string $name, int $validForMinutes) {
        $this->ResetUrl = $resetUrl;
        $this->Name = $name;
        $this->ValidForString = $validForMinutes.' minute'.($validForMinutes===1?'':'s');
        $this->Subject = 'Finish resetting your password';
    }

    protected function GetTemplateData(): array
    {
        return array_merge(parent::GetTemplateData(), [
            'ResetUrl' => $this->ResetUrl,
            'Name' => $this->Name,
            'ValidForString' => $this->ValidForString,
        ]);
    }
}