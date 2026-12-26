# Changelog

Notable user-facing changes since the previous tagged release.

## [2.5.0] - 2026-12-25

This entry records the changes for Hydro2 Core and all first-party packages at
2.5.0, relative to Core 2.2.0.

### Added

- First-party packages for UI components, Email, Identity, Admin, MySQL
  persistence, and Tidal, with declared package dependencies.
- Manifest dependency validation that excludes unavailable packages and
  reports diagnostics without disabling unrelated packages.
- Package-level Composer metadata, consumer fixtures, and public PHP contract
  and HTTP endpoint references.

### Changed

- Core owns the kernel, Twig rendering, and JSON/SQLite persistence providers.
  MySQL persistence is now supplied by the optional Hydro2MySql package.
- The Tidal package provides the worker lifecycle and status contract.

### Security

- Require Twig `^3.32.1`, which includes fixes for CVE-2026-156285,
  CVE-2026-156286, CVE-2026-156287, and CVE-2026-156288.

### Compatibility and installation

- Core requires PHP 8.3 or newer (before PHP 9.0) and `pdo`. SQLite persistence
  requires `pdo_sqlite`; Hydro2MySql requires `pdo_mysql`; Hydro2Tidal requires
  `sockets`; SMTP TLS requires `openssl`. Core's external Twig dependency
  (`^3.32.1`) belongs in the consumer's Composer project.
- The supported consumer workflow copies Core and selected optional package
  sources into the application and manually copies each package's declared
  `web_files` from the source tree into the public web root. Hydro2 packages
  are not installed through Composer or discovered from `vendor/` at runtime;
  automatic asset publishing is not included.
- Applications upgrading from an all-in-one installation must include the
  optional packages for the features they use. This release does not provide
  automated database migrations. See the
  [source-copy consumer guide](./examples/source-copy-consumer/README.md).
