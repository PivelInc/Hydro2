<?php

namespace Pivel\Hydro2Identity\Views\Identity;

use Pivel\Hydro2\Extensions\RequireStyle;
use Pivel\Hydro2\Views\BaseWebView;

#[RequireStyle('/assets/Pivel/Hydro2Identity/identity/IdentityPages.css')]
class LoginView extends BaseWebView
{
    public function __construct(
        public string $DefaultPage='',
    ) {
    }

    protected function GetTemplateData(): array
    {
        return array_merge(parent::GetTemplateData(), [
            'DefaultPage' => $this->DefaultPage,
        ]);
    }
}