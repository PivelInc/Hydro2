<?php

namespace Pivel\Hydro2Identity\Views\Components\Identity;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Extensions\RequireStyle;
use Pivel\Hydro2UI\Views\Components\MultiPageCard;

#[RequireScript('/h2_modules/Pivel/Hydro2Identity/components/Identity/LoginCard.js')]
#[RequireStyle('/assets/Pivel/Hydro2Identity/components/Identity/LoginCard.css')]
class LoginCard extends MultiPageCard
{
    protected string $LoginFormId;
    protected string $ChangePasswordFormId;
    protected string $ResetPasswordFormId;

    public function __construct(
        protected ?string $Id,
        protected string $DefaultPage = '',
    ) {
        $this->LoginFormId = $Id . '_loginform';
        $this->ChangePasswordFormId = $Id . '_changepasswordform';
        $this->ResetPasswordFormId = $Id . '_requestresetpasswordform';
    }

    protected function GetTemplateData(): array
    {
        return [
            'Id' => $this->Id,
            'DefaultPage' => $this->DefaultPage,
            'LoginFormId' => $this->LoginFormId,
            'ChangePasswordFormId' => $this->ChangePasswordFormId,
            'ResetPasswordFormId' => $this->ResetPasswordFormId,
        ];
    }
}