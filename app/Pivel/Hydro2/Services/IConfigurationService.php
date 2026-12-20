<?php

namespace Pivel\Hydro2\Services;

interface IConfigurationService
{
    public function Get(string $key, ?string $default = null): ?string;

    /**
     * @return array<string, string>
     */
    public function GetAll(): array;

    public function Set(string $key, string $value): void;

    public function Delete(string $key): bool;
}
