<?php

namespace Pivel\Hydro2\Services;

use Pivel\Hydro2\Models\EnvironmentType;

interface IEnvironmentService
{
    /**
     * Returns the environment type from persisted application configuration.
     * @return EnvironmentType
     */
    public function GetEnvironmentType(): EnvironmentType;
}