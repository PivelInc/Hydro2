<?php

namespace Pivel\Hydro2Tidal\Services\Tidal;

use DateTime;
use Pivel\Hydro2\Services\IRealtimeTokenService;
use Pivel\Hydro2Identity\Services\Identity\IIdentityService;

class TidalSessionTokenService implements IRealtimeTokenService
{
    public function __construct(
        private ITidalService $tidalService,
        private IIdentityService $identityService,
    ) {
    }

    public function IsAvailable(): bool
    {
        return $this->tidalService->IsTidalRunning();
    }

    public function CreateUserToken(DateTime $expires, string $userId): ?string
    {
        $user = $this->identityService->GetUserFromId($userId);
        if ($user === null) {
            return null;
        }

        return $this->tidalService->CreateToken($expires, $user)->token;
    }
}
