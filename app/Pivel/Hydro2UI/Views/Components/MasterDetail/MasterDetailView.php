<?php

namespace Pivel\Hydro2UI\Views\Components\MasterDetail;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Extensions\RequireStyle;
use Pivel\Hydro2\Views\BaseView;

#[RequireScript('/h2_modules/Pivel/Hydro2UI/components/MasterDetail/MasterDetailView.js')]
#[RequireStyle('/assets/Pivel/Hydro2UI/components/MasterDetail/MasterDetailView.css')]
class MasterDetailView extends BaseView
{
    /** @var MasterDetailNavList */
    protected MasterDetailNavList $NavList;

    public function __construct(
        protected string $Id,
        protected string $Title,
        protected array $NavTree,
        protected array $ContentPages,
        protected bool $IsCollapsed = false,
        protected string $BaseEndpoint = '',
        protected string $DefaultNode = '',
    ) {
        $this->NavList = new MasterDetailNavList($NavTree);
    }

    protected function GetTemplateData(): array
    {
        return [
            'Id' => $this->Id,
            'Title' => $this->Title,
            'NavList' => $this->NavList,
            'ContentPages' => $this->ContentPages,
            'IsCollapsed' => $this->IsCollapsed,
            'BaseEndpoint' => $this->BaseEndpoint,
            'DefaultNode' => $this->DefaultNode,
        ];
    }
}