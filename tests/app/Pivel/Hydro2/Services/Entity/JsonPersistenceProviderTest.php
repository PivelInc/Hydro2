<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Services\Entity\JsonPersistenceProvider;
use ReflectionMethod;

#[CoversClass(JsonPersistenceProvider::class)]
class JsonPersistenceProviderTest extends TestCase
{
    private function matchesLikePattern(string $input, string $pattern): bool
    {
        $method = new ReflectionMethod(JsonPersistenceProvider::class, 'preg_sql_like');
        return $method->invoke(null, $input, $pattern);
    }

    public function testMatchesCaseInsensitivePatternsWithWildcards(): void
    {
        $this->assertTrue($this->matchesLikePattern('Hydro2', 'h_dro%'));
        $this->assertTrue($this->matchesLikePattern('Hydro2', 'Hydro_'));
        $this->assertFalse($this->matchesLikePattern('Hydro2', 'Hydro'));
    }

    public function testTreatsEscapedWildcardsAndRegexCharactersAsLiterals(): void
    {
        $this->assertTrue($this->matchesLikePattern('Rate%_.*', 'rate\\%\\_.*'));
        $this->assertFalse($this->matchesLikePattern('RateXYZ.*', 'rate\\%\\_.*'));
        $this->assertTrue($this->matchesLikePattern('path\\file', 'path\\\\file'));
    }

    public function testTreatsTrailingEscapeCharacterAsLiteral(): void
    {
        $this->assertTrue($this->matchesLikePattern('value\\', 'value\\'));
    }

    public function testWildcardMatchesLineBreaksAndRequiresAFullMatch(): void
    {
        $this->assertTrue($this->matchesLikePattern("first\nsecond", '%'));
        $this->assertFalse($this->matchesLikePattern("value\n", 'value'));
    }
}
