<?php

namespace Pivel\Hydro2UI\Views\Components\RichTable;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Extensions\RequireStyle;
use Pivel\Hydro2\Views\BaseWebView;
use Pivel\Hydro2UI\Views\Components\SortableTable;

#[RequireScript('/h2_modules/Pivel/Hydro2UI/components/RichTable/RichTable.js')]
#[RequireStyle('/assets/Pivel/Hydro2UI/components/RichTable/RichTable.css')]
class RichTable extends SortableTable
{
    protected string $SearchFormId = '';
    protected bool $HasControls = false;
    protected bool $HasContextMenu = false;

    public function __construct(
        protected string $Id,
        protected array $Headers,
        protected bool $IsSearchEnabled = false,
        protected bool $IsFilterEnabled = false,
        protected bool $IsCreateEnabled = false,
        protected bool $IsDetailEnabled = false,
        protected bool $IsEditEnabled = false,
        protected bool $IsDeleteEnabled = false,
        protected BaseWebView|string|null $DetailOverlay = null,
        protected BaseWebView|string|null $EditOverlay = null,
        protected BaseWebView|string|null $CreateOverlay = null,
        protected string $ApiEndpoint = '',
        protected string $IdKey = 'id',
        protected bool $AutoLoad = true,
    ) {
        $this->SearchFormId = $Id . '_search_form';
        $this->HasControls = $IsSearchEnabled || $IsFilterEnabled || $IsCreateEnabled;
        $this->HasContextMenu = $IsDetailEnabled || $IsEditEnabled || $IsDeleteEnabled;
    }

    protected function GetTemplateData(): array
    {
        return [
            'Id' => $this->Id,
            'Headers' => $this->Headers,
            'IsSearchEnabled' => $this->IsSearchEnabled,
            'IsFilterEnabled' => $this->IsFilterEnabled,
            'IsCreateEnabled' => $this->IsCreateEnabled,
            'IsDetailEnabled' => $this->IsDetailEnabled,
            'IsEditEnabled' => $this->IsEditEnabled,
            'IsDeleteEnabled' => $this->IsDeleteEnabled,
            'SearchFormId' => $this->SearchFormId,
            'HasControls' => $this->HasControls,
            'HasContextMenu' => $this->HasContextMenu,
            'DetailOverlay' => $this->GetOverlayData($this->DetailOverlay),
            'EditOverlay' => $this->GetOverlayData($this->EditOverlay),
            'CreateOverlay' => $this->GetOverlayData($this->CreateOverlay),
            'ApiEndpoint' => $this->ApiEndpoint,
            'IdKey' => $this->IdKey,
            'AutoLoad' => $this->AutoLoad,
        ];
    }

    private function GetOverlayData(BaseWebView|string|null $overlay): ?array
    {
        if ($overlay instanceof BaseWebView) {
            return ['view' => $overlay, 'html' => null];
        }

        return $overlay === null ? null : ['view' => null, 'html' => $overlay];
    }
}