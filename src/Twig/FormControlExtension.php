<?php

declare(strict_types=1);

namespace App\Twig;

use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFunction;

/**
 * Builds the attributes the form theme (templates/Form/fields.html.twig) passes
 * to the control components (<twig:Input>, <twig:Select>, ...).
 */
final readonly class FormControlExtension
{
    /** Theme-only options or attributes that the components handle themselves. */
    private const array SKIPPED = ['class', 'suffix', 'size'];

    private const array TRANSLATED = ['placeholder', 'title'];

    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * Returns id, name, state and the caller's attributes of the current form
     * block, with placeholder and title translated like Symfony's widget_attributes.
     *
     * @param array<string, mixed> $context the form block context
     * @param array<string, mixed> $extra   attributes to add (e.g. value, checked)
     *
     * @return array<string, mixed>
     */
    #[AsTwigFunction(name: 'form_control_attributes', needsContext: true)]
    public function controlAttributes(array $context, array $extra = []): array
    {
        /** @var array<string, mixed> $attr */
        $attr = $context['attr'] ?? [];
        $attributes = array_diff_key($attr, array_flip(self::SKIPPED));
        $attributes['id'] = $context['id'] ?? null;
        $attributes['name'] = $context['full_name'] ?? null;

        if (true === ($context['required'] ?? false)) {
            $attributes['required'] = true;
        }

        if (true === ($context['disabled'] ?? false)) {
            $attributes['disabled'] = true;
        }

        $domain = $context['translation_domain'] ?? null;
        if (false !== $domain) {
            /** @var array<string, string> $parameters */
            $parameters = $context['attr_translation_parameters'] ?? [];
            foreach (self::TRANSLATED as $key) {
                if (isset($attributes[$key]) && is_string($attributes[$key])) {
                    $attributes[$key] = $this->translator->trans($attributes[$key], $parameters, is_string($domain) ? $domain : null);
                }
            }
        }

        return array_merge($attributes, $extra);
    }
}
