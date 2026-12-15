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
    private const string BASE = "inline-flex shrink-0 items-center justify-center gap-2 whitespace-nowrap rounded-md text-sm font-medium transition-colors outline-none focus-visible:ring-2 focus-visible:ring-ring/50 focus-visible:ring-offset-2 focus-visible:ring-offset-background disabled:pointer-events-none disabled:opacity-50 aria-disabled:pointer-events-none aria-disabled:opacity-50 [&_svg]:pointer-events-none [&_svg]:shrink-0 [&_svg:not([class*='size-'])]:size-4";

    private const array VARIANTS = [
        'default' => 'bg-primary text-primary-foreground shadow-xs hover:bg-primary/90',
        'secondary' => 'bg-secondary text-secondary-foreground shadow-xs hover:bg-secondary/80',
        'outline' => 'border border-input bg-background shadow-xs hover:bg-accent hover:text-accent-foreground',
        'ghost' => 'hover:bg-accent hover:text-accent-foreground',
        'destructive' => 'bg-destructive text-destructive-foreground shadow-xs hover:bg-destructive/90',
        'link' => 'text-primary underline-offset-4 hover:underline',
    ];

    private const array SIZES = [
        'sm' => 'h-8 gap-1.5 rounded-md px-3 text-xs',
        'default' => 'h-9 px-4 py-2',
        'lg' => 'h-10 rounded-md px-6',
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
        return self::BASE.' '.self::VARIANTS[$this->variant].' '.self::SIZES[$this->size];
    }
}
