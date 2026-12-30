<?php

declare(strict_types=1);

namespace App\Handler;

use App\Entity\AppPassword;
use App\Entity\User;
use App\Exception\DecryptionFailedException;
use App\Model\CryptoSecret;
use App\Model\MailCryptKeyPair;
use Doctrine\ORM\EntityManagerInterface;
use Exception;
use Symfony\Component\Process\InputStream;
use Symfony\Component\Process\Process;

use const OPENSSL_KEYTYPE_EC;

final readonly class MailCryptKeyHandler
{
    // Use elliptic curve type 'secp521r1' for MailCrypt keys
    private const int MAIL_CRYPT_PRIVATE_KEY_TYPE = OPENSSL_KEYTYPE_EC;

    private const string MAIL_CRYPT_CURVE_NAME = 'secp521r1';

    public const string MESSAGE_OPENSSL_EXITED_UNSUCCESSFULLY = 'Transforming key to PKCS#8 with OpenSSL failed. OpenSSL exited unsuccessfully: ';

    public const string MESSAGE_OPENSSL_OUTPUT_INVALID = 'Transforming key to PKCS#8 with OpenSSL failed. OpenSSL output is no valid PKCS#8 key: ';

    public const string MESSAGE_SECRET_IS_NULL = 'secret should not be null';

    public const string MESSAGE_DECRYPTION_FAILED = 'decryption of mailCryptSecretBox failed';

    public function __construct(private EntityManagerInterface $manager)
    {
    }

    /**
     * @throws Exception
     */
    public function toPkcs8(string $privateKey): string
    {
        // Unfortunately, there doesn't seem to be a way to transform elliptic curve
        // keys from traditional PEM to PKCS#8 format within PHP yet. The OpenSSL
        // extension doesn't support PKCS#8 format and phpseclib doesn't support elliptic
        // curves.
        //
        // Invoke `openssl pkey` system process to transform the EC key to PKCS#8 format

        // Console commands may be started from a directory the current user can't access,
        // so don't inherit the working directory
        $process = new Process(['openssl', 'pkey'], '/');
        $inputStream = new InputStream();
        $process->setInput($inputStream);
        $process->start();

        $inputStream->write($privateKey);
        $inputStream->close();

        $process->wait();

        sodium_memzero($privateKey);

        if (!$process->isSuccessful()) {
            throw new Exception(self::MESSAGE_OPENSSL_EXITED_UNSUCCESSFULLY.$process->getErrorOutput());
        }

        if (!str_starts_with($process->getOutput(), '-----BEGIN PRIVATE KEY-----')) {
            throw new Exception(self::MESSAGE_OPENSSL_OUTPUT_INVALID.$process->getOutput());
        }

        return $process->getOutput();
    }

    /**
     * @throws Exception
     */
    public function create(User $user, string $password, ?bool $mailCryptEnable = false): void
    {
        $pKey = openssl_pkey_new([
            'private_key_type' => self::MAIL_CRYPT_PRIVATE_KEY_TYPE,
            'curve_name' => self::MAIL_CRYPT_CURVE_NAME,
        ]);
        openssl_pkey_export($pKey, $privateKey);
        $privateKey = base64_encode($this->toPkcs8($privateKey));
        $keyPair = new MailCryptKeyPair($privateKey, base64_encode((string) openssl_pkey_get_details($pKey)['key']));
        sodium_memzero($privateKey);

        $mailCryptSecretBox = CryptoSecretHandler::create($keyPair->getPrivateKey(), $password);
        $user->setMailCryptPublicKey($keyPair->getPublicKey());
        $user->setMailCryptSecretBox($mailCryptSecretBox->encode());
        $user->setPlainMailCryptPrivateKey($keyPair->getPrivateKey());

        // Clear variables with confidential content from memory
        $keyPair->erase();

        if (true === $mailCryptEnable) {
            $user->setMailCryptEnabled(true);

            // Webmail credentials created without a key carry no key copy, which Dovecot now needs
            if (null !== $user->getId()) {
                $this->manager->getRepository(AppPassword::class)->removeWebmailCredentialsByUser($user);
            }
        }

        $this->manager->flush();
    }

    /**
     * @throws Exception
     */
    public function update(User $user, string $oldPassword, string $newPassword): void
    {
        if (null === $secret = $user->getMailCryptSecretBox()) {
            throw new Exception(self::MESSAGE_SECRET_IS_NULL);
        }

        if (null === $privateKey = CryptoSecretHandler::decrypt(CryptoSecret::decode($secret), $oldPassword)) {
            throw new DecryptionFailedException(self::MESSAGE_DECRYPTION_FAILED);
        }

        $this->updateWithPrivateKey($user, $privateKey, $newPassword);
    }

    /**
     * @throws Exception
     */
    public function updateWithPrivateKey(User $user, string $privateKey, string $password): void
    {
        $secretBox = CryptoSecretHandler::create($privateKey, $password);
        $user->setMailCryptSecretBox($secretBox->encode());

        $this->manager->flush();
    }

    /**
     * @throws Exception
     */
    public function decrypt(User $user, string $password): string
    {
        if (null === $secret = $user->getMailCryptSecretBox()) {
            throw new Exception(self::MESSAGE_SECRET_IS_NULL);
        }

        if (null === $privateKey = CryptoSecretHandler::decrypt(CryptoSecret::decode($secret), $password)) {
            throw new DecryptionFailedException(self::MESSAGE_DECRYPTION_FAILED);
        }

        sodium_memzero($password);

        return $privateKey;
    }
}
