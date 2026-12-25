# Hydro2 Core 2.5.0 and first-party packages 1.0.0

These notes describe the intended Hydro2 Core 2.5.0 and optional-package 1.0.0
release set. They do not indicate that release tags or published artifacts
have been created.

## Highlights

- Hydro2 is organized as a Core package plus optional first-party packages:
  Hydro2UI, Hydro2Email, Hydro2Identity, Hydro2Admin, Hydro2MySql, and
  Hydro2Tidal.
- Core owns the kernel, Twig rendering, and JSON/SQLite persistence providers.
  MySQL persistence is supplied by Hydro2MySql.
- Package manifests declare package dependencies, service registrations, and
  public web files. The runtime validates dependencies and reports unavailable
  packages without disabling unrelated packages.
- Package-level Composer metadata and public PHP/API references document the
  package boundaries and consumer-facing contracts.

## Compatibility and installation

Core requires PHP 8.3 or newer (before PHP 9.0) and `pdo`. SQLite persistence
requires `pdo_sqlite`; Hydro2MySql requires `pdo_mysql`; Hydro2Tidal requires
`sockets`; SMTP TLS requires `openssl`. Core's external Twig dependency
(`~3.15`) belongs in the consumer's Composer project.

The supported 2.5.0 consumer workflow copies Core and the selected optional
package source directories into the application's `app/Pivel/` tree. Add
external runtime dependencies such as Twig to the consumer's Composer project;
do not require the Hydro2 packages through Composer for this workflow.

The packages' `web_files` manifest entries identify files that must be copied
manually from the matching source tree's `web/` directory into the public web
root. Hydro2 2.5.0 does not discover Composer-installed Hydro2 packages at
runtime, bundle package assets, or publish assets automatically.

Applications upgrading from an all-in-one Hydro2 installation must include
the optional packages for the features they use. In particular, MySQL
persistence is no longer part of Core and is provided by Hydro2MySql. Review
the source-copy [installation and upgrade procedure](../examples/source-copy-consumer/README.md)
before replacing deployed files.

This release does not provide an automated database migration runner or
package migration scripts. Back up persistent application data and assess
application-specific data compatibility before upgrading.

## References

- [PHP contracts and interfaces](./api.md)
- [HTTP endpoints by package](./api-endpoints.md)
- [Architecture and package boundaries](./architecture.md)
