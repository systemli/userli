<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\TwigComponent\Test\InteractsWithTwigComponents;

class FormComponentsTest extends KernelTestCase
{
    use InteractsWithTwigComponents;

    public function testInputMarksInvalidState(): void
    {
        $html = (string) $this->renderTwigComponent('Input', ['type' => 'email', 'invalid' => true, 'name' => 'email']);

        self::assertStringContainsString('type="email"', $html);
        self::assertStringContainsString('name="email"', $html);
        self::assertStringContainsString('aria-invalid="true"', $html);
    }

    public function testInputMergesCallerClasses(): void
    {
        $html = (string) $this->renderTwigComponent('Input', ['class' => 'h-12']);

        self::assertStringContainsString('h-12', $html);
        self::assertStringNotContainsString('h-9', $html);
    }

    public function testControlsProvideLargeSize(): void
    {
        foreach (['Input', 'Select', 'Textarea'] as $component) {
            $html = (string) $this->renderTwigComponent($component, ['size' => 'lg']);

            self::assertStringContainsString('rounded-lg', $html, $component);
            self::assertStringContainsString('py-3', $html, $component);
            self::assertStringNotContainsString('md:text-sm', $html, $component);
        }
    }

    public function testLabelAnnouncesRequiredFields(): void
    {
        $html = (string) $this->renderTwigComponent('Label', ['for' => 'field', 'required' => true], content: 'Name');

        self::assertStringContainsString('for="field"', $html);
        self::assertStringContainsString('aria-hidden="true"', $html);
        self::assertStringContainsString('sr-only', $html);
    }

    public function testCheckboxRadioAndSwitchRenderNativeInputs(): void
    {
        self::assertStringContainsString('type="checkbox"', (string) $this->renderTwigComponent('Checkbox', ['name' => 'a']));
        self::assertStringContainsString('type="radio"', (string) $this->renderTwigComponent('Radio', ['name' => 'b']));
        self::assertStringContainsString('role="switch"', (string) $this->renderTwigComponent('Switch', ['name' => 'c']));
    }

    public function testSwitchPairsAPeerInputWithTheTrack(): void
    {
        $html = (string) $this->renderTwigComponent('Switch', ['name' => 'c', 'class' => 'mt-1']);

        self::assertStringContainsString('<label class="', $html);
        self::assertStringContainsString('mt-1', $html);
        self::assertStringContainsString('class="peer sr-only"', $html);
        self::assertStringContainsString('peer-checked:bg-primary', $html);

        $track = (string) $this->renderTwigComponent('Switch:Track');
        self::assertStringContainsString('aria-hidden="true"', $track);
        self::assertStringContainsString('bg-neutral-soft', $track);
    }

    public function testTextareaEscapesValue(): void
    {
        $html = (string) $this->renderTwigComponent('Textarea', ['value' => '<script>x</script>']);

        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('<script>', $html);
    }

    public function testCopyFieldWiresClipboardController(): void
    {
        $html = (string) $this->renderTwigComponent('CopyField', ['value' => 'secret-token', 'condensed' => true, 'data-app-password' => true]);

        self::assertStringContainsString('data-controller="tooltip clipboard"', $html);
        self::assertStringContainsString('data-clipboard-content-value="secret-token"', $html);
        self::assertStringContainsString('font-stretch-semi-condensed', $html);
        self::assertMatchesRegularExpression('/<div[^>]*data-app-password/', $html);
    }

    public function testDialogStartsClosedAndIsLabelled(): void
    {
        $html = (string) $this->renderTwigComponent('Dialog', ['id' => 'confirm', 'controller' => 'delete-modal']);

        self::assertStringContainsString('data-delete-modal-target="overlay"', $html);
        self::assertStringContainsString('data-delete-modal-target="dialog"', $html);
        self::assertStringContainsString('aria-labelledby="confirm-title"', $html);
        self::assertStringContainsString('data-state="closed"', $html);
        self::assertMatchesRegularExpression('/<div hidden /', $html);
    }

    public function testDialogRendersHeaderWithIconAndTitle(): void
    {
        $static = (string) $this->renderTwigComponent('Dialog', ['id' => 'pw', 'title' => 'Delete account', 'icon' => 'heroicons:exclamation-triangle']);
        self::assertStringContainsString('<h3 id="pw-title"', $static);
        self::assertStringContainsString('Delete account', $static);
        self::assertStringContainsString('bg-destructive-soft', $static);
        self::assertStringContainsString('data-action="modal#close"', $static);

        $dynamic = (string) $this->renderTwigComponent('Dialog', ['id' => 'retry', 'controller' => 'delete-modal', 'title_target' => true, 'icon' => 'heroicons:arrow-path', 'tone' => 'brand']);
        self::assertStringContainsString('data-delete-modal-target="title"', $dynamic);
        self::assertStringContainsString('bg-brand-soft', $dynamic);
    }

    public function testDropdownMenuStartsClosed(): void
    {
        $html = (string) $this->renderTwigComponent('DropdownMenu', ['menu_class' => 'w-48', 'trigger_title' => 'Language']);

        self::assertStringContainsString('data-controller="dropdown"', $html);
        self::assertStringContainsString('aria-expanded="false"', $html);
        self::assertStringContainsString('title="Language"', $html);
        self::assertStringContainsString('data-[state=closed]:opacity-0', $html);
        self::assertStringContainsString('w-48', $html);
    }

    public function testDropdownMenuItemMarksActiveEntry(): void
    {
        $html = (string) $this->renderTwigComponent('DropdownMenu:Item', ['href' => '/de', 'active' => true], content: 'Deutsch');

        self::assertStringContainsString('<a href="/de" role="menuitem"', $html);
        self::assertStringContainsString('bg-muted', $html);
    }

    public function testStepperMarksCurrentStep(): void
    {
        $html = (string) $this->renderTwigComponent('Stepper', ['steps' => ['One', 'Two', 'Three'], 'current' => 2, 'label' => 'Progress', 'done_label' => 'done']);

        self::assertSame(1, substr_count($html, 'aria-current="step"'));
        self::assertStringContainsString('aria-label="Progress"', $html);
        self::assertStringContainsString('One', $html);
        self::assertStringContainsString('Three', $html);
        self::assertSame(1, substr_count($html, '(done)'));
        self::assertSame(2, substr_count($html, 'h-0.5'));
    }

    public function testToastUsesAlertRoleForErrors(): void
    {
        $error = (string) $this->renderTwigComponent('Toast', ['type' => 'error'], content: 'Failed');
        $info = (string) $this->renderTwigComponent('Toast', ['type' => 'info'], content: 'Saved');

        self::assertStringContainsString('role="alert"', $error);
        self::assertStringNotContainsString('role="alert"', $info);
        self::assertStringContainsString('role="status"', $info);
        self::assertStringContainsString('bg-destructive-toast', $error);
        self::assertStringContainsString('bg-info-toast', $info);
        self::assertStringContainsString('bg-info-toast', (string) $this->renderTwigComponent('Toast', ['type' => 'unknown'], content: 'x'));
        self::assertStringContainsString('data-flash-notification-auto-dismiss-value="5000"', (string) $this->renderTwigComponent('Toast', ['type' => 'success', 'auto_dismiss' => 5000], content: 'x'));
        self::assertStringContainsString('data-controller="flash-notification"', $info);
    }

    public function testNavLinkMarksActivePage(): void
    {
        $html = (string) $this->renderTwigComponent('NavLink', ['href' => '/account', 'active' => true], content: 'Account');

        self::assertStringContainsString('href="/account"', $html);
        self::assertStringContainsString('aria-current="page"', $html);
        self::assertStringContainsString('bg-navbar-active', $html);
    }

    public function testNavLinkMenuVariant(): void
    {
        $html = (string) $this->renderTwigComponent('NavLink', ['href' => '/aliases', 'variant' => 'menu', 'icon' => 'heroicons:at-symbol'], content: 'Aliases');

        self::assertStringNotContainsString('aria-current', $html);
        self::assertStringContainsString('text-label', $html);
        self::assertStringContainsString('<svg', $html);
    }

    public function testNavLinkWithoutHrefIsButtonAndDestructiveTone(): void
    {
        $button = (string) $this->renderTwigComponent('NavLink', ['variant' => 'menu'], content: 'Dark mode');
        self::assertStringContainsString('<button type="button"', $button);
        self::assertStringNotContainsString('href=', $button);

        $logout = (string) $this->renderTwigComponent('NavLink', ['href' => '/logout', 'variant' => 'menu', 'tone' => 'destructive'], content: 'Sign out');
        self::assertStringContainsString('text-destructive', $logout);
        self::assertStringNotContainsString('text-label', $logout);
    }

    public function testNavbarButton(): void
    {
        $ghost = (string) $this->renderTwigComponent('NavbarButton', ['class' => 'hidden sm:inline-flex'], content: 'Icon');
        self::assertStringContainsString('<button type="button"', $ghost);
        self::assertStringContainsString('navbar-action', $ghost);
        self::assertStringContainsString('hover:bg-navbar-accent', $ghost);
        self::assertStringContainsString('hidden sm:inline-flex', $ghost);
        self::assertStringNotContainsString(' inline-flex items-center', $ghost);

        $filled = (string) $this->renderTwigComponent('NavbarButton', ['variant' => 'filled'], content: 'Menu');
        self::assertStringContainsString('bg-navbar-accent', $filled);

        $link = (string) $this->renderTwigComponent('NavbarButton', ['variant' => 'text', 'href' => '/login'], content: 'Sign in');
        self::assertStringContainsString('<a href="/login"', $link);
        self::assertStringContainsString('text-navbar-foreground', $link);
    }
}
