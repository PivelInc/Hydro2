<?php

namespace Pivel\Hydro2\Views\AdminPanel;

use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Services\IEnvironmentService;
use Pivel\Hydro2\Services\PackageManifestService;

class About extends BaseAdminPanelViewPage
{
    protected string $AboutWebsite = '';
    protected string $Version = '';
    protected string $ReleaseDate = '';
    protected string $PHPVersion = '';
    protected string $WebServer = '';
    protected string $InstallDate = '';
    protected string $EnvironmentType = '';
    protected int $NumPackages = 0;
    protected bool $NumPackagesPlural = true;
    protected array $PackageTableRows = [];
    protected array $EnvironmentVariableTableRows = [];

    public function __construct(
        private PackageManifestService $manifestService,
        private IEnvironmentService $environmentService,
        protected ?string $Content = null,
    ) {
        $manifest = $manifestService->GetPackageManifest();
        $h2manifest = $manifest['Pivel']['Hydro2'];

        $this->AboutWebsite = $h2manifest['author']['website'];
        $this->Version = is_array($h2manifest['version']) ? implode('.', $h2manifest['version']) : $h2manifest['version'];
        $this->ReleaseDate = $h2manifest['release_date'];
        $this->PHPVersion = phpversion();
        $this->WebServer = $_SERVER['SERVER_SOFTWARE'];

        // TODO get this information from future implementation of global configuration
        $this->InstallDate = 'Not implemented';

        $this->EnvironmentType = $environmentService->GetEnvironmentType()->value;

        $this->NumPackages = 0;
        $this->PackageTableRows = [];
        foreach ($manifest as $vendorName => $vendorPackages) {
            foreach ($vendorPackages as $packageName => $package) {
                $this->NumPackages++;
                $version = is_array($package['version']) ? implode('.', $package['version']) : $package['version'];
                $website = $package['author']['website'] ?? null;
                $packageLink = \is_string($website) && $website !== ''
                    ? "<a href=\"{$website}\" title=\"{$package['name']}\">{$package['name']}</a>"
                    : $package['name'];
                // TODO make this a view?
                $this->PackageTableRows[] = "<tr><td>{$package['vendor']}</td><td>{$packageLink}</td><td>{$version}</td><td>{$package['description']}</td></tr>";
            }
        }

        $this->NumPackagesPlural = $this->NumPackages !== 1;

        $this->EnvironmentVariableTableRows = [];
        foreach ($environmentService->GetAllEnvironmentVariables() as $variableName => $value) {
            // TODO make this a view?
            $this->EnvironmentVariableTableRows[] = "<tr><td>{$variableName}</td><td>{$value}</td></tr>";
        }
    }
}