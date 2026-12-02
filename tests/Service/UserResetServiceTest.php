<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\AppPassword;
use App\Entity\User;
use App\Entity\WebauthnCredential;
use App\Event\UserEvent;
use App\Handler\MailCryptKeyHandler;
use App\Handler\RecoveryTokenHandler;
use App\Helper\PasswordUpdater;
use App\Repository\AppPasswordRepository;
use App\Service\SettingsService;
use App\Service\UserResetService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\MockObject\Stub;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;

class UserResetServiceTest extends TestCase
{
    private EntityManagerInterface&Stub $manager;
    private PasswordUpdater&Stub $passwordUpdater;
    private MailCryptKeyHandler&Stub $mailCryptKeyHandler;
    private RecoveryTokenHandler&Stub $recoveryTokenHandler;
    private EventDispatcherInterface&Stub $eventDispatcher;

    protected function setUp(): void
    {
        $this->manager = $this->createStub(EntityManagerInterface::class);
        $this->passwordUpdater = $this->createStub(PasswordUpdater::class);
        $this->mailCryptKeyHandler = $this->createStub(MailCryptKeyHandler::class);
        $this->recoveryTokenHandler = $this->createStub(RecoveryTokenHandler::class);
        $this->eventDispatcher = $this->createStub(EventDispatcherInterface::class);
    }

    private function createService(int $mailCryptEnv): UserResetService
    {
        return new UserResetService(
            $this->manager,
            $this->passwordUpdater,
            $this->mailCryptKeyHandler,
            $this->recoveryTokenHandler,
            $this->eventDispatcher,
            $this->createSettingsServiceStub($mailCryptEnv),
        );
    }

    private function createSettingsServiceStub(int $mailCrypt = 0): SettingsService&Stub
    {
        $settingsService = $this->createStub(SettingsService::class);
        $settingsService->method('get')->willReturn($mailCrypt);

        return $settingsService;
    }

    public function testResetUserUpdatesPassword(): void
    {
        $user = new User('user@example.org');
        $password = 'newSecurePassword123';

        $passwordUpdater = $this->createMock(PasswordUpdater::class);
        $passwordUpdater
            ->expects($this->once())
            ->method('updatePassword')
            ->with($user, $password);

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager
            ->expects($this->once())
            ->method('flush');

        $service = new UserResetService(
            $manager,
            $passwordUpdater,
            $this->mailCryptKeyHandler,
            $this->recoveryTokenHandler,
            $this->eventDispatcher,
            $this->createSettingsServiceStub(),
        );

        $service->resetUser($user, $password);
    }

    public function testResetUserDeletesAppPasswords(): void
    {
        $user = new User('user@example.org');

        $appPasswordRepository = $this->createMock(AppPasswordRepository::class);
        $appPasswordRepository->expects($this->once())->method('removeByUser')->with($user);

        $this->manager->method('getRepository')->willReturnMap([[AppPassword::class, $appPasswordRepository]]);

        $this->createService(0)->resetUser($user, 'password123');
    }

    public function testResetUserClearsTotpSettings(): void
    {
        $service = $this->createService(0);
        $user = new User('user@example.org');
        $user->setTotpSecret('secret');
        $user->setTotpConfirmed(true);
        $user->setTotpBackupCodes(['123456', '654321']);

        $service->resetUser($user, 'password123');

        self::assertFalse($user->getTotpConfirmed());
        self::assertNull($user->getTotpSecret());
        self::assertEmpty($user->getTotpBackupCodes());
        self::assertFalse($user->isTotpAuthenticationEnabled());
    }

    public function testResetUserRemovesSecurityKeys(): void
    {
        $user = new User('user@example.org');
        $user->getWebauthnCredentials()->add(new WebauthnCredential($user, 'YubiKey', 'credential-id', 'public-key', 'user-handle', 0, ['usb'], '00000000-0000-0000-0000-000000000000', 'none', false, false, false));

        $this->createService(0)->resetUser($user, 'password123');

        self::assertCount(0, $user->getWebauthnCredentials());
        self::assertFalse($user->isTwofactorEnabled());
    }

    public function testResetUserWithMailCryptRegeneratesKeysAndRecoveryToken(): void
    {
        $user = new User('user@example.org');
        $password = 'newSecurePassword123';

        $mailCryptKeyHandler = $this->createMock(MailCryptKeyHandler::class);
        $mailCryptKeyHandler
            ->expects($this->once())
            ->method('create')
            ->with($user, $password, true);

        $recoveryTokenHandler = $this->createMock(RecoveryTokenHandler::class);
        $recoveryTokenHandler
            ->expects($this->once())
            ->method('create')
            ->with($user)
            ->willReturnCallback(static function (User $user): void {
                $user->setPlainRecoveryToken('generated-recovery-token');
            });

        $service = new UserResetService(
            $this->manager,
            $this->passwordUpdater,
            $mailCryptKeyHandler,
            $recoveryTokenHandler,
            $this->eventDispatcher,
            $this->createSettingsServiceStub(2),
        );

        $recoveryToken = $service->resetUser($user, $password);

        self::assertEquals('generated-recovery-token', $recoveryToken);
    }

    #[TestWith([true])]
    #[TestWith([false])]
    public function testResetUserWithOptionalMailCryptRegeneratesExistingKey(bool $mailCryptEnabled): void
    {
        $user = new User('user@example.org');
        $user->setMailCryptSecretBox('old-secret-box');
        $user->setMailCryptEnabled($mailCryptEnabled);
        $password = 'newSecurePassword123';

        $mailCryptKeyHandler = $this->createMock(MailCryptKeyHandler::class);
        $mailCryptKeyHandler
            ->expects($this->once())
            ->method('create')
            ->with($user, $password, $mailCryptEnabled);

        $recoveryTokenHandler = $this->createMock(RecoveryTokenHandler::class);
        $recoveryTokenHandler
            ->expects($this->once())
            ->method('create')
            ->with($user)
            ->willReturnCallback(static function (User $user): void {
                $user->setPlainRecoveryToken('generated-recovery-token');
            });

        $service = new UserResetService(
            $this->manager,
            $this->passwordUpdater,
            $mailCryptKeyHandler,
            $recoveryTokenHandler,
            $this->eventDispatcher,
            $this->createSettingsServiceStub(1),
        );

        self::assertEquals('generated-recovery-token', $service->resetUser($user, $password));
    }

    public function testResetUserWithOptionalMailCryptKeyDecryptsWithNewPassword(): void
    {
        $mailCryptKeyHandler = new MailCryptKeyHandler($this->manager);
        $user = new User('user@example.org');
        $mailCryptKeyHandler->create($user, 'oldPassword', true);
        $user->eraseCredentials();

        $service = new UserResetService(
            $this->manager,
            $this->passwordUpdater,
            $mailCryptKeyHandler,
            new RecoveryTokenHandler($this->manager),
            $this->eventDispatcher,
            $this->createSettingsServiceStub(1),
        );
        $service->resetUser($user, 'newPassword');

        self::assertNotEmpty($mailCryptKeyHandler->decrypt($user, 'newPassword'));
    }

    public function testResetUserWithOptionalMailCryptWithoutKeyDoesNotCreateKey(): void
    {
        $user = new User('user@example.org');

        $mailCryptKeyHandler = $this->createMock(MailCryptKeyHandler::class);
        $mailCryptKeyHandler
            ->expects($this->never())
            ->method('create');

        $service = new UserResetService(
            $this->manager,
            $this->passwordUpdater,
            $mailCryptKeyHandler,
            $this->recoveryTokenHandler,
            $this->eventDispatcher,
            $this->createSettingsServiceStub(1),
        );

        self::assertNull($service->resetUser($user, 'newSecurePassword123'));
    }

    public function testResetUserWithoutMailCryptDoesNotRegenerateKeys(): void
    {
        $user = new User('user@example.org');
        $password = 'newSecurePassword123';

        $mailCryptKeyHandler = $this->createMock(MailCryptKeyHandler::class);
        $mailCryptKeyHandler
            ->expects($this->never())
            ->method('create');

        $recoveryTokenHandler = $this->createMock(RecoveryTokenHandler::class);
        $recoveryTokenHandler
            ->expects($this->never())
            ->method('create');

        $service = new UserResetService(
            $this->manager,
            $this->passwordUpdater,
            $mailCryptKeyHandler,
            $recoveryTokenHandler,
            $this->eventDispatcher,
            $this->createSettingsServiceStub(),
        );

        $recoveryToken = $service->resetUser($user, $password);

        self::assertNull($recoveryToken);
    }

    public function testResetUserErasesCredentials(): void
    {
        $service = $this->createService(0);
        $user = new User('user@example.org');
        $user->setPlainMailCryptPrivateKey('secretPrivateKey');
        $user->setPlainRecoveryToken('secretRecoveryToken');

        $service->resetUser($user, 'newPassword123');

        self::assertNull($user->getPlainMailCryptPrivateKey());
        self::assertNull($user->getPlainRecoveryToken());
    }

    public function testResetUserFlushesEntityManager(): void
    {
        $user = new User('user@example.org');

        $manager = $this->createMock(EntityManagerInterface::class);
        $manager
            ->expects($this->once())
            ->method('flush');

        $service = new UserResetService(
            $manager,
            $this->passwordUpdater,
            $this->mailCryptKeyHandler,
            $this->recoveryTokenHandler,
            $this->eventDispatcher,
            $this->createSettingsServiceStub(),
        );

        $service->resetUser($user, 'password123');
    }

    public function testResetUserDispatchesUserRestoredEventWhenNotDeleted(): void
    {
        $user = new User('user@example.org');
        // User is not deleted (default state)

        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher
            ->expects($this->once())
            ->method('dispatch')
            ->with(
                $this->callback(static fn ($event) => $event instanceof UserEvent && $event->getUser() === $user),
                UserEvent::USER_RESET
            );

        $service = new UserResetService(
            $this->manager,
            $this->passwordUpdater,
            $this->mailCryptKeyHandler,
            $this->recoveryTokenHandler,
            $eventDispatcher,
            $this->createSettingsServiceStub(),
        );

        $service->resetUser($user, 'password123');
    }

    public function testResetUserDoesNotDispatchEventWhenDeleted(): void
    {
        $user = new User('user@example.org');
        $user->setDeleted(true);

        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher
            ->expects($this->never())
            ->method('dispatch');

        $service = new UserResetService(
            $this->manager,
            $this->passwordUpdater,
            $this->mailCryptKeyHandler,
            $this->recoveryTokenHandler,
            $eventDispatcher,
            $this->createSettingsServiceStub(),
        );

        $service->resetUser($user, 'password123');
    }
}
