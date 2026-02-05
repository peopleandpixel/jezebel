# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added
- Additional documentation and README enhancements.
- This changelog file following Keep a Changelog.

### Changed
- Minor documentation polish and clarifications.

## [1.1.0] - 2026-02-05

### Added
- PHP 8.4 requirement and adoption of modern language features (Property Hooks, readonly).
- Latte 3 templating across the UI.
- WebSocket AMI event broadcaster for real-time updates.
- Redis cache and session storage option via configuration.
- JWT service for integrations and short-lived tokens.
- GeoIP services and updater utilities.
- Expanded Monitoring API endpoints (channels, hangup, transfer, spy) — see `docs/api.md`.
- Module loader with example `SampleModule` scaffolding.

### Changed
- Frontend pipeline consolidated on Vite + Tailwind CSS.
- PHPUnit updated and test suites reorganized (`tests/Infrastructure`, `tests/Core`).
- Improved error handling and logging via Monolog to `var/logs/`.

### Fixed
- Various robustness improvements in maintenance services (firewall, fail2ban, certificates).
- Minor fixes in routing and middleware ordering.

---

Previous versions were not documented in this changelog.

[Unreleased]: https://github.com/peopleandpixel/jezebel/compare/v1.1.0...HEAD
[1.1.0]: https://github.com/peopleandpixel/jezebel/releases/tag/v1.1.0
