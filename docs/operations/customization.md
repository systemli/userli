# Customization

## Names, URLs and addresses

Application name, project name and URLs, sender addresses and the webmail link
are [settings](../admin/settings.md) in the admin interface.

## Texts

All texts of the web interface and of the emails come from translation files.
The defaults are in `default_translations/<lang>/messages.<lang>.yml` and
`validators.<lang>.yml`. They are replaced on every update – don't edit them.

To change a text, override its key in
`translations/<lang>/messages.<lang>.yml` in the installation directory. You
only need to include the keys you want to change:

```yaml title="translations/en/messages.en.yml"
welcome:
  custom-bottom: >
    <h3>Need help?</h3>
    <p>Visit our <a href="https://www.example.org/help">help pages</a>.</p>
```

Clear the cache afterwards:

```shell
bin/console cache:clear
```

Look up the key of a text in
[`default_translations/en/messages.en.yml`](https://github.com/systemli/userli/blob/main/default_translations/en/messages.en.yml).
Override every language you offer – missing keys fall back to the default text
of that language, then to English.

Useful keys:

| Key | Where |
|-----|-------|
| `welcome.custom-bottom` | Additional block at the bottom of the welcome page after registration. Empty by default. HTML is allowed and sanitized. |
| `mail.welcome-body` | Welcome email. Placeholders `%quota_text%` and `%invitation_text%` are filled from `mail.welcome-quota`, `mail.welcome-quota-unlimited` and `mail.welcome-invitations` (the latter is omitted if invitations are disabled for the user's domain). |

!!! note

    Keep your `translations/` directory when updating, see
    [Updating](updating.md).

## Theme

Colors, background, corner radius and fonts come from CSS variables (design
tokens). To change them, put a stylesheet below `public/` in the installation
directory and set its path in `APP_THEME_STYLESHEET`. Userli loads it after
its own stylesheet. You only need to include the variables you want to change:

```css title="public/theme/theme.css"
:root {
  --primary: #0f766e;
  --primary-hover: #115e59;
  --ring: #14b8a6;
  --background: #f8f7f4;
  --radius: 0.125rem;
  --font-sans: "Atkinson Hyperlegible", sans-serif;
}

/* Dark mode */
.dark {
  --primary: #2dd4bf;
  --primary-hover: #5eead4;
  --background: #0b1514;
}

@font-face {
  font-family: "Atkinson Hyperlegible";
  src: url("/theme/atkinson-hyperlegible.woff2") format("woff2");
}
```

```shell title=".env.local"
APP_THEME_STYLESHEET=/theme/theme.css
```

With containers, mount the directory into the container's `public/theme/`
instead of copying files into the image.

Main variables:

| Variable | Used for |
|----------|----------|
| `--background`, `--foreground` | Page background and text |
| `--card`, `--card-foreground` | Cards and panels |
| `--primary`, `--primary-foreground`, `--primary-hover` | Main buttons, links and highlights |
| `--muted`, `--muted-foreground` | Subtle backgrounds and secondary text |
| `--border`, `--input`, `--ring` | Borders, form field borders and focus rings |
| `--label`, `--input-background`, `--placeholder` | Form labels and fields |
| `--destructive`, `--success`, `--warning`, `--info` | Status colors |
| `--radius` | Base corner radius. Larger radii are multiples of it. |
| `--font-sans`, `--font-mono` | Fonts |

The full list with the default values is at the top of
[`assets/css/app.css`](https://github.com/systemli/userli/blob/main/assets/css/app.css).

!!! note

    The Content Security Policy only allows stylesheets and fonts from the
    Userli host itself. Self-host fonts and images below `public/` instead of
    loading them from other servers. Paths that don't start with `/` are
    ignored.

!!! warning "Work in progress"

    Not all pages use the design tokens yet. Forms and components follow the
    theme. Other parts of the interface still use fixed colors and move over
    step by step.

## Languages

Userli ships with English, German, Spanish, French, Italian, Portuguese,
Bokmål and Swiss German. Translations are maintained on
[Weblate](https://hosted.weblate.org/engage/userli/) – improvements there
benefit everybody. See [Translations](../development/translations.md).
