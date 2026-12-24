<?php

namespace Pivel\Hydro2UI\Views\Components;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Extensions\RequireStyle;
use Pivel\Hydro2\Views\BaseView;

#[RequireScript('/h2_modules/Pivel/Hydro2UI/components/SortableTable.js')]
#[RequireStyle('/assets/Pivel/Hydro2UI/components/SortableTable.css')]
class SortableTable extends BaseView
{
    public function __construct(
        protected string $Id,
        protected array $Headers,
        protected string $ApiEndpoint = '',
        protected bool $AutoLoad = true,
    ) {
        
    }

    protected function GetTemplateData(): array
    {
        return [
            'Id' => $this->Id,
            'Headers' => $this->Headers,
            'ApiEndpoint' => $this->ApiEndpoint,
            'AutoLoad' => $this->AutoLoad,
        ];
    }
}