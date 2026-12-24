<?php

namespace Pivel\Hydro2UI\Views\Components\MasterDetail;

use Pivel\Hydro2\Views\BaseView;

class MasterDetailViewPage extends BaseView
{
    public function __construct(
        protected string $Key,
        protected BaseView $Content,
    ) {

    }

    protected function GetTemplateData(): array
    {
        return [
            'Key' => $this->Key,
            'Content' => $this->Content,
        ];
    }
}