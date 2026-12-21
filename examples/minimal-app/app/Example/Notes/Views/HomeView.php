<?php

namespace Example\Notes\Views;

use Pivel\Hydro2\Views\BaseView;

class HomeView extends BaseView
{
    protected string $Title = 'Hydro2 minimal app';
    protected string $Message;

    public function __construct(string $message)
    {
        $this->Message = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
