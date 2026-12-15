<?php

declare(strict_types=1);

namespace App\Twig;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFunction;

use const PHP_URL_PATH;

/**
 * Provides the optional operator theme stylesheet (APP_THEME_STYLESHEET),
 * which base.html.twig loads after the app stylesheet to override the
 * design tokens. See docs/operations/customization.md.
 */
final readonly class ThemeExtension
{
    public function __construct(
        #[Autowire(env: 'default::APP_THEME_STYLESHEET')]
        private ?string $stylesheet,
        #[Autowire('%kernel.project_dir%/public')]
        private string $publicDir,
    ) {
    }

    /**
     * Returns the URL of the theme stylesheet, or null if none is configured.
     *
     * Only paths on the same host are accepted (the Content Security Policy
     * blocks stylesheets from other hosts). If the file exists below public/,
     * its modification time is appended so browsers pick up changes.
     */
    #[AsTwigFunction(name: 'theme_stylesheet')]
    public function themeStylesheet(): ?string
    {
        $path = trim((string) $this->stylesheet);
        if ('' === $path || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return null;
        }

        $file = $this->publicDir.parse_url($path, PHP_URL_PATH);
        if (!str_contains($path, '?') && is_file($file)) {
            return $path.'?v='.filemtime($file);
        }

        return $path;
    }
}
