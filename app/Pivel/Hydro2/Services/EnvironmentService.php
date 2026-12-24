<?php

namespace Pivel\Hydro2\Services;

use InvalidArgumentException;
use Pivel\Hydro2\Models\EnvironmentType;

class EnvironmentService implements IEnvironmentService
{
    public function __construct(private IConfigurationService $configurationService)
    {
    }

    public function GetEnvironmentType(): EnvironmentType
    {
        $default = EnvironmentType::Production->value;
        $value = $this->configurationService->Get('system.environment_type', $default) ?? $default;
        $environmentType = EnvironmentType::tryFrom($value ?? '');
        if ($environmentType === null) {
            throw new InvalidArgumentException("Invalid stored environment type '{$value}'.");
        }

        return $environmentType;
    }
}