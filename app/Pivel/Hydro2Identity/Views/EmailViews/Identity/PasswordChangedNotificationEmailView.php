<?php

namespace Pivel\Hydro2Identity\Views\EmailViews\Identity;

use Pivel\Hydro2Email\Views\EmailViews\BaseEmailView;

class PasswordChangedNotificationEmailView extends BaseEmailView
{
    protected string $Name;

    public function __construct(string $name) {
        $this->Name = $name;
        $this->Subject = 'Your password was changed';
    }

    protected function GetTemplateData(): array
    {
        return array_merge(parent::GetTemplateData(), ['Name' => $this->Name]);
    }
}