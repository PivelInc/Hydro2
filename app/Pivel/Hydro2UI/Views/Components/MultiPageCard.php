<?php

namespace Pivel\Hydro2UI\Views\Components;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Extensions\RequireStyle;
use Pivel\Hydro2\Views\BaseView;

#[RequireScript('/h2_modules/Pivel/Hydro2UI/components/MultiPageCard.js')]
#[RequireStyle('/assets/Pivel/Hydro2UI/components/MultiPageCard.css')]
class MultiPageCard extends BaseView
{
    public function __construct(
        protected ?string $Id=null,
        protected ?array $Pages=null,
    ) {
        $this->Id ??= bin2hex(random_bytes(16));
    }

    protected function GetTemplateData(): array
    {
        return [
            'Id' => $this->Id,
            'Pages' => array_map(
                static fn (mixed $page): array => $page instanceof BaseView
                    ? ['view' => $page, 'html' => null]
                    : ['view' => null, 'html' => (string) $page],
                $this->Pages ?? [],
            ),
        ];
    }
}