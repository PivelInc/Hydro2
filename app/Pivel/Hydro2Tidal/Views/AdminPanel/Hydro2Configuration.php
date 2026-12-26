<?php

namespace Pivel\Hydro2Tidal\Views\AdminPanel;

use Pivel\Hydro2\Extensions\RequireScript;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\EnvironmentType;
use Pivel\Hydro2\Services\IConfigurationService;
use Pivel\Hydro2\Services\IEnvironmentService;
use Pivel\Hydro2Tidal\Services\Tidal\ITidalService;
use Pivel\Hydro2Tidal\Services\Tidal\TidalConfiguration;
use Pivel\Hydro2Tidal\Services\Tidal\TidalStatus;
use Pivel\Hydro2\Views\BaseAdminPanelViewPage;

#[RequireScript('/h2_modules/Pivel/Hydro2Tidal/admin/Hydro2Configuration.js')]
class Hydro2Configuration extends BaseAdminPanelViewPage
{
    protected array $EnvironmentTypeOptions;
    protected string $ListenAddress;
    protected string $ListenPort;
    protected string $InternalHost;
    protected string $WebsocketPath;
    protected string $PublicUrl;
    protected string $CoreLogPath;
    protected array $CoreLogLevelOptions;
    protected string $TidalLogPath;
    protected array $TidalLogLevelOptions;
    protected string $TidalStatus;
    protected bool $TidalStartDisabled;
    protected bool $TidalStopDisabled;
    protected bool $TidalRestartDisabled;
    protected bool $RestartRequired;

    public function __construct(
        Hydro2 $app,
        IConfigurationService $configurationService,
        IEnvironmentService $environmentService,
        TidalConfiguration $tidalConfiguration,
        ITidalService $tidalService,
        protected ?string $Content = null,
    ) {
        $this->EnvironmentTypeOptions = $this->BuildOptions(
            array_map(
                static fn (EnvironmentType $environmentType): string => $environmentType->value,
                EnvironmentType::cases(),
            ),
            $environmentService->GetEnvironmentType()->value,
        );
        $this->ListenAddress = $tidalConfiguration->listenAddress;
        $this->ListenPort = (string) $tidalConfiguration->listenPort;
        $this->InternalHost = $tidalConfiguration->internalHost;
        $this->WebsocketPath = $tidalConfiguration->path;
        $this->PublicUrl = $tidalConfiguration->publicUrl ?? '';
        $this->CoreLogPath = $configurationService->Get(
            'logging.core.path',
            $app->MainAppDir . DIRECTORY_SEPARATOR . '.logs' . DIRECTORY_SEPARATOR . 'hydro2.log',
        ) ?? '';
        $this->CoreLogLevelOptions = $this->BuildLogLevelOptions(
            $configurationService->Get('logging.core.level', 'DEBUG') ?? 'DEBUG',
        );
        $this->TidalLogPath = $configurationService->Get(
            'logging.tidal.path',
            $app->MainAppDir . DIRECTORY_SEPARATOR . '.logs' . DIRECTORY_SEPARATOR . 'tidal.log',
        ) ?? '';
        $this->TidalLogLevelOptions = $this->BuildLogLevelOptions(
            $configurationService->Get('logging.tidal.level', 'DEBUG') ?? 'DEBUG',
        );
        $status = $tidalService->GetStatus();
        $this->TidalStatus = ucfirst($status->value);
        $this->TidalStartDisabled = $status !== TidalStatus::Stopped;
        $this->TidalStopDisabled = in_array($status, [TidalStatus::Stopped, TidalStatus::Stopping], true);
        $this->TidalRestartDisabled = in_array($status, [TidalStatus::Starting, TidalStatus::Stopping], true);
        $this->RestartRequired = $tidalService->IsRestartRequired();
    }

    /**
     * @param string[] $values
     * @return array<array{value: string, selected: bool}>
     */
    private function BuildOptions(array $values, string $selected): array
    {
        $options = [];
        foreach ($values as $value) {
            $options[] = [
                'value' => $value,
                'selected' => $value === $selected,
            ];
        }

        return $options;
    }

    private function BuildLogLevelOptions(string $selected): array
    {
        return $this->BuildOptions(['DEBUG', 'INFO', 'WARN', 'ERROR'], strtoupper($selected));
    }

    protected function GetTemplateData(): array
    {
        return array_merge(parent::GetTemplateData(), [
            'EnvironmentTypeOptions' => $this->EnvironmentTypeOptions,
            'ListenAddress' => $this->ListenAddress,
            'ListenPort' => $this->ListenPort,
            'InternalHost' => $this->InternalHost,
            'WebsocketPath' => $this->WebsocketPath,
            'PublicUrl' => $this->PublicUrl,
            'CoreLogPath' => $this->CoreLogPath,
            'CoreLogLevelOptions' => $this->CoreLogLevelOptions,
            'TidalLogPath' => $this->TidalLogPath,
            'TidalLogLevelOptions' => $this->TidalLogLevelOptions,
            'TidalStatus' => $this->TidalStatus,
            'TidalStartDisabled' => $this->TidalStartDisabled,
            'TidalStopDisabled' => $this->TidalStopDisabled,
            'TidalRestartDisabled' => $this->TidalRestartDisabled,
            'RestartRequired' => $this->RestartRequired,
        ]);
    }
}
