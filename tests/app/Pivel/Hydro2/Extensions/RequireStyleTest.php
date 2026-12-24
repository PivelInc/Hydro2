<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Extensions\RequireStyle;

#[CoversClass(RequireStyle::class)]
class RequireStyleTest extends TestCase
{
    public function testConstructor()
    {
        $result = new RequireStyle('/assets/Example/Package/main.css');

        $this->assertInstanceOf(RequireStyle::class, $result);
        $this->assertSame('/assets/Example/Package/main.css', $result->Path);
    }
}