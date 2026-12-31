<?php

declare(strict_types=1);

namespace App\Twig\Components;

use InvalidArgumentException;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;
use Symfony\UX\TwigComponent\Attribute\PreMount;

#[AsTwigComponent]
final class Button
{
    private const string BASE = "inline-flex shrink-0 items-center justify-center whitespace-nowrap rounded-lg font-medium transition-colors duration-200 outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 focus-visible:ring-offset-card disabled:cursor-not-allowed disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4";

    private const array VARIANTS = [
        'default' => 'bg-primary text-primary-foreground hover:bg-primary-hover',
        'outline' => 'border border-input bg-input-background text-label hover:bg-input-hover',
        'destructive' => 'bg-destructive-solid text-destructive-solid-foreground hover:bg-destructive-solid-hover',
        'success' => 'bg-success-solid text-success-solid-foreground hover:bg-success-solid-hover',
        'ghost' => 'hover:bg-accent hover:text-accent-foreground',
        'link' => 'text-link underline-offset-4 hover:underline',
    ];

    private const array SIZES = [
        'sm' => 'gap-1 px-3 py-1.5 text-sm',
        'default' => 'gap-2 px-4 py-2 text-base',
        'lg' => 'gap-2 px-6 py-3 text-base',
        'icon' => 'size-9',
    ];

    /**
     * The outline border adds 2px, so outline buttons drop 1px of vertical
     * padding to line up with filled buttons of the same size.
     */
    private const array OUTLINE_SIZES = [
        'sm' => 'gap-1 px-3 py-[5px] text-sm',
        'default' => 'gap-2 px-4 py-[7px] text-base',
        'lg' => 'gap-2 px-6 py-[11px] text-base',
        'icon' => 'size-9',
    ];

    public string $variant = 'default';

    public string $size = 'default';

    public ?string $href = null;

    public string $type = 'button';

    public bool $disabled = false;

    public bool $loading = false;

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    #[PreMount]
    public function validate(array $data): array
    {
        $resolver = new OptionsResolver();
        $resolver->setDefined(['variant', 'size', 'href', 'type', 'disabled', 'loading']);
        $resolver->setAllowedValues('variant', array_keys(self::VARIANTS));
        $resolver->setAllowedValues('size', array_keys(self::SIZES));
        $resolver->setAllowedValues('type', ['button', 'submit', 'reset']);
        $resolver->setAllowedTypes('href', ['null', 'string']);
        $resolver->setAllowedTypes('disabled', 'bool');
        $resolver->setAllowedTypes('loading', 'bool');

        $known = array_intersect_key($data, array_flip(['variant', 'size', 'href', 'type', 'disabled', 'loading']));
        $resolved = $resolver->resolve($known);

        if (($resolved['size'] ?? 'default') === 'icon'
            && '' === trim((string) ($data['aria-label'] ?? ''))) {
            throw new InvalidArgumentException('Button with size "icon" requires an "aria-label" attribute.');
        }

        return $resolved + $data;
    }

    public function tag(): string
    {
        return null !== $this->href ? 'a' : 'button';
    }

    public function classes(): string
    {
        $sizes = 'outline' === $this->variant ? self::OUTLINE_SIZES : self::SIZES;

        return self::BASE.' '.self::VARIANTS[$this->variant].' '.$sizes[$this->size];
    }
}
