<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2Identity\Views\Identity\LoginView;
use Pivel\Hydro2Identity\Views\Identity\ResetView;
use Pivel\Hydro2Identity\Views\Identity\VerifyView;
use Pivel\Hydro2\Views\Rendering\ITemplateRenderer;
use Pivel\Hydro2\Views\Rendering\TwigTemplateRenderer;

#[CoversNothing]
class TwigIdentityViewsContractTest extends TestCase
{
    public function testLoginPageRendersTwigComposedFormComponents(): void
    {
        $html = (new LoginView('resetpassword'))->Render($this->CreateApp());

        $this->assertStringContainsString('<title>Login</title>', $html);
        $this->assertStringContainsString('id="logincard_id_loginform"', $html);
        $this->assertStringContainsString('id="logincard_id_loginform_email"', $html);
        $this->assertStringContainsString('<main>', $html);
        $this->assertStringContainsString('<section id="login"', $html);
        $this->assertStringContainsString('href="#resetpassword" data-multipagecardtarget="resetpassword"', $html);
        $this->assertStringContainsString('data-default-page="resetpassword"', $html);
    }

    public function testInvalidResetPageDoesNotRenderPasswordFormOrEmitOutput(): void
    {
        $app = $this->CreateApp();
        $view = new ResetView(false);

        ob_start();
        $html = $view->Render($app);
        $unexpectedOutput = ob_get_clean();

        $this->assertSame('', $unexpectedOutput);
        $this->assertStringContainsString('Password Reset Link Invalid', $html);
        $this->assertStringContainsString('<main>', $html);
        $this->assertStringNotContainsString('name="new-password"', $html);
    }

    public function testVerificationPageRendersPasswordFormWhenRequired(): void
    {
        $html = (new VerifyView(true, true))->Render($this->CreateApp());

        $this->assertStringContainsString('<title>Email Verification</title>', $html);
        $this->assertStringContainsString('Your email address is now verified.', $html);
        $this->assertStringContainsString('name="new-password"', $html);

        $componentStart = strpos($html, '<h2-reset-password-card');
        $successPage = strpos($html, '<section id="resetpasswordsuccess"', $componentStart);
        $componentEnd = strpos($html, '</h2-reset-password-card>', $componentStart);
        $this->assertNotFalse($componentStart);
        $this->assertNotFalse($successPage);
        $this->assertNotFalse($componentEnd);
        $this->assertGreaterThan($successPage, $componentEnd);
    }

    private function CreateApp(): Hydro2
    {
        $app = new Hydro2(sys_get_temp_dir(), sys_get_temp_dir());
        $app->RegisterSingleton(TwigTemplateRenderer::class, ITemplateRenderer::class);
        return $app;
    }
}
