<?php

namespace Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Pivel\Hydro2\Hydro2;
use Pivel\Hydro2\Views\Rendering\ITemplateRenderer;
use Pivel\Hydro2\Views\Rendering\TwigTemplateRenderer;
use Pivel\Hydro2UI\Views\Components\Form\FormField;
use Pivel\Hydro2UI\Views\Components\Form\RichSelect;

#[CoversClass(FormField::class)]
#[CoversClass(RichSelect::class)]
class FormComponentTest extends TestCase
{
    public function testFormFieldRendersEscapedValuesAndExplicitInputMarkup(): void
    {
        $app = $this->CreateApp();
        $field = new FormField(
            Name: 'email',
            Type: 'email',
            IdPrefix: 'signup',
            Title: 'Email',
            Value: '<reader@example.test>',
        );
        $html = $field->Render($app);

        $this->assertStringContainsString('id="signup_email"', $html);
        $this->assertStringContainsString('value="&lt;reader@example.test&gt;"', $html);

        $customField = new FormField(
            Input: '<button type="button">Choose</button>',
            Name: 'email',
        );
        $customHtml = $customField->Render($app);
        $this->assertStringContainsString('<button type="button">Choose</button>', $customHtml);
        $this->assertStringNotContainsString('<input', $customHtml);
    }

    public function testRichSelectRendersTheConfiguredMultipleSelectContract(): void
    {
        $select = new RichSelect(
            Name: 'groups[]',
            IdPrefix: 'user',
            Title: 'Groups',
            Label: 'User groups',
            Multiple: true,
        );

        $html = $select->Render($this->CreateApp());

        $this->assertStringContainsString('<label for="user_groups[]">User groups</label>', $html);
        $this->assertStringContainsString('<select name="groups[]" multiple id="user_groups[]" title="Groups">', $html);
    }

    private function CreateApp(): Hydro2
    {
        $app = new Hydro2(sys_get_temp_dir(), sys_get_temp_dir());
        $app->RegisterSingleton(TwigTemplateRenderer::class, ITemplateRenderer::class);
        return $app;
    }
}
