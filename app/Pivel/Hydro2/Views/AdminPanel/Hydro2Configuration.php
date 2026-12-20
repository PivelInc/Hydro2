<?php

namespace Pivel\Hydro2\Views\AdminPanel;

use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\EnvironmentType;
use Pivel\Hydro2\Services\IConfigurationService;
use Pivel\Hydro2\Services\IEnvironmentService;
use Pivel\Hydro2\Services\Tidal\ITidalService;
use Pivel\Hydro2\Services\Tidal\TidalConfiguration;
use Pivel\Hydro2\Services\Tidal\TidalStatus;

class Hydro2Configuration extends BaseAdminPanelViewPage
{
    protected string $EnvironmentTypeOptions;
    protected string $ListenAddress;
    protected string $ListenPort;
    protected string $InternalHost;
    protected string $WebsocketPath;
    protected string $PublicUrl;
    protected string $CoreLogPath;
    protected string $CoreLogLevelOptions;
    protected string $TidalLogPath;
    protected string $TidalLogLevelOptions;
    protected string $TidalStatus;
    protected string $TidalStartDisabled;
    protected string $TidalStopDisabled;
    protected string $TidalRestartDisabled;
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
        $this->ListenAddress = $this->Escape($tidalConfiguration->listenAddress);
        $this->ListenPort = (string) $tidalConfiguration->listenPort;
        $this->InternalHost = $this->Escape($tidalConfiguration->internalHost);
        $this->WebsocketPath = $this->Escape($tidalConfiguration->path);
        $this->PublicUrl = $this->Escape($tidalConfiguration->publicUrl ?? '');
        $this->CoreLogPath = $this->Escape($configurationService->Get(
            'logging.core.path',
            $app->MainAppDir . DIRECTORY_SEPARATOR . '.logs' . DIRECTORY_SEPARATOR . 'hydro2.log',
        ) ?? '');
        $this->CoreLogLevelOptions = $this->BuildLogLevelOptions(
            $configurationService->Get('logging.core.level', 'DEBUG') ?? 'DEBUG',
        );
        $this->TidalLogPath = $this->Escape($configurationService->Get(
            'logging.tidal.path',
            $app->MainAppDir . DIRECTORY_SEPARATOR . '.logs' . DIRECTORY_SEPARATOR . 'tidal.log',
        ) ?? '');
        $this->TidalLogLevelOptions = $this->BuildLogLevelOptions(
            $configurationService->Get('logging.tidal.level', 'DEBUG') ?? 'DEBUG',
        );
        $status = $tidalService->GetStatus();
        $this->TidalStatus = ucfirst($status->value);
        $this->TidalStartDisabled = $status === TidalStatus::Stopped ? '' : 'disabled';
        $this->TidalStopDisabled = in_array($status, [TidalStatus::Stopped, TidalStatus::Stopping], true)
            ? 'disabled'
            : '';
        $this->TidalRestartDisabled = in_array($status, [TidalStatus::Starting, TidalStatus::Stopping], true)
            ? 'disabled'
            : '';
        $this->RestartRequired = $tidalService->IsRestartRequired();
    }

    /**
     * @param string[] $values
     */
    private function BuildOptions(array $values, string $selected): string
    {
        $options = '';
        foreach ($values as $value) {
            $escapedValue = $this->Escape($value);
            $selectedAttribute = $value === $selected ? ' selected' : '';
            $options .= "<option value=\"{$escapedValue}\"{$selectedAttribute}>{$escapedValue}</option>";
        }

        return $options;
    }

    private function BuildLogLevelOptions(string $selected): string
    {
        return $this->BuildOptions(['DEBUG', 'INFO', 'WARN', 'ERROR'], strtoupper($selected));
    }

    private function Escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
