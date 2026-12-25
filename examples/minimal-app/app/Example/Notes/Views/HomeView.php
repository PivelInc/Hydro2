<?php

namespace Example\Notes\Views;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Views\BaseWebView;

#[RequireScript('/h2_modules/Pivel/Hydro2/dom.js')]
class HomeView extends BaseWebView
{
    protected string $Message;

    public function __construct(string $message)
    {
        parent::__construct(Title: 'Hydro2 minimal app');
        $this->Message = $message;
    }

    protected function GetTemplateData(): array
    {
        return [
            'Title' => $this->Title,
            'Message' => $this->Message,
        ];
    }
}
