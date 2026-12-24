<?php

namespace Pivel\Hydro2Tidal\Controllers;

use InvalidArgumentException;
use Pivel\Hydro2\Controllers\BaseController;
use Pivel\Hydro2\Extensions\Route;
use Pivel\Hydro2\Extensions\RoutePrefix;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\EnvironmentType;
use Pivel\Hydro2\Models\HTTP\JsonResponse;
use Pivel\Hydro2\Models\HTTP\Method;
use Pivel\Hydro2\Models\HTTP\Request;
use Pivel\Hydro2\Models\HTTP\Response;
use Pivel\Hydro2\Models\HTTP\StatusCode;
use Pivel\Hydro2Identity\Models\Permissions;
use Pivel\Hydro2\Services\IConfigurationService;
use Pivel\Hydro2\Services\ILoggerService;
use Pivel\Hydro2Identity\Services\Identity\IIdentityService;
use Pivel\Hydro2\Services\LoggerService;
use Pivel\Hydro2Tidal\Services\Tidal\ITidalService;
use Pivel\Hydro2Tidal\Services\Tidal\TidalConfiguration;
use Pivel\Hydro2Tidal\Services\Tidal\TidalStatus;
use RuntimeException;

#[RoutePrefix('api/hydro2/configuration')]
class Hydro2ConfigurationController extends BaseController
{
    public function __construct(
        private Hydro2 $app,
        private IConfigurationService $configurationService,
        private IIdentityService $identityService,
        private ILoggerService $logger,
        private ITidalService $tidalService,
        Request $request,
    ) {
        parent::__construct($request);
    }

    #[Route(Method::POST, 'settings')]
    public function SaveSettings(): Response
    {
        $authorization = $this->Authorize();
        if ($authorization !== null) {
            return $authorization;
        }

        $fieldNames = [
            'environment_type',
            'tidal_listen_address',
            'tidal_listen_port',
            'tidal_internal_host',
            'tidal_path',
            'tidal_public_url',
            'core_log_path',
            'core_log_level',
            'tidal_log_path',
            'tidal_log_level',
        ];
        $values = [];
        foreach ($fieldNames as $fieldName) {
            $value = $this->request->Args[$fieldName] ?? null;
            if (!is_string($value)) {
                return $this->BadRequest("Missing or invalid setting '{$fieldName}'.");
            }
            $values[$fieldName] = trim($value);
        }

        $environmentType = EnvironmentType::tryFrom($values['environment_type']);
        if ($environmentType === null) {
            return $this->BadRequest('Environment type is not supported.');
        }

        $port = filter_var($values['tidal_listen_port'], FILTER_VALIDATE_INT);
        if ($port === false) {
            return $this->BadRequest('Tidal listen port must be an integer.');
        }

        try {
            new TidalConfiguration(
                app: $this->app,
                configurationService: $this->configurationService,
                listenAddress: $values['tidal_listen_address'],
                listenPort: $port,
                internalHost: $values['tidal_internal_host'],
                path: $values['tidal_path'],
                publicUrl: $values['tidal_public_url'],
            );
            LoggerService::PrepareLogFiles(
                $values['core_log_path'],
                $values['core_log_level'],
                $values['tidal_log_path'],
                $values['tidal_log_level'],
                $this->app->MainAppDir,
            );
        } catch (InvalidArgumentException $exception) {
            return $this->BadRequest($exception->getMessage());
        } catch (RuntimeException $exception) {
            $this->logger->Error('Pivel/Hydro2', 'Unable to prepare Hydro2 log files: ' . $exception->getMessage());
            return new JsonResponse(
                ['message' => 'Unable to prepare log files.'],
                status: StatusCode::InternalServerError,
            );
        }

        $settings = [
            'system.environment_type' => $environmentType->value,
            'tidal.listen_address' => $values['tidal_listen_address'],
            'tidal.listen_port' => (string) $port,
            'tidal.internal_host' => $values['tidal_internal_host'],
            'tidal.path' => $values['tidal_path'],
            'tidal.public_url' => $values['tidal_public_url'],
            'logging.core.path' => $values['core_log_path'],
            'logging.core.level' => strtoupper($values['core_log_level']),
            'logging.tidal.path' => $values['tidal_log_path'],
            'logging.tidal.level' => strtoupper($values['tidal_log_level']),
        ];

        try {
            foreach ($settings as $key => $value) {
                $this->configurationService->Set($key, $value);
            }
        } catch (RuntimeException $exception) {
            $this->logger->Error('Pivel/Hydro2', 'Unable to save Hydro2 configuration: ' . $exception->getMessage());
            return new JsonResponse(
                ['message' => 'Unable to save configuration.'],
                status: StatusCode::InternalServerError,
            );
        }

        $this->logger->Info('Pivel/Hydro2', 'Hydro2 configuration settings were saved.');

        return new JsonResponse(['message' => 'Configuration saved.']);
    }

    #[Route(Method::POST, 'tidal/start')]
    public function StartTidal(): Response
    {
        return $this->ControlTidal(
            function (): void {
                $this->tidalService->StartTidalWorker();
            },
            'Unable to start Tidal.',
            'Tidal worker started.',
        );
    }

    #[Route(Method::POST, 'tidal/stop')]
    public function StopTidal(): Response
    {
        return $this->ControlTidal(
            function (): void {
                $this->tidalService->StopTidalService();
            },
            'Unable to stop Tidal.',
            'Tidal worker stopped.',
        );
    }

    #[Route(Method::POST, 'tidal/restart')]
    public function RestartTidal(): Response
    {
        return $this->ControlTidal(
            function (): void {
                if ($this->tidalService->GetStatus() !== TidalStatus::Stopped) {
                    $this->tidalService->StopTidalService();
                }
                $this->tidalService->StartTidalWorker();
            },
            'Unable to restart Tidal.',
            'Tidal worker restarted.',
        );
    }

    private function Authorize(): ?Response
    {
        $user = $this->identityService->GetUserFromRequestOrVisitor($this->request);
        if (!$user->GetUserRole()?->HasPermission(Permissions::ManageHydro2Configuration->value)) {
            return new Response(status: StatusCode::NotFound);
        }

        return null;
    }

    private function ControlTidal(callable $action, string $errorMessage, string $successMessage): Response
    {
        $authorization = $this->Authorize();
        if ($authorization !== null) {
            return $authorization;
        }

        try {
            $action();
            return new JsonResponse([
                'message' => $successMessage,
                'status' => $this->tidalService->GetStatus()->value,
                'restart_required' => $this->tidalService->IsRestartRequired(),
            ]);
        } catch (RuntimeException $exception) {
            $this->logger->Error('Pivel/Hydro2', $errorMessage . ' ' . $exception->getMessage());
            return new JsonResponse(
                ['message' => $errorMessage],
                status: StatusCode::ServiceUnavailable,
            );
        }
    }

    private function BadRequest(string $message): JsonResponse
    {
        return new JsonResponse(['message' => $message], status: StatusCode::BadRequest);
    }
}
