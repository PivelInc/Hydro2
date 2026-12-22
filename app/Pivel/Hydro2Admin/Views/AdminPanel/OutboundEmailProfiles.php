<?php

namespace Pivel\Hydro2Admin\Views\AdminPanel;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Views\BaseAdminPanelViewPage;

#[RequireScript('/h2_modules/Pivel/Hydro2Admin/admin/OutboundEmailProfiles.js')]
class OutboundEmailProfiles extends BaseAdminPanelViewPage
{
    public function __construct(
        protected ?string $Content = null,
    ) {
    }
}