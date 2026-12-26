<?php

namespace Pivel\Hydro2Identity\Views\EmailViews\Identity;

use Pivel\Hydro2Email\Views\EmailViews\BaseEmailView;

class NewUserVerificationEmailView extends BaseEmailView
{
    protected string $VerifyUrl;
    protected string $Name;

    public function __construct(string $verifyUrl, string $name) {
        $this->VerifyUrl = $verifyUrl;
        $this->Name = $name;
        $this->Subject = 'Please verify your email address';
    }

    protected function GetTemplateData(): array
    {
        return array_merge(parent::GetTemplateData(), [
            'VerifyUrl' => $this->VerifyUrl,
            'Name' => $this->Name,
        ]);
    }
}