<?php

namespace Pivel\Hydro2Admin\Views\AdminPanel;

use Pivel\Hydro2\Views\BaseAdminPanelViewPage;

class PersistenceProfiles extends BaseAdminPanelViewPage
{
    public function __construct(
        protected ?string $Content = null,
    ) {
    }
}