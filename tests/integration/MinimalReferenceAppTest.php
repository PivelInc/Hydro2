<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Models\HTTP\Method;
use Pivel\Hydro2\Models\HTTP\Request;
use Pivel\Hydro2\Models\HTTP\StatusCode;
use Pivel\Hydro2\Services\IConfigurationService;
use Pivel\Hydro2\Services\PackageManifestService;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

#[CoversClass(Hydro2::class)]
class MinimalReferenceAppTest extends TestCase
{
    private string $temporaryDirectory;
    private string $applicationDirectory;
    private string $webDirectory;

    protected function setUp(): void
    {
        $this->temporaryDirectory = sys_get_temp_dir()
            . DIRECTORY_SEPARATOR
            . 'hydro2-reference-app-'
            . bin2hex(random_bytes(8));
        $this->applicationDirectory = $this->temporaryDirectory . DIRECTORY_SEPARATOR . 'app';
        $this->webDirectory = $this->temporaryDirectory . DIRECTORY_SEPARATOR . 'web';
        mkdir($this->applicationDirectory, 0777, true);
        mkdir($this->webDirectory, 0777, true);
    }

    protected function tearDown(): void
    {
        if (!isset($this->temporaryDirectory) || !is_dir($this->temporaryDirectory)) {
            return;
        }

        $files = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->temporaryDirectory, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );
        foreach ($files as $file) {
            if ($file->isDir()) {
                rmdir($file->getPathname());
            } else {
                unlink($file->getPathname());
            }
        }
        rmdir($this->temporaryDirectory);
    }

    public function testMinimalAppRoutesRenderViewsAndPersistJsonConfiguration(): void
    {
        $referenceAppDirectory = dirname(__DIR__, 2)
            . DIRECTORY_SEPARATOR . 'examples'
            . DIRECTORY_SEPARATOR . 'minimal-app'
            . DIRECTORY_SEPARATOR . 'app';
        $app = Hydro2::CreateHydro2App(
            $this->webDirectory,
            $this->applicationDirectory,
            [$referenceAppDirectory],
        );
        $manifest = $app->ResolveDependency(PackageManifestService::class)->GetPackageManifest();
        $this->assertSame(['Example'], array_keys($manifest));

        $invalidSaveResponse = $app->processRequest(
            $this->CreateRequest(Method::POST, 'api/message'),
        );
        $this->assertSame(StatusCode::BadRequest, $invalidSaveResponse->getStatus());

        $saveResponse = $app->processRequest($this->CreateRequest(
            Method::POST,
            'api/message',
            ['message' => '<script>alert("x")</script>'],
        ));
        $this->assertSame('{"saved":true}', $saveResponse->getContent());

        $restartedApp = Hydro2::CreateHydro2App(
            $this->webDirectory,
            $this->applicationDirectory,
            [$referenceAppDirectory],
        );
        $configuration = $restartedApp->ResolveDependency(IConfigurationService::class);
        $this->assertSame(
            '<script>alert("x")</script>',
            $configuration->Get('minimal_app.message'),
        );

        $homeResponse = $restartedApp->processRequest($this->CreateRequest(Method::GET, ''));
        $this->assertStringContainsString(
            '&lt;script&gt;alert(&quot;x&quot;)&lt;/script&gt;',
            $homeResponse->getContent(),
        );
        $this->assertStringNotContainsString('<script>alert', $homeResponse->getContent());
    }

    private function CreateRequest(Method $method, string $endpoint, array $arguments = []): Request
    {
        $request = new Request([], [], [], [], 'cli');
        $request->method = $method;
        $request->endpoint = $endpoint;
        $request->Args = $arguments;

        return $request;
    }
}
