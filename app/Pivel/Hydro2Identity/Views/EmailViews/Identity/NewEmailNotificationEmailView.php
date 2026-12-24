<?php

namespace Pivel\Hydro2Identity\Views\EmailViews\Identity;

use Pivel\Hydro2Email\Views\EmailViews\BaseEmailView;

class NewEmailNotificationEmailView extends BaseEmailView
{
    protected string $Name;
    protected string $OldEmail;
    protected string $NewEmail;

    public function __construct(string $name, string $oldEmail, string $newEmail) {
        $this->Name = $name;
        $this->OldEmail = $oldEmail;
        $this->NewEmail = $newEmail;
        $this->Subject = 'Your email address has been updated';
    }

    protected function GetTemplateData(): array
    {
        return array_merge(parent::GetTemplateData(), [
            'Name' => $this->Name,
            'OldEmail' => $this->OldEmail,
            'NewEmail' => $this->NewEmail,
        ]);
    }
}