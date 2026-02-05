# Jezebel — Asterisk made godless easy.

[![License](https://img.shields.io/github/license/peopleandpixel/jezebel)](LICENSE)
[![PHP Version](https://img.shields.io/badge/php-%3E%3D8.4-8892bf.svg)](https://www.php.net/)

Jezebel is a modern, high‑performance management interface for Asterisk PBX. Built with Slim 4, PHP‑DI, and Latte 3, it focuses on a clean developer experience while keeping day‑to‑day telephony administration “godless easy”.

— Current version: see `composer.json` (e.g. `1.1.0`). See also `CHANGELOG.md`.

## ✨ Features

- PHP 8.4+ with modern language features (e.g., Property Hooks, readonly)
- Slim 4 + PHP‑DI for a lean, testable core
- Latte 3 templating, Vite + Tailwind CSS frontend pipeline
- Asterisk AMI/ARI integration: monitor, control, and configure
- Modular architecture with a `ModuleLoader` (add features without touching core)
- WebSocket AMI event broadcasting
- Built‑in services: CDR import, IVR compiler, provisioning (EPM), queue/ring group tools
- Redis cache/session support, Monolog logging to `var/logs/`

## 📦 Requirements

- PHP: 8.4 or higher
- PHP extensions: pdo, intl, fileinfo, zip, mbstring, curl (and sqlite3 if you use SQLite)
- Composer (latest)
- Node.js + npm (for frontend assets via Vite)
- Asterisk 16+ with AMI and/or ARI enabled

See `INSTALL.md` for a step‑by‑step guide and example Asterisk configs.

## 🚀 Quick Start

```bash
# Clone the repo
git clone https://github.com/peopleandpixel/jezebel.git
cd jezebel

# Backend deps
composer install

# Frontend deps
npm install
npm run build

# App config
cp config/defaults.php config/local.php
# Edit config/local.php to match your DB, AMI/ARI, cache, etc.

# Database migrations
./vendor/bin/phinx migrate

# Make sure runtime directories are writable
chmod -R a+rw tmp var

# Start development server
php -S localhost:8080 -t public bin/server.php
```

Point your web server (production) to the `public/` directory.

## ⚙️ Configuration

Application settings are composed from:
- `config/defaults.php` (shipped defaults)
- `config/local.php` (your overrides)

Key areas to configure:
- Database credentials and CDR storage
- Asterisk AMI (`manager.conf`) and/or ARI (`ari.conf` + `http.conf`)
- Cache driver: `file` (default) or `redis`. When `redis` is used, sessions are stored in Redis (see `public/index.php`).
- Logging (Monolog) and log file location: `var/logs/`

Asterisk examples and guidance are in `INSTALL.md` (AMI user/permissions, ARI/http bindings).

## 🧭 Architecture Overview

- Slim 4 app with routes registered from `config/routes.php` and dynamically by modules
- Dependency injection via PHP‑DI; global container access via `Jezebel\Infrastructure\DI\DI::$container`
- Latte 3 templates in `templates/` (compiled cache in `tmp/templates/`)
- Frontend assets via Vite (`frontend/`, built to `public/` by config)
- Modules discovered/loaded from `modules/` at boot (`ModuleLoader`)

Notable services/components (see `src/`):
- Core Asterisk: AMI/ARI clients, config management, recording, ring groups, time conditions
- Maintenance: backups, certificates, firewall/fail2ban, updates, monitoring & system health
- Security: JWT, GeoIP, 2FA scaffolding, audit logs, rate limiting middleware
- Renderer: Latte engine + Vite asset helper

## 📁 Directory Structure (top‑level)

- `src/` — application code (App, Core, Infrastructure)
- `modules/` — optional feature modules (see `SampleModule/`)
- `templates/` — Latte templates
- `public/` — web root (front controller in `index.php`)
- `config/` — configuration, DI container, routes, i18n
- `docs/` — additional docs (`api.md`, `tasks.md`)
- `db/` and `phinx.php` — migrations via Phinx
- `tmp/` — runtime cache (ensure writable)
- `var/logs/` — application logs (ensure writable)

## 🧪 Testing

- Framework: PHPUnit
- Config: `phpunit.xml`
- Suites: `tests/Infrastructure`, `tests/Core`

Run tests:

```bash
./vendor/bin/phpunit
```

## 🧑‍💻 Development

- Local server: `php -S localhost:8080 -t public bin/server.php`
- Frontend: edit sources in `frontend/`, run `npm run dev` for Vite HMR (if configured), `npm run build` for production assets
- Code style: PSR‑12; project uses PHP 8.4 language features

## 🔐 Security & Sessions

- CSRF: Slim CSRF middleware
- Sessions: file storage by default; Redis supported when configured
- JWT: available via `Jezebel\Infrastructure\Security\JwtService`

## 📜 API

See `docs/api.md` for monitoring endpoints, provisioning, and webhook formats.

## 🧩 Modules

Create modules under `modules/` and use the `ModuleLoader` to register routes and boot logic. See `modules/SampleModule` as a starting point.

## 🐛 Troubleshooting

- 404/500 errors are logged to `var/logs/` (see error handler in `public/index.php`)
- Verify `tmp/` and `var/` are writable by the web server
- Check AMI/ARI credentials and network access if monitoring/controls fail

## 📖 Additional Documentation

- Local docs: `docs/api.md`, `docs/tasks.md`
- Full install guide with AMI/ARI examples: `INSTALL.md`
- Project Wiki (optional, external): https://github.com/peopleandpixel/jezebel/wiki

## 🤝 Contributing

Contributions are welcome! Please open issues and PRs.

## ⚖️ License

GPL‑3.0‑or‑later. See `LICENSE`.
