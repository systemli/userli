<?php

declare(strict_types=1);

namespace App\Tests\Functional;

use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class ThemeStylesheetTest extends WebTestCase
{
    protected function tearDown(): void
    {
        unset($_ENV['APP_THEME_STYLESHEET'], $_SERVER['APP_THEME_STYLESHEET']);
        parent::tearDown();
    }

    public function testLoadsConfiguredThemeAfterAppStylesheet(): void
    {
        $_ENV['APP_THEME_STYLESHEET'] = $_SERVER['APP_THEME_STYLESHEET'] = '/theme/custom.css';
        $client = static::createClient();
        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        $hrefs = $client->getCrawler()->filter('head link[rel="stylesheet"]')->extract(['href']);
        self::assertSame('/theme/custom.css', end($hrefs));
    }

    public function testNoThemeByDefault(): void
    {
        $client = static::createClient();
        $client->request('GET', '/login');

        self::assertResponseIsSuccessful();
        self::assertSelectorNotExists('head link[href^="/theme/"]');
    }
}
