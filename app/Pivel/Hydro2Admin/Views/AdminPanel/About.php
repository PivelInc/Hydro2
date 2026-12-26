<?php

namespace Pivel\Hydro2Admin\Views\AdminPanel;

use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Services\IEnvironmentService;
use Pivel\Hydro2\Services\PackageManifestService;
use Pivel\Hydro2\Views\BaseAdminPanelViewPage;

class About extends BaseAdminPanelViewPage
{
    protected ?string $AboutWebsite = null;
    protected string $Version = '';
    protected string $ReleaseDate = '';
    protected string $PHPVersion = '';
    protected string $WebServer = '';
    protected string $InstallDate = '';
    protected string $EnvironmentType = '';
    protected int $NumPackages = 0;
    protected bool $NumPackagesPlural = true;
    protected array $Packages = [];

    public function __construct(
        private PackageManifestService $manifestService,
        private IEnvironmentService $environmentService,
        protected ?string $Content = null,
    ) {
        $manifest = $manifestService->GetPackageManifest();
        $diagnostics = $manifestService->GetPackageDiagnostics();
        $h2manifest = $manifest['Pivel']['Hydro2'];

        $this->AboutWebsite = $this->GetSafeWebsite($h2manifest['author']['website'] ?? null);
        $this->Version = is_array($h2manifest['version']) ? implode('.', $h2manifest['version']) : $h2manifest['version'];
        $this->ReleaseDate = $h2manifest['release_date'];
        $this->PHPVersion = phpversion();
        $this->WebServer = $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown';

        // TODO get this information from future implementation of global configuration
        $this->InstallDate = 'Not implemented';

        $this->EnvironmentType = $environmentService->GetEnvironmentType()->value;

        $this->NumPackages = 0;
        $this->Packages = [];
        foreach ($manifest as $vendorName => $vendorPackages) {
            foreach ($vendorPackages as $packageName => $package) {
                $this->NumPackages++;
                $version = is_array($package['version']) ? implode('.', $package['version']) : $package['version'];
                $website = $this->GetSafeWebsite($package['author']['website'] ?? null);
                $this->Packages[] = [
                    'vendor' => $package['vendor'],
                    'name' => $package['name'],
                    'version' => $version,
                    'description' => $package['description'],
                    'website' => $website,
                    'status' => 'Available',
                    'errors' => [],
                ];
            }
        }

        foreach ($diagnostics as $diagnostic) {
            $this->Packages[] = [
                'vendor' => $diagnostic['vendor'],
                'name' => $diagnostic['name'],
                'version' => $diagnostic['version'] ?? '',
                'description' => $diagnostic['description'],
                'website' => null,
                'status' => 'Unavailable',
                'errors' => $diagnostic['errors'],
            ];
        }
        $this->NumPackages += count($diagnostics);
        $this->NumPackagesPlural = $this->NumPackages !== 1;

    }

    protected function GetTemplateData(): array
    {
        return array_merge(parent::GetTemplateData(), [
            'AboutWebsite' => $this->AboutWebsite,
            'Version' => $this->Version,
            'ReleaseDate' => $this->ReleaseDate,
            'PHPVersion' => $this->PHPVersion,
            'WebServer' => $this->WebServer,
            'InstallDate' => $this->InstallDate,
            'EnvironmentType' => $this->EnvironmentType,
            'NumPackages' => $this->NumPackages,
            'NumPackagesPlural' => $this->NumPackagesPlural,
            'Packages' => $this->Packages,
        ]);
    }

    private function GetSafeWebsite(mixed $website): ?string
    {
        if (!is_string($website) || filter_var($website, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $scheme = strtolower((string) parse_url($website, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $website : null;
    }
}