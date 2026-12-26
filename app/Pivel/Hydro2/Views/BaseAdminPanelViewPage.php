<?php

namespace Pivel\Hydro2\Views;

class BaseAdminPanelViewPage extends BaseView
{
    public function __construct(
        protected ?string $Content = null,
    ) {

    }

    protected function GetTemplateData(): array
    {
        return ['Content' => $this->Content];
    }
}