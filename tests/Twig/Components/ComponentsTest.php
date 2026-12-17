<?php

declare(strict_types=1);

namespace App\Tests\Twig\Components;

use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\UX\TwigComponent\Test\InteractsWithTwigComponents;
use Throwable;

class ComponentsTest extends KernelTestCase
{
    use InteractsWithTwigComponents;

    public static function buttonVariants(): iterable
    {
        yield ['default', 'bg-primary'];
        yield ['success', 'bg-success-solid'];
        yield ['outline', 'border-input'];
        yield ['ghost', 'hover:bg-accent'];
        yield ['destructive', 'bg-destructive'];
        yield ['link', 'underline-offset-4'];
    }

    #[DataProvider('buttonVariants')]
    public function testButtonVariant(string $variant, string $expected): void
    {
        $html = (string) $this->renderTwigComponent('Button', ['variant' => $variant], content: 'Go');

        self::assertStringContainsString($expected, $html);
        self::assertStringContainsString('<button', $html);
        self::assertStringContainsString('type="button"', $html);
        self::assertStringContainsString('focus-visible:ring-2', $html);
        self::assertStringNotContainsString(' focus:ring', $html);
    }

    public function testButtonRendersAnchorWithHref(): void
    {
        $html = (string) $this->renderTwigComponent('Button', ['href' => '/x'], content: 'Go');

        self::assertStringContainsString('<a', $html);
        self::assertStringContainsString('href="/x"', $html);
        self::assertStringNotContainsString('<button', $html);
    }

    public function testDisabledAnchor(): void
    {
        $html = (string) $this->renderTwigComponent('Button', ['href' => '/x', 'disabled' => true], content: 'Go');

        self::assertStringContainsString('aria-disabled="true"', $html);
        self::assertStringContainsString('tabindex="-1"', $html);
    }

    public function testDisabledButton(): void
    {
        $html = (string) $this->renderTwigComponent('Button', ['disabled' => true, 'type' => 'submit'], content: 'Go');

        self::assertMatchesRegularExpression('/\sdisabled[\s>]/', $html);
        self::assertStringContainsString('type="submit"', $html);
    }

    public function testLoading(): void
    {
        $html = (string) $this->renderTwigComponent('Button', ['loading' => true], content: 'Go');

        self::assertStringContainsString('aria-busy="true"', $html);
        self::assertStringContainsString('<svg', $html);
    }

    public function testInvalidVariantThrows(): void
    {
        $this->expectException(Throwable::class);
        $this->renderTwigComponent('Button', ['variant' => 'primry'], content: 'Go');
    }

    public function testInvalidSizeThrows(): void
    {
        $this->expectException(Throwable::class);
        $this->renderTwigComponent('Button', ['size' => 'huge'], content: 'Go');
    }

    public function testIconSizeRequiresAriaLabel(): void
    {
        $this->expectException(Throwable::class);
        $this->expectExceptionMessage('aria-label');
        $this->renderTwigComponent('Button', ['size' => 'icon'], content: 'x');
    }

    public function testIconSizeWithAriaLabel(): void
    {
        $html = (string) $this->renderTwigComponent('Button', ['size' => 'icon', 'aria-label' => 'Close'], content: 'x');

        self::assertStringContainsString('aria-label="Close"', $html);
        self::assertStringContainsString('size-9', $html);
    }

    public function testCallerClassOverridesDefault(): void
    {
        $html = (string) $this->renderTwigComponent('Button', ['class' => 'bg-destructive', 'data-x' => 'y'], content: 'Go');

        self::assertStringContainsString('bg-destructive', $html);
        self::assertStringNotContainsString('bg-primary ', $html);
        self::assertStringContainsString('data-x="y"', $html);
    }

    public static function badgeVariants(): iterable
    {
        yield ['neutral', 'text-badge-foreground'];
        yield ['muted', 'text-muted-foreground'];
        yield ['brand', 'bg-brand-soft'];
        yield ['success', 'bg-success-soft'];
        yield ['warning', 'bg-warning-soft'];
        yield ['destructive', 'bg-destructive-soft'];
        yield ['unknown', 'text-badge-foreground'];
    }

    #[DataProvider('badgeVariants')]
    public function testBadgeVariant(string $variant, string $expected): void
    {
        $html = (string) $this->renderTwigComponent('Badge', ['variant' => $variant], content: 'New');

        self::assertStringContainsString($expected, $html);
        self::assertStringContainsString('New', $html);
    }

    public function testBadgeOmitsFalseAttributes(): void
    {
        $html = (string) $this->renderTwigComponent('Badge', ['title' => false, 'data-controller' => 'tooltip'], content: 'Admin');

        self::assertStringNotContainsString('title', $html);
        self::assertStringContainsString('data-controller="tooltip"', $html);
    }

    public function testRowAction(): void
    {
        $link = (string) $this->renderTwigComponent('RowAction', ['icon' => 'heroicons:pencil', 'label' => 'Edit', 'href' => '/x']);
        self::assertStringContainsString('<a href="/x"', $link);
        self::assertStringContainsString('title="Edit"', $link);
        self::assertStringContainsString('<span class="sr-only">Edit</span>', $link);
        self::assertStringContainsString('rounded-lg', $link);

        $button = (string) $this->renderTwigComponent('RowAction', ['icon' => 'heroicons:trash', 'label' => 'Delete', 'grouped' => true]);
        self::assertStringContainsString('<button type="submit"', $button);
        self::assertStringContainsString('first:rounded-l-[calc(var(--radius-lg)-1px)]', $button);
    }

    public function testRowActionMergesControllersAndSupportsDestructiveTone(): void
    {
        $html = (string) $this->renderTwigComponent('RowAction', ['icon' => 'heroicons:clipboard', 'label' => 'Copy', 'type' => 'button', 'data-controller' => 'clipboard', 'tone' => 'destructive']);

        self::assertStringContainsString('data-controller="tooltip clipboard"', $html);
        self::assertSame(1, substr_count($html, 'data-controller='));
        self::assertStringContainsString('type="button"', $html);
        self::assertStringContainsString('hover:text-destructive', $html);
    }

    public static function alertVariants(): iterable
    {
        yield ['info', 'bg-info-subtle', 'text-info-icon'];
        yield ['success', 'bg-success-subtle', 'text-success-icon'];
        yield ['warning', 'bg-warning-subtle', 'text-warning-icon'];
        yield ['destructive', 'bg-destructive-subtle', 'text-destructive-icon'];
    }

    #[DataProvider('alertVariants')]
    public function testAlertVariant(string $variant, string $background, string $iconColor): void
    {
        $html = (string) $this->renderTwigComponent('Alert', ['variant' => $variant, 'icon' => 'heroicons:information-circle'], content: 'Hi');

        self::assertStringContainsString($background, $html);
        self::assertStringContainsString($iconColor, $html);
        self::assertStringContainsString('<svg', $html);
    }

    public function testAlertPassesRoleAndOverridesTextColor(): void
    {
        $html = (string) $this->renderTwigComponent('Alert', ['variant' => 'destructive', 'role' => 'alert', 'class' => 'text-destructive-description'], content: 'Hi');

        self::assertStringContainsString('role="alert"', $html);
        self::assertStringContainsString('text-destructive-description', $html);
        self::assertStringNotContainsString('text-destructive-subtle-foreground', $html);
        self::assertStringNotContainsString('<svg', $html);
    }

    public function testCard(): void
    {
        $html = (string) $this->renderTwigComponent('Card', ['class' => 'mt-4'], content: 'Body');

        self::assertStringContainsString('rounded-xl', $html);
        self::assertStringContainsString('bg-card', $html);
        self::assertStringContainsString('mt-4', $html);
        self::assertStringContainsString('p-6 sm:p-8', $html);
        self::assertStringNotContainsString('p-6', (string) $this->renderTwigComponent('Card', ['padding' => 'none'], content: 'Body'));
    }

    public function testLinkCard(): void
    {
        $link = (string) $this->renderTwigComponent('LinkCard', ['href' => '/account', 'class' => 'block']);
        self::assertStringContainsString('<a href="/account"', $link);
        self::assertStringContainsString('hover:border-interactive-hover-border', $link);
        self::assertStringContainsString('block', $link);

        $button = (string) $this->renderTwigComponent('LinkCard', ['tone' => 'destructive']);
        self::assertStringContainsString('<button type="button"', $button);
        self::assertStringContainsString('focus:ring-destructive', $button);
        self::assertStringNotContainsString('focus:ring-ring', $button);
        self::assertStringNotContainsString('<h2', $button);

        $tile = (string) $this->renderTwigComponent('LinkCard', [
            'href' => '/account/settings',
            'tone' => 'muted',
            'icon' => 'heroicons:cog-6-tooth',
            'iconSize' => 'lg',
            'title' => 'Settings',
            'description' => 'Manage your account',
            'descriptionId' => 'settings-desc',
        ], content: '<span>Badge</span>');
        self::assertStringContainsString('aria-describedby="settings-desc"', $tile);
        self::assertStringContainsString('flex flex-col', $tile);
        self::assertStringContainsString('size-16', $tile);
        self::assertStringContainsString('bg-subtle group-hover:bg-muted', $tile);
        self::assertStringContainsString('group-hover:text-label">Settings</h2>', $tile);
        self::assertStringContainsString('<p id="settings-desc" class="text-sm leading-relaxed text-description">Manage your account</p>', $tile);
        self::assertStringContainsString('<span>Badge</span>', $tile);

        $plain = (string) $this->renderTwigComponent('LinkCard', ['href' => '/', 'icon' => 'heroicons:key', 'title' => 'Key']);
        self::assertStringContainsString('size-12', $plain);
        self::assertStringNotContainsString('mt-4 flex grow', $plain);
    }

    public function testInfoCard(): void
    {
        $html = (string) $this->renderTwigComponent('InfoCard', [
            'title' => 'Why?',
            'intro' => 'Short intro',
            'items' => [
                ['text' => 'Benefit'],
                ['text' => 'Limit', 'limit' => true, 'link' => ['href' => '/more', 'label' => 'More']],
            ],
        ]);

        self::assertStringContainsString('Why?', $html);
        self::assertStringContainsString('Short intro', $html);
        self::assertSame(1, substr_count($html, 'text-success-icon'));
        self::assertSame(1, substr_count($html, 'text-warning-icon'));
        self::assertStringContainsString('<a href="/more"', $html);
    }

    public function testCardTitleLevel(): void
    {
        self::assertStringContainsString('<h3', (string) $this->renderTwigComponent('Card:Title', [], content: 'T'));
        self::assertStringContainsString('<h2', (string) $this->renderTwigComponent('Card:Title', ['as' => 'h2'], content: 'T'));
    }

    public function testSectionHeaderAndEmptyStateAndStatCard(): void
    {
        $section = (string) $this->renderTwigComponent('SectionHeader', ['title' => 'S', 'icon' => 'heroicons:key', 'as' => 'h3']);
        self::assertStringContainsString('<h3', $section);
        self::assertStringContainsString('bg-brand-soft', $section);

        $empty = (string) $this->renderTwigComponent('EmptyState', ['title' => 'Nothing', 'icon' => 'heroicons:key']);
        self::assertStringContainsString('Nothing', $empty);

        $smallSection = (string) $this->renderTwigComponent('SectionHeader', ['title' => 'S', 'icon' => 'heroicons:key', 'size' => 'sm', 'tone' => 'warning']);
        self::assertStringContainsString('size-10', $smallSection);
        self::assertStringContainsString('text-lg', $smallSection);
        self::assertStringContainsString('bg-warning-soft', $smallSection);

        $smallEmpty = (string) $this->renderTwigComponent('EmptyState', ['description' => 'None yet', 'icon' => 'heroicons:inbox', 'size' => 'sm']);
        self::assertStringContainsString('py-8', $smallEmpty);
        self::assertStringContainsString('None yet', $smallEmpty);
        self::assertStringNotContainsString('<h3', $smallEmpty);

        self::assertStringContainsString('<a ', (string) $this->renderTwigComponent('StatCard', ['label' => 'L', 'value' => '3', 'href' => '/x']));
        self::assertStringContainsString('<div', (string) $this->renderTwigComponent('StatCard', ['label' => 'L', 'value' => '3']));
    }

    public function testTable(): void
    {
        $html = (string) $this->renderTwigComponent('Table', ['headers' => [['label' => 'Name'], ['label' => 'Act', 'align' => 'right']]], content: '<tr><td>Row</td></tr>');

        self::assertStringContainsString('<th', $html);
        self::assertStringContainsString('text-right', $html);
        self::assertStringContainsString('<tbody class="divide-y divide-border bg-card"><tr><td>Row</td></tr></tbody>', $html);
    }
}
