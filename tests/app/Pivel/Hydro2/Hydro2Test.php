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

    public function testResolveOptionalDependencyReturnsNullWhenNotRegistered(): void
    {
        $app = new Hydro2(sys_get_temp_dir(), sys_get_temp_dir());

        $this->assertNull($app->ResolveOptionalDependency(MockOptionalDependency::class));
    }

    public function testResolveOptionalDependencyResolvesRegisteredService(): void
    {
        $app = new Hydro2(sys_get_temp_dir(), sys_get_temp_dir());
        $app->RegisterSingleton(MockOptionalDependency::class);

        $this->assertInstanceOf(
            MockOptionalDependency::class,
            $app->ResolveOptionalDependency(MockOptionalDependency::class),
        );
    }
}

class MockOptionalDependency
{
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