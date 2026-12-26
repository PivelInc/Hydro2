<?php

namespace Pivel\Hydro2\Services;

use DateTime;

/**
 * Optional Core capability for creating tokens accepted by a realtime service.
 */
interface IRealtimeTokenService
{
    /** Indicates whether a realtime token provider is currently usable. */
    public function IsAvailable(): bool;

    /**
     * Creates a token for a user that expires at the specified time.
     *
     * @return ?string The token, or null if one could not be created.
     */
    public function CreateUserToken(DateTime $expires, string $userId): ?string;
}
