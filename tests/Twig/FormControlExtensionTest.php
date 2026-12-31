<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use App\Twig\FormControlExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Contracts\Translation\TranslatorInterface;

class FormControlExtensionTest extends TestCase
{
    private function createExtension(): FormControlExtension
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id, array $parameters = [], ?string $domain = null): string => sprintf('%s[%s]', $id, $domain ?? 'messages')
        );

        return new FormControlExtension($translator);
    }

    public function testAddsIdNameAndState(): void
    {
        $attributes = $this->createExtension()->controlAttributes([
            'attr' => ['data-x' => 'y', 'class' => 'w-full', 'suffix' => '@example.org', 'size' => 10],
            'id' => 'f_name',
            'full_name' => 'f[name]',
            'required' => true,
            'disabled' => false,
        ]);

        self::assertSame(['data-x' => 'y', 'id' => 'f_name', 'name' => 'f[name]', 'required' => true], $attributes);
    }

    public function testTranslatesPlaceholderAndTitle(): void
    {
        $attributes = $this->createExtension()->controlAttributes([
            'attr' => ['placeholder' => 'form.name', 'title' => 'form.hint', 'aria-label' => 'raw'],
            'translation_domain' => 'validators',
        ]);

        self::assertSame('form.name[validators]', $attributes['placeholder']);
        self::assertSame('form.hint[validators]', $attributes['title']);
        self::assertSame('raw', $attributes['aria-label']);
    }

    public function testSkipsTranslationWhenDisabled(): void
    {
        $attributes = $this->createExtension()->controlAttributes([
            'attr' => ['placeholder' => 'literal'],
            'translation_domain' => false,
        ]);

        self::assertSame('literal', $attributes['placeholder']);
    }

    public function testMergesExtraAttributes(): void
    {
        $attributes = $this->createExtension()->controlAttributes(['id' => 'f_a', 'full_name' => 'f[a]'], ['value' => '1', 'checked' => true]);

        self::assertSame('1', $attributes['value']);
        self::assertTrue($attributes['checked']);
    }
}
