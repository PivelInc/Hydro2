# Hydro2 roadmap

This roadmap describes proposed future work for Hydro2 Core and its first-party
packages. TaxiSite and Zapatch migrations are out of scope. These items are
planning directions, not release commitments.

## Target 2.6.0

### Composer distribution

- Keep the monorepo unless a package-focused source layout materially improves
  artifact generation. Split repositories only when independent ownership,
  release cadence, or access controls justify their additional maintenance.
- Build immutable, package-level release artifacts. Publish public first-party
  packages to Packagist when they are intended to be public; use a private
  Composer repository for private packages, curated distributions, or mirrors.
- Settle stable Composer package names and how they map to Hydro2 manifest
  identities.
- Define independent package versioning and release-tag policy. Core versions
  should express Core API changes, while each optional package versions its
  own API. Composer constraints and tested package profiles should express
  compatibility. An optional metapackage or release manifest can identify a
  known-good package set without requiring every package to receive every
  version bump.
- Let Composer resolve package versions, PHP requirements, extensions, and
  dependencies. Continue using Hydro2 manifests for framework runtime
  registrations and package declarations.

### Composer package discovery and deployment

- Extend package discovery to locate installed Composer packages while
  retaining application directories as a supported development path.
- Bundle browser files with each package artifact. Define the packaged source
  path and public destination for every asset.
- Build the public asset tree from the locked installed package set. Track
  package ownership, detect collisions, reject unsafe paths, and avoid
  deleting assets still owned by another package.
- Make deployment repeatable and staged, with an atomic release switch and a
  rollback path. Package removal should update the next deployment instead of
  deleting files during a live request.

### Package management experience

- Consider an optional Hydro2PackageManager for browsing compatible packages,
  reviewing dependency changes, and requesting installs, removals, or updates.
- Build it only after the CLI and deployment workflow is reliable. Submit
  changes to a trusted deployment worker or pipeline; do not run Composer or
  mutate production code and assets directly in an HTTP request.
- A Hydro2-based catalog may provide publishing or curation workflows, but
  should use Composer repository metadata and must not replace Composer's
  dependency solver.

### Website and demo experience

- Improve the public website and demo/reference app as an adoption track.
- Keep this work independently schedulable; it should not block reliable
  package installation, asset publishing, or rollback.

## Decisions to resolve

1. Stable Composer package names and their mapping to Hydro2 manifest
   identities.
2. Independent package versioning and release-tag policy for a monorepo or
   split repositories.
3. Package artifact layout and the exact asset source-to-public-destination
   schema.
4. Whether deployments publish into versioned release directories or update an
   existing web root, including rollback behavior.
5. How package-owned data migrations and configuration changes are staged and
   reversed.
6. Whether the package catalog uses a managed/private Composer repository, a
   self-hosted repository, or only public Packagist.

## Out of scope

- TaxiSite and Zapatch package migrations.
- Live, in-request Composer installation or package file mutation.
- Replacing Composer with a custom dependency solver or package archive format.
