<?php

declare(strict_types=1);

namespace App\Tests\Handler;

use App\Entity\AppPassword;
use App\Entity\User;
use App\Exception\DecryptionFailedException;
use App\Handler\MailCryptKeyHandler;
use App\Repository\AppPasswordRepository;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use PHPUnit\Framework\TestCase;

use const OPENSSL_KEYTYPE_EC;

class MailCryptKeyHandlerTest extends TestCase
{
    private function createHandler(): MailCryptKeyHandler
    {
        $manager = $this->createStub(EntityManagerInterface::class);

        return new MailCryptKeyHandler($manager);
    }

    public function testToPkcs8ExceptionOpenSSLFailed(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage(MailCryptKeyHandler::MESSAGE_OPENSSL_EXITED_UNSUCCESSFULLY);
        $handler = $this->createHandler();
        $privateKey = 'brokenKey';
        $handler->toPkcs8($privateKey);
    }

    public function testToPkcs8(): void
    {
        $handler = $this->createHandler();
        $privateKey = '-----BEGIN PRIVATE KEY-----
MIHuAgEAMBAGByqGSM49AgEGBSuBBAAjBIHWMIHTAgEBBEIAa4qR1Piudflk83H4
7IWtnstO4B3ZCKdUhFM0AezKqG6+6O1twrIG/jkyv0fo5e6PX0mUKWHv68bLgQJ5
7QB+bl2hgYkDgYYABABI4CbKXvsVOCCA2B0K0FYANYBKThdSsu0XNWfSGoUKEtxo
rBwSl9vwP07FpF2sTe9tVpbBIw8VPjLTJcS12Me+ygFZUnJRHuebAq+0ANkJ9rMw
CdopzBsl2M8eQEw4S7yNMnC+Za7wS0+khKiW0zr6V/tzATnh9mJHcIa9u2iJFxSq
UQ==
-----END PRIVATE KEY-----';
        $privateKeyPkcs8 = $handler->toPkcs8($privateKey);

        self::assertNotEmpty($privateKeyPkcs8);
        self::assertStringStartsWith('-----BEGIN PRIVATE KEY-----', $privateKeyPkcs8);
    }

    public function testToPkcs8DoesNotDependOnWorkingDirectory(): void
    {
        $originalDirectory = getcwd();
        $directory = sys_get_temp_dir().'/userli_'.bin2hex(random_bytes(8));
        mkdir($directory);
        chdir($directory);
        // A removed directory is unusable for root as well, unlike one without permissions
        rmdir($directory);

        try {
            $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_EC, 'curve_name' => 'secp521r1']);
            openssl_pkey_export($key, $privateKey);

            self::assertStringStartsWith('-----BEGIN PRIVATE KEY-----', $this->createHandler()->toPkcs8($privateKey));
        } finally {
            chdir($originalDirectory);
        }
    }

    public function testCreate(): void
    {
        $handler = $this->createHandler();
        $user = new User('test@example.org');
        $handler->create($user, 'password');

        self::assertNotEmpty($user->getMailCryptPublicKey());
        self::assertNotEmpty($user->getMailCryptSecretBox());
        self::assertNotEmpty($user->getPlainMailCryptPrivateKey());
    }

    public function testCreateWithMailCryptEnableRemovesWebmailCredentials(): void
    {
        $user = new User('test@example.org');
        $user->setId(1);

        $appPasswordRepository = $this->createMock(AppPasswordRepository::class);
        $appPasswordRepository->expects($this->once())->method('removeWebmailCredentialsByUser')->with($user);

        $manager = $this->createStub(EntityManagerInterface::class);
        $manager->method('getRepository')->willReturnMap([[AppPassword::class, $appPasswordRepository]]);

        new MailCryptKeyHandler($manager)->create($user, 'password', true);
    }

    public function testUpdateExceptionNullSecret(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage(MailCryptKeyHandler::MESSAGE_SECRET_IS_NULL);
        $handler = $this->createHandler();
        $user = new User('test@example.org');
        $handler->update($user, 'oldPassword', 'newPassword');
    }

    public function testUpdateExceptionDecryptionFailed(): void
    {
        $this->expectException(DecryptionFailedException::class);
        $this->expectExceptionMessage(MailCryptKeyHandler::MESSAGE_DECRYPTION_FAILED);
        $handler = $this->createHandler();
        $user = new User('test@example.org');
        $handler->create($user, 'password');

        $handler->update($user, 'wrongPassword', 'newPassword');
    }

    public function testUpdate(): void
    {
        $handler = $this->createHandler();
        $user = new User('test@example.org');
        $handler->create($user, 'password');
        $secret = $user->getMailCryptSecretBox();

        $handler->update($user, 'password', 'newPassword');

        self::assertNotEquals($secret, $user->getMailCryptSecretBox());
        self::assertNotEmpty($handler->decrypt($user, 'newPassword'));
    }

    public function testUpdateWithPrivateKey(): void
    {
        $handler = $this->createHandler();
        $user = new User('test@example.org');
        $handler->create($user, 'password');
        $secret = $user->getMailCryptSecretBox();

        $handler->updateWithPrivateKey($user, $secret, 'new_password');

        self::assertNotEquals($secret, $user->getMailCryptSecretBox());
        self::assertNotEmpty($handler->decrypt($user, 'new_password'));
    }

    public function testDecryptExceptionNullSecret(): void
    {
        $this->expectException(Exception::class);
        $this->expectExceptionMessage(MailCryptKeyHandler::MESSAGE_SECRET_IS_NULL);
        $handler = $this->createHandler();
        $user = new User('test@example.org');

        $handler->decrypt($user, 'password');
    }

    public function testDecryptExceptionDecryptionFailed(): void
    {
        $this->expectException(DecryptionFailedException::class);
        $this->expectExceptionMessage(MailCryptKeyHandler::MESSAGE_DECRYPTION_FAILED);
        $handler = $this->createHandler();
        $user = new User('test@example.org');
        $handler->create($user, 'password');
        $handler->decrypt($user, 'wrong_password');
    }

    public function testDecrypt(): void
    {
        $handler = $this->createHandler();
        $user = new User('test@example.org');
        $handler->create($user, 'password');

        self::assertNotNull($handler->decrypt($user, 'password'));
    }
}
