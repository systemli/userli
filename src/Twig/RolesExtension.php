<?php

declare(strict_types=1);

namespace App\Twig;

use App\Enum\Roles;
use Symfony\Contracts\Translation\TranslatorInterface;
use Twig\Attribute\AsTwigFunction;

final readonly class RolesExtension
{
    public function __construct(
        private TranslatorInterface $translator,
    ) {
    }

    /**
     * Returns the translated label of a role (e.g. ROLE_DOMAIN_ADMIN -> "Domain admin").
     */
    #[AsTwigFunction(name: 'role_label')]
    public function roleLabel(string $role): string
    {
        $key = Roles::labelKey($role);
        $label = $this->translator->trans($key);

        // Unknown role: fall back to the raw role name
        return $label === $key ? $role : $label;
    }

    /**
     * Returns the translated description of a role, or null if the role has none.
     */
    #[AsTwigFunction(name: 'role_description')]
    public function roleDescription(string $role): ?string
    {
        $key = Roles::descriptionKey($role);

        return $key === null ? null : $this->translator->trans($key);
    }
}
