<?php

declare(strict_types=1);

namespace App\Tests\Mail;

use App\Entity\OpenPgpKey;
use App\Entity\User;
use App\Handler\MailHandler;
use App\Mail\UserKeyExpiredMailer;
use App\Service\SettingsService;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

class UserKeyExpiredMailerTest extends TestCase
{
    public function testSendContainsAllLocalesAndSubstitutesPlaceholders(): void
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')
            ->willReturnCallback(static fn (string $id, array $parameters, ?string $domain, ?string $locale): string => match ($id) {
                'mail.key-expired-body' => sprintf(
                    '%s body email=%s exp=[%s] url=%s project=%s',
                    $locale,
                    $parameters['%email%'],
                    $parameters['%expiration_date%'],
                    $parameters['%openpgp_url%'],
                    $parameters['%project_name%'],
                ),
                'mail.key-expired-subject' => $locale.' subject '.$parameters['%email%'],
                default => 'unexpected',
            });

        $handler = $this->createMock(MailHandler::class);
        $handler->expects(self::once())
            ->method('send')
            ->with(
                'user@example.org',
                "en body email=user@example.org exp=[2026-01-15] url=https://app.example.org/openpgp project=Test Project\n\n--\n\nde body email=user@example.org exp=[2026-01-15] url=https://app.example.org/openpgp project=Test Project\n",
                'en subject user@example.org / de subject user@example.org',
            );

        $key = new OpenPgpKey();
        $key->setEmail('user@example.org');
        $key->setKeyExpireTime(new DateTimeImmutable('2026-01-15 12:00:00'));

        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/openpgp');

        $this->mailer($handler, $translator, 'https://app.example.org/', $urlGenerator)
            ->sendToUser(new User('user@example.org'), $key);
    }

    public function testSendLeavesExpirationDateEmptyWhenKeyHasNoExpireTime(): void
    {
        $translator = $this->createStub(TranslatorInterface::class);
        $translator->method('trans')
            ->willReturnCallback(static fn (string $id, array $parameters, ?string $domain, ?string $locale): string => match ($id) {
                'mail.key-expired-body' => sprintf(
                    '%s body exp=[%s] url=%s',
                    $locale,
                    $parameters['%expiration_date%'],
                    $parameters['%openpgp_url%'],
                ),
                'mail.key-expired-subject' => $locale.' subject',
                default => 'unexpected',
            });

        $handler = $this->createMock(MailHandler::class);
        $handler->expects(self::once())
            ->method('send')
            ->with(
                'user@example.org',
                "en body exp=[] url=https://app.example.org/openpgp\n\n--\n\nde body exp=[] url=https://app.example.org/openpgp\n",
                'en subject / de subject',
            );

        $key = new OpenPgpKey();
        $key->setEmail('user@example.org');

        $urlGenerator = $this->createStub(UrlGeneratorInterface::class);
        $urlGenerator->method('generate')->willReturn('/openpgp');

        $this->mailer($handler, $translator, 'https://app.example.org', $urlGenerator)
            ->sendToUser(new User('user@example.org'), $key);
    }

    private function mailer(
        MailHandler $handler,
        TranslatorInterface $translator,
        string $appUrl,
        UrlGeneratorInterface $urlGenerator,
    ): UserKeyExpiredMailer {
        $settings = $this->createStub(SettingsService::class);
        $settings->method('get')->willReturnMap([
            ['app_url', null, $appUrl],
            ['project_name', null, 'Test Project'],
        ]);

        return new UserKeyExpiredMailer($handler, $translator, $settings, $urlGenerator);
    }
}
