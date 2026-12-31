<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use App\Enum\Roles;
use App\Twig\RolesExtension;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;
use Symfony\Contracts\Translation\TranslatorInterface;

class RolesExtensionTest extends TestCase
{
    private function createExtension(array $translations = []): RolesExtension
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')->willReturnCallback(
            static fn (string $id): string => $translations[$id] ?? $id
        );

        return new RolesExtension($translator);
    }

    public function testRoleLabelUsesTranslation(): void
    {
        $extension = $this->createExtension(['roles.domain_admin.label' => 'Domain administrator']);

        self::assertSame('Domain administrator', $extension->roleLabel(Roles::DOMAIN_ADMIN));
    }

    public function testRoleLabelFallsBackToRawRole(): void
    {
        self::assertSame('ROLE_CUSTOM', $this->createExtension()->roleLabel('ROLE_CUSTOM'));
    }

    public function testRoleDescription(): void
    {
        $extension = $this->createExtension(['admin.user.roles_info.spam' => 'Restricted']);

        self::assertSame('Restricted', $extension->roleDescription(Roles::SPAM));
        self::assertNull($extension->roleDescription(Roles::USER));
    }

    public function testLabelAndDescriptionKeys(): void
    {
        self::assertSame('roles.user.label', Roles::labelKey(Roles::USER));
        self::assertSame('roles.domain_admin.label', Roles::labelKey(Roles::DOMAIN_ADMIN));
        self::assertSame('admin.user.roles_info.multiplier', Roles::descriptionKey(Roles::MULTIPLIER));
        self::assertNull(Roles::descriptionKey(Roles::USER));
    }

    public function testAllRolesHaveTranslations(): void
    {
        $en = Yaml::parseFile(dirname(__DIR__, 2).'/default_translations/en/messages.en.yml');
        $de = Yaml::parseFile(dirname(__DIR__, 2).'/default_translations/de/messages.de.yml');

        foreach (Roles::getAll() as $role) {
            $slug = strtolower(substr($role, 5));
            self::assertNotEmpty($en['roles'][$slug]['label'] ?? null, $role.' en');
            self::assertNotEmpty($de['roles'][$slug]['label'] ?? null, $role.' de');
        }
    }
}
