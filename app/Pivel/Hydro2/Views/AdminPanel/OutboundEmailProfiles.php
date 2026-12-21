<?php

namespace Pivel\Hydro2\Views\AdminPanel;

use Pivel\Hydro2\Extensions\RequireScript;

#[RequireScript('/h2_modules/Pivel/Hydro2/admin/OutboundEmailProfiles.js')]
class OutboundEmailProfiles extends BaseAdminPanelViewPage
{
    public function __construct(
        protected ?string $Content = null,
    ) {
    }
}