<?php

namespace Pivel\Hydro2Tidal\Services\Tidal;

use DateTime;
use Pivel\Hydro2Identity\Models\Identity\User;
use Pivel\Hydro2\Models\Uuid;

interface ITidalService
{
    public function PublishRemoteEvent(string $event, array|null $data = null): bool;
    public function CreateToken(DateTime $expires, ?User $user, string|null $reference = null): TidalToken;
    public function GetTokenByValue(string $token): TidalToken|null;
    public function GetTokensByUserId(Uuid $userId): array;
    public function GetTokensByReference(string $reference): array;
    public function DeleteTokensByReference(string $reference): void;
    public function GetPublicUrl(string $httpBaseUrl): string;
    public function GetStatus(): TidalStatus;
    public function IsRestartRequired(): bool;
    public function IsTidalRunning() : bool;
    public function StartTidalWorker(): void;
    public function StartTidalService() : void;
    public function StopTidalService() : void;
}