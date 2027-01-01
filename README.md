# LaveroAdmin

LaveroAdmin is an administrative interface builder for Laravel, based on open-admin / laravel-admin. It provides a clean, modern, and extensible toolkit to build web dashboards, form builders, and data grids with ease.

Repository: [https://github.com/LaveroAdmin/LaveroAdmin](https://github.com/LaveroAdmin/LaveroAdmin)

## Requirements

- PHP >= 8.0 (supports PHP 8.0, 8.1, 8.2, 8.3, 8.4+)
- Laravel Framework: ^7.0 | ^8.0 | ^9.0 | ^10.0 | ^11.0 | ^12.0 | ^13.0

## Installation

```bash
composer require laveroadmin/laveroadmin
```

Publish assets and configuration:
```bash
php artisan admin:install
```

After installation, the administration panel will be available at:
`http://your-app-domain/admin`

Default credentials:
- **Username:** `admin`
- **Password:** `admin`

## Configuration

The configuration file is located at `config/admin.php`.

Publish core resources safely for customization:
```bash
php artisan admin:publish --list
php artisan admin:publish --views
php artisan admin:publish <extension> [--views] [--lang] [--assets] [--config] [--migrations] [--all] [--force]
```

LaveroAdmin also includes a built-in **Cookie Consent** manager (`/admin/auth/cookie-consent`) with light/dark/glass themes, custom categories, per-category default states, Blade directives (`@cookieBanner`, `@cookieSettingsButton`, `@cookieConsentHead`, `@cookieConsentBody`), and automatic integration with `laveroadmin/analytics` and `laveroadmin/translations`. Run `php artisan migrate` on existing installations to create the `admin_cookie_consent_settings` table.

## Extensions

LaveroAdmin supports official extensions:
- [laveroadmin/helpers](https://github.com/LaveroAdmin/helpers) - Development helpers & code scaffolding
- [laveroadmin/log-viewer](https://github.com/LaveroAdmin/log-viewer) - Real-time application log viewer
- [laveroadmin/backup](https://github.com/LaveroAdmin/backup) - Database and file backups manager based on Spatie Backup
- [laveroadmin/marketplace](https://github.com/LaveroAdmin/marketplace) - Extension marketplace & lifecycle manager
- [laveroadmin/queue-manager](https://github.com/LaveroAdmin/queue-manager) - Queue monitor, failed jobs management & batch tracking
- [laveroadmin/activity-log](https://github.com/LaveroAdmin/activity-log) - User activity log and audit trail based on Spatie Activitylog
- [laveroadmin/analytics](https://github.com/LaveroAdmin/analytics) - Yandex Metrika & Google Analytics 4 (GA4/GTM) suite with combined metrics, comparison, goals & content correlation
- [laveroadmin/translations](https://github.com/LaveroAdmin/translations) - Unified PHP/JSON localization manager and multilingual Eloquent content (Form Builder switcher, Grid integration, migration generator & SEO)
- [laveroadmin/media-manager](https://github.com/LaveroAdmin/media-manager) - Media library & file manager
- [laveroadmin/reporter](https://github.com/LaveroAdmin/reporter) - Application exception tracker & reporter
- [laveroadmin/scheduling](https://github.com/LaveroAdmin/scheduling) - Cron task scheduling manager
- [laveroadmin/config](https://github.com/LaveroAdmin/config) - Visual Form Builder studio, 21 field types, presets, JSON import/export & cached database settings manager
- [laveroadmin/ckeditor](https://github.com/LaveroAdmin/ckeditor) - Rich text CKEditor 5 integration
- [laveroadmin/grid-sortable](https://github.com/LaveroAdmin/grid-sortable) - Drag & drop sortable grid rows
- [laveroadmin/wafu](https://github.com/LaveroAdmin/wafu) - Web application firewall, security center, rule management & IP access rules manager
- [laveroadmin/seo](https://github.com/LaveroAdmin/seo) - Full SEO suite: meta tags (OG/Twitter/JSON-LD), `sitemap.xml` builder, wildcard/regex redirects, 404 monitor & `robots.txt` analyzer
- [laveroadmin/menus](https://github.com/LaveroAdmin/menus) - Public site navigation menus builder with drag-and-drop hierarchy
- [laveroadmin/notifications](https://github.com/LaveroAdmin/notifications) - Multi-channel alerts (Telegram, Webhook, Email) for admin & system events
- [laveroadmin/cache-manager](https://github.com/LaveroAdmin/cache-manager) - Laravel cache, OPcache & `storage:link` manager without SSH
- [laveroadmin/forms](https://github.com/LaveroAdmin/forms) - Public contact/lead forms builder & submissions inbox
- [laveroadmin/mail-log](https://github.com/LaveroAdmin/mail-log) - Outgoing Laravel emails logger & previewer with token redaction
- [laveroadmin/sessions](https://github.com/LaveroAdmin/sessions) - Active admin sessions manager, remote revocation & login audit
- [laveroadmin/tiptap](https://github.com/LaveroAdmin/tiptap) - Modern TipTap WYSIWYG editor field for Model-Form

## License

Licensed under [The MIT License (MIT)](LICENSE).

## Thanks

- Special thanks to [open-admin](https://github.com/open-admin-org/open-admin) for open-admin development.
- Special thanks to [z-song](https://github.com/z-song) for original development of laravel-admin.
