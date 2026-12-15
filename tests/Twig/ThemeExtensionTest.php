<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use App\Twig\ThemeExtension;
use PHPUnit\Framework\TestCase;

class ThemeExtensionTest extends TestCase
{
    private string $publicDir;

    protected function setUp(): void
    {
        $this->publicDir = sys_get_temp_dir().'/userli-theme-'.bin2hex(random_bytes(4));
        mkdir($this->publicDir.'/theme', 0o777, true);
        file_put_contents($this->publicDir.'/theme/theme.css', ':root { --primary: teal; }');
        touch($this->publicDir.'/theme/theme.css', 1700000000);
    }

    protected function tearDown(): void
    {
        unlink($this->publicDir.'/theme/theme.css');
        rmdir($this->publicDir.'/theme');
        rmdir($this->publicDir);
    }

    public function testReturnsNullWithoutConfiguration(): void
    {
        self::assertNull(new ThemeExtension(null, $this->publicDir)->themeStylesheet());
        self::assertNull(new ThemeExtension('  ', $this->publicDir)->themeStylesheet());
    }

    public function testAppendsVersionForExistingFile(): void
    {
        self::assertSame('/theme/theme.css?v=1700000000', new ThemeExtension('/theme/theme.css', $this->publicDir)->themeStylesheet());
    }

    public function testKeepsPathOfMissingFileOrWithQuery(): void
    {
        self::assertSame('/theme/other.css', new ThemeExtension('/theme/other.css', $this->publicDir)->themeStylesheet());
        self::assertSame('/theme/theme.css?v=2', new ThemeExtension('/theme/theme.css?v=2', $this->publicDir)->themeStylesheet());
    }

    public function testRejectsOtherHosts(): void
    {
        self::assertNull(new ThemeExtension('https://cdn.example.org/theme.css', $this->publicDir)->themeStylesheet());
        self::assertNull(new ThemeExtension('//cdn.example.org/theme.css', $this->publicDir)->themeStylesheet());
        self::assertNull(new ThemeExtension('theme.css', $this->publicDir)->themeStylesheet());
    }
}
