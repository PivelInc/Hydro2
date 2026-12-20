<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;

#[CoversClass(Hydro2::class)]
class Hydro2Test extends TestCase
{
    public function testHydro2BuilderShouldReturnHydro2Instance()
    {
        $result = Hydro2::CreateHydro2App();
        $this->assertInstanceOf(Hydro2::class, $result);
    }

    public function testRegisterTransientToHydro2InstanceThenInstantiate()
    {
        $result = Hydro2::CreateHydro2App();
        $result->RegisterTransient(MockTransientClass::class);
        $resolvedDependency = $result->ResolveDependency(MockTransientClass::class, [1]);
        $anotherResolvedDependency = $result->ResolveDependency(MockTransientClass::class, [2]);

        $this->assertInstanceOf(MockTransientClass::class, $resolvedDependency);
        $this->assertNotSame($resolvedDependency, $anotherResolvedDependency);
        $this->assertInstanceOf(Hydro2::class, $resolvedDependency->app);
        $this->assertEquals(1, $resolvedDependency->extraArg);
    }

    public function testRegisterSingletonReusesResolvedInstance()
    {
        $result = Hydro2::CreateHydro2App();
        $result->RegisterSingleton(MockTransientClass::class);

        $resolvedDependency = $result->ResolveDependency(MockTransientClass::class, [1]);
        $anotherResolvedDependency = $result->ResolveDependency(MockTransientClass::class, [2]);

        $this->assertSame($resolvedDependency, $anotherResolvedDependency);
        $this->assertSame(1, $anotherResolvedDependency->extraArg);
    }
}

class MockTransientClass
{
    public Hydro2 $app;
    public int $extraArg;
    public function __construct(Hydro2 $app, int $extraArg)
    {
        $this->app = $app;
        $this->extraArg = $extraArg;
    }
}