<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Extensions\Query;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Services\Entity\IEntityRepository;
use Pivel\Hydro2\Services\Entity\IEntityService;
use Pivel\Hydro2Email\Models\Email\EmailAddress;
use Pivel\Hydro2Email\Models\Email\EmailMessage;
use Pivel\Hydro2Email\Models\Email\Encoding;
use Pivel\Hydro2Email\Models\Email\OutboundEmailProfile;
use Pivel\Hydro2Email\Services\Email\EmailService;
use Pivel\Hydro2Email\Services\Email\SMTPProvider;
use Pivel\Hydro2Email\Views\EmailViews\BaseEmailView;

#[CoversClass(EmailMessage::class)]
#[CoversClass(EmailService::class)]
#[CoversClass(SMTPProvider::class)]
class EmailServiceTest extends TestCase
{
    public function testEmailMessageNormalizesBodyAndCombinesRecipientGroups(): void
    {
        $message = $this->CreateMessage();

        $this->assertSame('<p>Hello</p>', $message->GetHTMLBody(Encoding::ENC_8BIT));
        $this->assertSame("Plain text\r\nmessage", $message->GetPlaintextBody(Encoding::ENC_8BIT));
        $this->assertSame(
            [
                '"To" <to@example.test>',
                '"Cc" <cc@example.test>',
                '"Bcc" <bcc@example.test>',
            ],
            array_map(strval(...), $message->GetAllRecipients()),
        );
    }

    public function testSmtpProviderCompilesAlternativeBodiesAndRecipientHeaders(): void
    {
        $message = $this->CreateMessage();
        $profile = new OutboundEmailProfile(
            sender: new EmailAddress('sender@example.test', 'Hydro2'),
        );
        $provider = new class($profile) extends SMTPProvider {
            public function Compile(EmailMessage $message): string
            {
                return $this->CompileMessage($message);
            }
        };

        $compiled = $provider->Compile($message);

        $this->assertMatchesRegularExpression(
            '/Content-Type: multipart\/alternative; boundary="=_([a-f0-9]{16})"/',
            $compiled,
        );
        $this->assertStringContainsString('From: "Hydro2" <sender@example.test>', $compiled);
        $this->assertStringContainsString('To: "To" <to@example.test>', $compiled);
        $this->assertStringContainsString('Cc: "Cc" <cc@example.test>', $compiled);
        $this->assertStringContainsString('Reply-To: "Reply" <reply@example.test>', $compiled);
        $this->assertStringContainsString('Content-Type: text/plain', $compiled);
        $this->assertStringContainsString('Plain text', $compiled);
        $this->assertStringContainsString('Content-Type: text/html', $compiled);
        $this->assertStringContainsString('Hello', $compiled);
    }

    public function testEmailServiceCachesTheProviderForAUniqueProfile(): void
    {
        $profile = new OutboundEmailProfile(key: 'notifications', type: 'smtp');
        $repository = $this->createMock(IEntityRepository::class);
        $repository->expects($this->once())
            ->method('Read')
            ->with($this->isInstanceOf(Query::class))
            ->willReturn([$profile]);
        $entityService = $this->createStub(IEntityService::class);
        $entityService->method('GetRepository')
            ->willReturn($repository);

        $service = new EmailService($entityService);
        $provider = $service->GetOutboundEmailProviderInstance('notifications');

        $this->assertInstanceOf(SMTPProvider::class, $provider);
        $this->assertSame($provider, $service->GetOutboundEmailProviderInstance('notifications'));
        $this->assertNull($service->GetOutboundEmailProvider(new OutboundEmailProfile(type: 'unsupported')));
    }

    private function CreateMessage(): EmailMessage
    {
        $view = new class extends BaseEmailView {
            public function Render(Hydro2 $app, bool $isOuter = true): string
            {
                return '<p>Hello</p>';
            }

            public function RenderPlaintext(Hydro2 $app): string
            {
                return "Plain text\nmessage";
            }

            public function GetSubject(): ?string
            {
                return 'Release update';
            }
        };

        return new EmailMessage(
            $view,
            $this->createStub(Hydro2::class),
            [new EmailAddress('to@example.test', 'To')],
            [new EmailAddress('cc@example.test', 'Cc')],
            [new EmailAddress('bcc@example.test', 'Bcc')],
            new EmailAddress('reply@example.test', 'Reply'),
        );
    }
}
