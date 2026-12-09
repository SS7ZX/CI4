# Global readiness

## Public discovery

- The homepage exposes canonical, `hreflang="id-ID"`, Open Graph, Twitter Card, robots directives, and WebApplication JSON-LD metadata.
- `/robots.txt` disallows private account, dashboard, and password routes and points crawlers to `/sitemap.xml`.
- `/sitemap.xml` contains only the public homepage.
- Private dashboard and authentication routes use `noindex,nofollow`; public routes use `index,follow`.

## Installation and brand

- `/manifest.webmanifest` provides the Indonesian application name, standalone display mode, theme/background colors, and an SVG icon.
- `/assets/icon.svg` is the shared browser, Apple touch, and install icon.

## Locale and security

- Server and browser content is Indonesian (`id-ID`) with an explicit `lang="id"` or `lang="id"` based on the active request locale.
- Theme and motion respect system preferences and reduced-motion settings.
- CSRF, CSP, security headers, and escaped output remain enabled for application routes.
- Private API and download routes are excluded from sitemap and search indexing.
- `/healthz` provides a lightweight no-store JSON readiness probe for deployment monitoring.
- `/offline` provides a usable offline fallback, while `/sw.js` and the PWA registration script cache the application shell and public assets.
