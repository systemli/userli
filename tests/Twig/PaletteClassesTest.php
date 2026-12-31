<?php

declare(strict_types=1);

namespace App\Tests\Twig;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use SplFileInfo;

/**
 * Guards the design tokens: templates and Stimulus controllers use semantic color utilities
 * (bg-card, text-caption, border-destructive-subtle-border, ...) instead of raw Tailwind palette
 * classes (bg-gray-50, dark:text-red-400, ...), so operator themes reach every color.
 *
 * A line that must keep a raw color (for example a QR code that needs a white background in
 * both themes) carries the marker "ds:allow-palette" with a short reason.
 */
class PaletteClassesTest extends TestCase
{
    private const string ALLOW_MARKER = 'ds:allow-palette';

    private const string PATTERN = '/(?<![\w-])(?:[a-z0-9-]+:)*(?:bg|text|border(?:-[trblxyse])?|ring(?:-offset)?|divide|outline|from|via|to|placeholder|fill|stroke|decoration|accent|caret|shadow)-(?:slate|gray|zinc|neutral|stone|red|orange|amber|yellow|lime|green|emerald|teal|cyan|sky|blue|indigo|violet|purple|fuchsia|pink|rose|black|white)(?:-\d{2,3})?(?:\/\d{1,3})?(?![\w-])/';

    private const array SOURCES = [
        'templates' => ['twig'],
        'assets/controllers' => ['ts', 'js'],
    ];

    public function testNoRawPaletteClasses(): void
    {
        $violations = [];
        $root = dirname(__DIR__, 2);

        foreach (self::SOURCES as $dir => $extensions) {
            $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root.'/'.$dir));
            /** @var SplFileInfo $file */
            foreach ($files as $file) {
                if (!$file->isFile() || !in_array($file->getExtension(), $extensions, true)) {
                    continue;
                }

                $lines = file($file->getPathname()) ?: [];
                foreach ($lines as $number => $line) {
                    if (str_contains($line, self::ALLOW_MARKER)) {
                        continue;
                    }
                    if (preg_match_all(self::PATTERN, $line, $matches)) {
                        $path = substr($file->getPathname(), strlen($root) + 1);
                        $violations[] = sprintf('%s:%d  %s', $path, $number + 1, implode(' ', array_unique($matches[0])));
                    }
                }
            }
        }

        sort($violations);
        self::assertSame([], $violations, "Use semantic color tokens instead of raw palette classes (see docs/operations/customization.md), or mark the line with \"ds:allow-palette\" and a reason:\n".implode("\n", $violations));
    }

    public function testPatternCatchesRawClassesButNotTokens(): void
    {
        foreach (['bg-gray-50', 'dark:text-red-400', 'hover:bg-blue-900/30', 'bg-white', 'focus:ring-offset-gray-800', 'border-t-gray-200', 'group-hover:bg-green-100'] as $raw) {
            self::assertMatchesRegularExpression(self::PATTERN, 'class="p-4 '.$raw.' rounded"', $raw);
        }
        foreach (['bg-neutral-soft', 'text-caption', 'border-destructive-subtle-border', 'bg-success-toast', 'text-warning-icon', 'ring-popover-ring'] as $token) {
            self::assertDoesNotMatchRegularExpression(self::PATTERN, 'class="p-4 '.$token.' rounded"', $token);
        }
    }
}
