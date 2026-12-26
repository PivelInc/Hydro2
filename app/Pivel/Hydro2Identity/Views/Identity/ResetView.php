<?php

namespace Pivel\Hydro2Identity\Views\Identity;

use Pivel\Hydro2\Extensions\RequireStyle;
use Pivel\Hydro2Identity\Models\Identity\PasswordResetToken;
use Pivel\Hydro2\Views\BaseWebView;

#[RequireStyle('/assets/Pivel/Hydro2Identity/identity/IdentityPages.css')]
class ResetView extends BaseWebView
{
    protected string $PasswordResetToken = '';
    protected string $UserId = '';

    public function __construct(
        protected bool $IsValid,
    ) {
        $this->SetIsValid($this->IsValid);
    }

    public function SetPasswordResetToken(PasswordResetToken $token) {
        $this->PasswordResetToken = $token->ResetToken;
    }

    public function SetIsValid(bool $IsValid) {
        $this->IsValid = $IsValid;
    }

    public function SetUserId(string $Id) {
        $this->UserId = $Id;
    }

    protected function GetTemplateData(): array
    {
        return array_merge(parent::GetTemplateData(), [
            'IsValid' => $this->IsValid,
            'PasswordResetToken' => $this->PasswordResetToken,
            'UserId' => $this->UserId,
        ]);
    }
}