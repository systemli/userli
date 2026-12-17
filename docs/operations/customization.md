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
  --brand: #0f766e;
  --ring: #14b8a6;
  --background: #f8f7f4;
  --radius: 0.125rem;
  --font-sans: "Atkinson Hyperlegible", sans-serif;
}

/* Dark mode */
.dark {
  --primary: #2dd4bf;
  --primary-hover: #5eead4;
  --brand: #2dd4bf;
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
| `--background`, `--foreground` | Page background and main text |
| `--card`, `--card-foreground` | Cards, panels and dropdowns |
| `--popover`, `--popover-foreground`, `--popover-ring` | Dropdown menus and their outline |
| `--subtle`, `--subtle-border` | Boxes inside cards |
| `--muted`, `--accent` | Subtle backgrounds and hover states |
| `--label`, `--description`, `--caption`, `--muted-foreground` | Secondary text, from strong to faint |
| `--primary`, `--primary-foreground`, `--primary-hover` | Main buttons |
| `--brand`, `--brand-soft`, `--brand-subtle` | Icons and highlights, with their backgrounds |
| `--link`, `--link-hover` | Links (defaults to `--brand`) and their hover color |
| `--border`, `--input`, `--ring` | Borders, form field borders and focus rings |
| `--input-background`, `--placeholder` | Form fields |
| `--navbar`, `--navbar-foreground`, `--navbar-muted-foreground`, `--navbar-accent`, `--navbar-active` | Top navigation bar |
| `--sidebar`, `--sidebar-border`, `--sidebar-accent` | Admin sidebar |
| `--destructive`, `--success`, `--warning`, `--info` | Status colors |
| `--destructive-soft`, `--success-soft`, `--warning-soft` | Status badges and icon backgrounds |
| `--info-icon`, `--success-icon`, `--warning-icon`, `--destructive-icon` | Status icons in notice boxes |
| `--info-subtle`, `--success-subtle`, `--warning-subtle`, `--destructive-subtle` (each with `-border` and `-foreground`), plus `--success-description`, `--warning-description` and `--destructive-description` for their body text | Notice boxes |
| `--info-toast`, `--success-toast`, `--warning-toast`, `--destructive-toast` (each with `-accent`) | Flash messages: background, and left border plus icons |
| `--radius` | Base corner radius. Larger radii are multiples of it. |
| `--font-sans`, `--font-mono` | Fonts |

The full list with the default values is at the top of
[`assets/css/app.css`](https://github.com/systemli/userli/blob/main/assets/css/app.css).

### Color palettes

The variables above are built from Tailwind's color palettes, which are CSS
variables as well (`--color-gray-50` to `--color-gray-950`, `--color-blue-*`,
`--color-red-*` and so on). Overriding a palette changes every place that uses
it, including the defaults of the variables above and the less common accents
that have no variable of their own. The interface uses `gray` for neutral tones,
`blue` for the brand color, and `red`, `green` and `amber` for errors, success
and warnings. This theme replaces blue with Tailwind's `teal` and gray with
`stone`:

```css title="public/theme/theme.css"
:root {
  /* Teal instead of blue */
  --color-blue-50: oklch(98.4% 0.014 180.72);
  --color-blue-100: oklch(95.3% 0.051 180.801);
  --color-blue-200: oklch(91% 0.096 180.426);
  --color-blue-300: oklch(85.5% 0.138 181.071);
  --color-blue-400: oklch(77.7% 0.152 181.912);
  --color-blue-500: oklch(70.4% 0.14 182.503);
  --color-blue-600: oklch(60% 0.118 184.704);
  --color-blue-700: oklch(51.1% 0.096 186.391);
  --color-blue-800: oklch(43.7% 0.078 188.216);
  --color-blue-900: oklch(38.6% 0.063 188.416);
  --color-blue-950: oklch(27.7% 0.046 192.524);

  /* Warm grays */
  --color-gray-50: oklch(98.5% 0.001 106.423);
  --color-gray-100: oklch(97% 0.001 106.424);
  --color-gray-200: oklch(92.3% 0.003 48.717);
  --color-gray-300: oklch(86.9% 0.005 56.366);
  --color-gray-400: oklch(70.9% 0.01 56.259);
  --color-gray-500: oklch(55.3% 0.013 58.071);
  --color-gray-600: oklch(44.4% 0.011 73.639);
  --color-gray-700: oklch(37.4% 0.01 67.558);
  --color-gray-800: oklch(26.8% 0.007 34.298);
  --color-gray-900: oklch(21.6% 0.006 56.043);
  --color-gray-950: oklch(14.7% 0.004 49.25);

  /* Sharper corners */
  --radius: 0.125rem;
}
```

![Admin user list with the example theme](../assets/images/theme-example.png){class="screenshot"}

Dark mode is built from the same palettes, so it follows without extra rules:

![Start page with the example theme in dark mode](../assets/images/theme-example-dark.png){class="screenshot"}

Overriding a palette is the quickest way to restyle the whole interface. The
variables above are for fine-tuning single roles.

### Styling single elements

The theme stylesheet can contain any CSS. For changes beyond colors, some
elements carry classes without styles of their own that you can target:

| Class | Element |
|-------|---------|
| `navbar-item` | Main links in the top navigation bar (the current page has `aria-current="page"`) |
| `navbar-action` | Icon buttons, sign-in link, language switcher and account menu on the right of the navigation bar |

```css title="public/theme/theme.css"
.navbar-item {
  border-radius: 0;
  background: transparent;
}
.navbar-item[aria-current="page"] {
  text-decoration: underline;
}
```

!!! note

    The Content Security Policy only allows stylesheets and fonts from the
    Userli host itself. Self-host fonts and images below `public/` instead of
    loading them from other servers. Paths that don't start with `/` are
    ignored.

!!! warning "Work in progress"

    The variables are new and may still change. Check your theme after
    updating Userli.

## Languages

Userli ships with English, German, Spanish, French, Italian, Portuguese,
Bokmål and Swiss German. Translations are maintained on
[Weblate](https://hosted.weblate.org/engage/userli/) – improvements there
benefit everybody. See [Translations](../development/translations.md).
