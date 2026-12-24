# Hydro2 source-copy consumer fixture

This fixture documents and verifies the 2.5.0 source-copy workflow. It copies
Hydro2 package source directories and their declared public files into a
temporary consumer tree, without using the monorepo's Composer autoloader or
package symlinks.

From the Hydro2 repository root, install the fixture's external dependencies
and run its package-profile checks:

```sh
composer install --working-dir=examples/source-copy-consumer --prefer-dist --no-interaction
php examples/source-copy-consumer/verify.php
```

The fixture's Composer project installs only Hydro2's external runtime
dependencies (Twig and PDO). Hydro2 packages are copied as source; this is not
Composer installation of `pivel/hydro2` packages.

## Manual consumer procedure

1. Use Hydro2 Core 2.5.0 or newer, PHP 8.3 or newer, and Composer 2. Core
   requires `pdo`; install `pdo_sqlite` if using SQLite persistence.
2. Add Core's external runtime dependency `twig/twig` (`~3.15`) to the
   consumer's Composer project and run `composer install`. Do not require the
   Hydro2 Composer package names for this source-copy workflow.
3. Copy `app/Pivel/Hydro2` from the source archive to the consumer's
   `app/Pivel/Hydro2`. Copy any selected optional package directories beside
   it, preserving their directory names and manifests.
4. Copy each selected package's `web_files` from the archive's `web/` directory
   to the same relative path under the consumer's public web root. These
   entries are destination paths; the current package source does not bundle
   those browser files.
5. Point the web server at the public directory and route application requests
   to the copied Core `index.php`.

Common package sets:

| Feature | Packages to copy | Additional requirement |
| --- | --- | --- |
| Core only | `Hydro2` | `pdo` |
| UI components | `Hydro2`, `Hydro2UI` | None |
| Identity | `Hydro2`, `Hydro2UI`, `Hydro2Email`, `Hydro2Identity` | `openssl` for SMTP TLS |
| Admin panel | Core, UI, Email, Identity, Admin | `openssl` for SMTP TLS |
| MySQL persistence | `Hydro2`, `Hydro2MySql` | `pdo_mysql` |
| Tidal | Core, UI, Email, Identity, Tidal | `sockets`; `openssl` for SMTP TLS |

The fixture tests Core-only startup, representative optional package sets,
missing package dependencies, and manual public-file copying. It verifies that
each available package's declared public file exists in the source tree and is
copied unchanged to the same relative path in the consumer's public directory.
Automatic asset publishing and Composer package installation are future work,
not part of this workflow.
