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

## Upgrade an existing source-copy installation

Hydro2 2.5.0 separates Core from optional packages. Copying only the new Core
does not retain features that now belong to Hydro2UI, Hydro2Email,
Hydro2Identity, Hydro2Admin, Hydro2MySql, or Hydro2Tidal. Review the
[2.5.0 release notes](../../docs/release-notes-2.5.0.md), inventory the
features your application uses, and include every selected package's declared
dependencies.

1. Schedule a maintenance window. Back up the full application directory,
   database or other persistent stores, public web root, and the consumer's
   `composer.json` and `composer.lock`. Keep the currently deployed package
   sources and public files available for rollback.
2. Obtain a consistent set of sources: Core 2.5.0 and the 1.0.0 versions of
   the optional packages you select. Check each package's `manifest.json`
   dependencies and PHP extension requirements; do not mix release sources
   with development snapshots.
3. Replace only the selected Hydro2 package source directories under
   `app/Pivel/`. Preserve application-owned source, configuration, and runtime
   data. Do not install the Hydro2 Composer package names for this workflow.
4. Keep external dependencies, including Twig (`~3.15`), declared in the
   consumer's Composer project. If release requirements add or change an
   external dependency, update the consumer's `composer.json` and lock file
   deliberately before running `composer install` from the consumer project
   directory.
5. For every selected package, copy its declared `web_files` from the matching
   source tree's `web/` directory to the same relative paths under the public
   web root. Review obsolete files manually; do not remove files simply because
   they are absent from one package's current declaration.
6. Verify the deployed application and the features you selected, including
   their routes and browser assets. If the upgrade fails, restore the saved
   package sources and public files; restore persistent data from backup if it
   was changed.

Hydro2 2.5.0 does not run database migrations during this procedure. Review
application-specific schema or data changes separately before the upgrade.
This manual workflow does not provide an automated, atomic deployment or
rollback mechanism.

The fixture tests Core-only startup, representative optional package sets,
missing package dependencies, and manual public-file copying. It verifies that
each available package's declared public file exists in the source tree and is
copied unchanged to the same relative path in the consumer's public directory.
Automatic asset publishing and Composer package installation are future work,
not part of this workflow.
