# Hydro2 release roadmap

This roadmap covers Hydro2 Core and its first-party packages only. TaxiSite and
Zapatch migrations are out of scope.

It distinguishes the remaining 2.5.0 foundation work from proposed 2.6.0
distribution and deployment work. The version labels are planning targets;
release tags and published artifacts must still be verified independently.

## Current baseline

The 2.5.0 foundation already includes:

- A Core-owned kernel, with UI, Identity, Email, Tidal, Admin, and MySQL
  capabilities extracted into first-party packages with declared dependencies.
- Manifest dependency validation that excludes unavailable packages and
  reports diagnostics without disabling unrelated packages.
- Twig-based Core views, the optional Hydro2UI component package, and API and
  architecture documentation.
- The MySQL persistence provider only in Hydro2MySql; Core's former
  compatibility class has been removed.
- A Tidal lifecycle and status contract, including resilience to invalid
  status-file contents.

The repository remains a monorepo development/source layout. Each distributable
package has its own Composer metadata alongside its Hydro2 manifest. The root
development project consumes local packages through Composer path repositories
and does not define broad package namespace mappings. Runtime package discovery
scans the application directory and configured additional application
directories for `vendor/package/manifest.json`. It does not yet install or
discover Composer packages from `vendor/`.

The clean Composer consumer fixture selects Core and Hydro2UI using the package
metadata, and verifies that other optional package namespaces are not exposed.
The source-copy consumer fixture separately installs only external dependencies,
copies package sources and declared public files into isolated consumer trees,
and checks Core-only, optional-package, and missing-dependency profiles.

Package manifests declare public web paths in `web_files`, but there is not yet
a package asset bundling or publishing lifecycle. CI runs on Ubuntu with PHP
8.3, 8.4, and 8.5, and includes a targeted Windows PHP 8.4 Tidal job; Ubuntu
matrix jobs install optional database and socket extensions. The existing
Postman API collections are organized by package and have a disposable local
runner and dedicated CI job; the first API CI run is pending.

The source-copy fixture exercises the current manual asset-copy process; it
does not bundle assets into Composer artifacts or publish them automatically.
A wholesale repository-internal package source reorganization and automatic
asset bundling are not 2.5.0 requirements; consider them with the 2.6.0 artifact
and deployment design.

## Remaining 2.5.0 goals

### 1. Define package-level Composer metadata in the monorepo

- **Status: complete.** Every distributable package has Composer metadata
  alongside its Hydro2 manifest, with package-specific autoloading,
  requirements, and dependencies. The development root uses local path
  repositories without broad package namespace mappings. CI validates each
  package file, and PHPUnit checks Composer dependencies against manifest
  dependencies. A clean Core+UI consumer fixture verifies selected-package
  resolution and autoloading.

### 2. Prove the 2.5.0 source-copy consumer workflow

- **Status: complete.** The source-copy guide defines the package layout,
  minimum versions, extensions, common package sets, and manual public-file
  copying. CI runs an isolated fixture that stages package sources and assets
  without the monorepo autoloader, then verifies Core-only, UI, Admin/Identity,
  MySQL, Tidal, and missing-dependency profiles.

**Done when:** a third-party consumer can follow the documented procedure from
a clean source archive and run the reference application without hidden
symlinks or undeclared repository-local dependencies.

### 3. Strengthen package contracts and CI

- **Status: in progress.** PHPUnit now has separately runnable Core, Admin,
  Email, Identity, MySQL, Tidal, UI, and Integration suites. Focused coverage
  exercises Admin access control, Email message/provider behavior, MySQL
  connection error mapping, and UI form rendering; existing Core, Identity,
  Tidal, and integration coverage remains in its package-appropriate suite.
  Package asset declarations are checked for valid public paths, existing
  source files, and unchanged source-copy destinations. The default
  `composer test` command and CI run all suites. The Core-only extension-free
  CI matrix is configured, and the Windows PHP 8.4 Tidal job passed on GitHub
  Actions. The Playwright browser smoke test and its focused CI job also passed
  on GitHub Actions.
- Organize PHPUnit tests into separately runnable suites for Core, Admin,
  Email, UI, MySQL, Identity, and Tidal, with shared cross-package and consumer
  tests in an integration suite. Ensure the standard test command and CI run
  every suite.
- Ensure each package has suitable focused coverage for its public behavior,
  manifest registrations and dependencies, and package-specific contracts
  such as persistence providers or worker lifecycle where applicable.
- **Complete.** Verify package asset declarations use valid public paths,
  resolve to files within the repository web root, and are copied unchanged to
  their declared consumer destinations.
- Keep the Core-only CI profile free of optional extensions, alongside the
  full-feature profile that explicitly installs its optional extensions.
- **Complete.** Retain the supported PHP 8.3-8.5 matrix and run Tidal's
  file-handling and worker-lifecycle suite on Windows PHP 8.4; GitHub Actions
  passed.
- **Complete.** A Playwright Chromium smoke test and focused PHP 8.4 CI job
  check reference-page rendering, required CSS/module responses, and uncaught
  browser errors; GitHub Actions passed.

**Done when:** CI demonstrates both that Core runs without optional packages
and that each supported package combination works with its declared
requirements.

### 4. Add deployed web API integration tests

- **Status: in progress.** The legacy export has been reconciled into
  package-focused Postman v2.1 collections for Identity, Admin, and Tidal.
  A Newman runner starts a temporary app, creates its test admin through the
  CLI route, and removes its generated data. All three local collections pass
  with 108 assertions; CI and sanitized-summary upload are configured, with
  the first GitHub Actions run pending.
- Keep only sanitized package collections in version control. Use variables
  such as `{{baseUrl}}`; generate credentials in the temporary runner rather
  than relying on CI secrets or developer state.
- Pin the Postman-compatible runner and lock its dependencies for reproducible
  local and CI runs.
- Run the API suite in CI against a disposable Hydro2 instance, wait for its
  health check, seed test data through `CreateAdminUser`, collect a sanitized
  report, and tear down the instance and its data.
- Exercise each package's externally visible contract. For packages without
  HTTP endpoints, cover their behavior through a consumer API or rendered
  page; for example, test Hydro2UI through HTML/assets and Hydro2MySql through
  a test application using the MySQL provider.
- Keep API tests complementary to PHPUnit. Use PHPUnit for focused unit and
  provider tests; use the deployed API suite for routing, dependency
  registration, persistence, permissions, and package integration.

**Done when:** a clean CI run can deploy the intended package profile and run
the checked-in API suite without developer-local state, credentials, or
services.

### 5. Close the 2.5.0 release gate

- **Status: in progress.** Root and package Composer validation, the clean
  Composer consumer fixtures, and the PHPUnit suite have been run locally. The
  full CI matrix, first API CI run, and release metadata/tag verification
  remain.
- Run Composer validation for the root and each package, syntax checks, the
  full test matrix and source-copy consumer fixture, and confirm the deployed
  API job passes.
- Verify dependency minimums, Core version metadata, release notes, and the
  release tag are aligned.
- Record the exact supported installation and upgrade procedure; do not imply
  that Composer package installation or automatic asset publishing is already
  supported.

**Done when:** the 2.5.0 source layout and its consumer contract are repeatable
and validated, without requiring a package registry or an in-application
installer.

## Proposed 2.6.0 concepts

These items are future design targets, not features of the current deployment
flow.

### Composer distribution

- Keep the monorepo unless a package-focused source layout materially improves
  artifact generation. Any repository-internal package source reorganization
  belongs with this 2.6.0 distribution work, not the 2.5.0 source-copy
  consumer contract.
- Build immutable, package-level release artifacts from the monorepo and
  publish public first-party packages to Packagist when their source is
  intended to be public.
- Use a private Composer repository only for private packages, curated
  distributions, or controlled mirrors.
- Decide whether independent Git repositories are actually needed. Composer
  packages and release artifacts can be produced from a monorepo; split
  repositories only if independent ownership, release cadence, or repository
  access justifies the additional maintenance.
- Let Composer resolve package versions, PHP requirements, extensions, and
  dependencies. Continue using the Hydro2 manifest for framework runtime
  registrations and asset declarations.

### Composer package discovery and deployment

- Extend package discovery to locate installed Composer packages as well as
  development application directories. Keep the latter as a supported local
  development path.
- Bundle browser files with each package artifact. Define both the packaged
  source path and the public destination; the current `web_files` entries only
  identify paths and are not an install/uninstall protocol.
- Build the deployment's public asset tree from the locked installed package
  set. Track package ownership, detect collisions, reject unsafe paths, and
  avoid deleting assets still owned by another package.
- Make deployment repeatable and staged, with an atomic release switch and a
  rollback path. Package removal should update the next deployment rather than
  deleting files directly from a live web request.

### Package management experience

- Consider an optional Hydro2PackageManager for browsing compatible packages,
  reviewing dependency changes, and requesting installs, removals, or updates.
- Build it only after the CLI/deployment workflow is reliable. The UI should
  submit changes to a trusted deployment worker or pipeline; it should not run
  Composer or mutate production code and assets directly in an HTTP request.
- A Hydro2-based package catalog/store may provide publishing or curation
  workflows, but should use Composer repository metadata and must not replace
  Composer's dependency solver.

### Website and demo experience

- Improve the public website and demo/reference app as an adoption track.
- Keep this work independently schedulable; it should not block the correctness
  of package installation, asset publishing, or rollback.

## Decisions for future implementation sessions

Before implementing 2.6.0, settle and document:

1. Stable Composer package names and how they map to Hydro2 manifest identities.
2. Per-package versioning and release-tag policy for a monorepo or split
   repositories. The recommended default is independent Semantic Versioning:
   Core versions express Core API changes, while each optional package versions
   its own API. Composer constraints and tested package profiles express
   compatibility; an optional metapackage or release manifest can describe a
   known-good set without requiring every package to receive every version
   bump.
3. The package artifact layout and the exact asset source-to-public-destination
   schema.
4. Whether deployments publish into versioned release directories or update an
   existing web root, including rollback behavior.
5. How package-owned data migrations and configuration changes are staged and
   reversed.
6. Whether the package store is a managed/private Composer repository, a
   self-hosted repository, or only a catalog over public Packagist.

## Out of scope

- TaxiSite and Zapatch package migrations.
- Live, in-request Composer installation or package file mutation.
- Replacing Composer with a custom dependency solver or package archive format.
