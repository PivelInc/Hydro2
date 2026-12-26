<?php

namespace Pivel\Hydro2Identity\Views\AdminPanel;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Views\BaseAdminPanelViewPage;

#[RequireScript('/h2_modules/Pivel/Hydro2Identity/admin/Users.js')]
class Users extends BaseAdminPanelViewPage
{
    public function __construct(
        protected ?string $Content = null,
    ) {
    }
}