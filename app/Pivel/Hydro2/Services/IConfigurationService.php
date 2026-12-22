<?php

namespace Pivel\Hydro2\Services;

/**
 * Reads and persists string-valued application configuration.
 */
interface IConfigurationService
{
    /**
     * Returns the stored value or the supplied default when the key is absent.
     */
    public function Get(string $key, ?string $default = null): ?string;

    /**
     * Returns all configured values indexed by configuration key.
     *
     * @return array<string, string>
     */
    public function GetAll(): array;

    /**
     * Creates or replaces a configuration value.
     */
    public function Set(string $key, string $value): void;

    /**
     * Deletes a value and reports whether a stored key was found.
     */
    public function Delete(string $key): bool;
}
