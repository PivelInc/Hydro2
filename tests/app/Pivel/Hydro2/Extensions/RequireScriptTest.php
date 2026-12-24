<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Extensions\RequireScript;

#[CoversClass(RequireScript::class)]
class RequireScriptTest extends TestCase
{
    public function testConstructor()
    {
        $result = new RequireScript('/h2_modules/Example/Package/main.js');

        $this->assertInstanceOf(RequireScript::class, $result);
        $this->assertSame('/h2_modules/Example/Package/main.js', $result->Path);
    }
}