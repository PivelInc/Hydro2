<?php

namespace Pivel\Hydro2Identity\Views\Components\Identity;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Extensions\RequireStyle;
use Pivel\Hydro2UI\Views\Components\MultiPageCard;

#[RequireScript('/h2_modules/Pivel/Hydro2Identity/components/Identity/ResetPasswordCard.js')]
#[RequireStyle('/assets/Pivel/Hydro2Identity/components/Identity/ResetPasswordCard.css')]
class ResetPasswordCard extends MultiPageCard
{
    protected string $ResetPasswordFormId;

    public function __construct(
        protected ?string $Id,
        protected ?string $Heading=null,
        protected ?string $Text=null,
        protected bool $ShowPasswordForm=true,
        protected ?string $ResetToken=null,
        protected ?string $UserId=null,
    ) {
        $this->ResetPasswordFormId = $Id . '_resetpasswordform';
    }

    protected function GetTemplateData(): array
    {
        return [
            'Id' => $this->Id,
            'Heading' => $this->Heading,
            'Text' => $this->Text,
            'ShowPasswordForm' => $this->ShowPasswordForm,
            'ResetToken' => $this->ResetToken,
            'UserId' => $this->UserId,
            'ResetPasswordFormId' => $this->ResetPasswordFormId,
        ];
    }
}