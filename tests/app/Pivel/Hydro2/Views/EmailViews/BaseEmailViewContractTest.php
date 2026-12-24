<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2Email\Views\EmailViews\BaseEmailView;
use Pivel\Hydro2Identity\Views\EmailViews\Identity\NewEmailNotificationEmailView;
use Pivel\Hydro2Identity\Views\EmailViews\Identity\NewUserVerificationEmailView;
use Pivel\Hydro2Identity\Views\EmailViews\Identity\PasswordChangedNotificationEmailView;
use Pivel\Hydro2Identity\Views\EmailViews\Identity\PasswordResetEmailView;
use Pivel\Hydro2Email\Views\EmailViews\TestEmailView;
use Pivel\Hydro2Email\Views\Components\Email\ButtonLink;
use Pivel\Hydro2\Views\Rendering\ITemplateRenderer;
use Pivel\Hydro2\Views\Rendering\TwigTemplateRenderer;

#[CoversClass(BaseEmailView::class)]
class BaseEmailViewContractTest extends TestCase
{
    public function testRendersHtmlAndPlaintextFromSeparateEscapedTemplates(): void
    {
        $app = $this->CreateApp();
        $view = new NewUserVerificationEmailView(
            'https://example.test/verify?value=<tag>',
            '<Reader>',
        );

        $html = $view->Render($app);
        $plaintext = $view->RenderPlaintext($app);

        $this->assertStringContainsString('<title>Please verify your email address</title>', $html);
        $this->assertStringContainsString('Hi &lt;Reader&gt;', $html);
        $this->assertStringContainsString('value=&lt;tag&gt;', $html);
        $this->assertStringContainsString('Hi <Reader>', $plaintext);
        $this->assertStringContainsString('value=<tag>', $plaintext);
        $this->assertStringNotContainsString('<p>', $plaintext);
        $this->assertSame('Please verify your email address', $view->GetSubject());
    }

    public function testAllCoreEmailTemplatesRender(): void
    {
        $app = $this->CreateApp();
        $views = [
            new NewEmailNotificationEmailView('Reader', 'old@example.test', 'new@example.test'),
            new NewUserVerificationEmailView('https://example.test/verify', 'Reader'),
            new PasswordChangedNotificationEmailView('Reader'),
            new PasswordResetEmailView('https://example.test/reset', 'Reader', 15),
            new TestEmailView('smtp'),
        ];

        foreach ($views as $view) {
            $this->assertNotSame('', $view->Render($app));
            $this->assertNotSame('', $view->RenderPlaintext($app));
            $this->assertNotNull($view->GetSubject());
        }

        $button = new ButtonLink('https://example.test/path?a=1&b=2', '<Go>');
        $this->assertStringContainsString('a=1&amp;b=2', $button->Render($app));
        $this->assertStringContainsString('&lt;Go&gt;', $button->Render($app));
    }

    private function CreateApp(): Hydro2
    {
        $app = new Hydro2(sys_get_temp_dir(), sys_get_temp_dir());
        $app->RegisterSingleton(TwigTemplateRenderer::class, ITemplateRenderer::class);
        return $app;
    }
}
