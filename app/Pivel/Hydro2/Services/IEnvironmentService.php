<?php

namespace Pivel\Hydro2\Services;

use Pivel\Hydro2\Models\EnvironmentType;

/**
 * Provides the active application environment.
 */
interface IEnvironmentService
{
    /**
     * Returns the environment type from persisted application configuration.
     */
    public function GetEnvironmentType(): EnvironmentType;
}