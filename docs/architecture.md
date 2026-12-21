# Hydro2 architecture contracts

This document defines the target boundaries for Hydro2's kernel and packages.
It is a migration contract: existing APIs remain supported until a change is
explicitly released as breaking.

## Kernel boundary

The kernel owns application bootstrap and shutdown, package discovery and
validation, dependency injection, HTTP request/response types, route
registration and dispatch, logging, and the extension contracts for entities
and views. It must not require identity, email, admin UI, a particular database
driver, or a running Tidal process for an ordinary HTTP application to boot.

Tidal remains a first-party capability shipped with Hydro2. Its server process
and transport are isolated behind service interfaces and are started only when
requested.

## Stable contracts

### Routing and HTTP

- Route definitions declare an HTTP method and normalized path.
- Matching and precedence are deterministic; path parameters are exposed on the
  request and do not silently overwrite query or body values.
- A handler returns a response. Exceptions become logged server errors, while
  invalid route definitions and invalid application configuration fail during
  bootstrap with actionable diagnostics.
- Applications can add routes without changing the kernel router.

### Dependency injection

- A binding maps a service identifier (normally an interface) to an
  implementation and an explicit lifetime.
- Singleton instances are shared by the application; transient instances are
  created for each resolution. Request-specific objects are never retained by
  an application singleton.
- Missing bindings, invalid implementations, circular dependencies, and
  constructor failures are explicit errors, not null or partially constructed
  services.
- Application bindings can replace defaults without editing framework
  manifests.

### Persistence and entities

- Entity metadata and repository operations are independent of a provider.
- Providers implement the same CRUD, query, ordering, paging, and value
  conversion semantics. Unsupported operations and connection failures are
  explicit and consistent.
- JSON, SQLite, and MySQL are adapters. Provider-specific behavior is exposed as
  a capability rather than assumed to be portable.
- Entity and repository interfaces remain usable without loading an optional
  driver.

### Views and assets

- A view receives explicit data and produces a rendered string or response.
- `ITemplateRenderer` is the rendering boundary. `TwigTemplateRenderer` is an
  optional Twig 3 adapter with HTML autoescaping and strict variable checks.
- Twig views use a sibling `.template.twig` file and an explicit
  `GetTemplateData()` array. Email views use separate HTML and plaintext
  templates and declare their subject in PHP.
- The custom parser remains temporarily for Hydro2 views not yet migrated; new
  templates must use Twig. See [ui-system.md](./ui-system.md) for authoring and
  migration guidance.
- Resource publication is still being migrated from class attributes and
  inline assets to package-declared browser files.
- The kernel exposes the rendering and asset-registration contracts; concrete
  UI components and view engines can be packages.

### Application lifecycle

The lifecycle is ordered: load configuration, discover and validate packages,
register bindings, build routes, handle requests, then run shutdown hooks.
Failure at any bootstrap phase prevents the application from reporting
readiness. Shutdown hooks are idempotent and report failures through the
framework logger.

## Tidal endpoint and lifecycle

Tidal configuration has one source of truth for its internal listen address and
port, public websocket URL and path, and TLS termination expectations. Browser
connections and server-side publishing derive their endpoints from that
configuration; neither embeds a separate host, scheme, port, or path.
Framework settings are stored as key-value configuration entries using the
JSON-backed `persistence_profile_store`. Admin users with the
`managehydro2configuration` permission can edit the environment type, Tidal
listener and public URL, and core/Tidal log destinations and severity levels
under `/admin/hydro2/config/framework`. Relative log paths are resolved from
the application directory. Framework configuration is not read from process
environment variables.

The public health contract reports `starting`, `running`, `stopping`, or
`stopped`; `running` is written only after the listener has bound and begun
accepting connections. State is kept in an application-specific directory and
uses an identity independent of the listener address and port. Its heartbeat
includes a startup configuration fingerprint; the Admin panel reports when
saved Tidal or logging settings differ from the running worker. A stale
heartbeat reports `stopped`. An operating-system process check is not by
itself proof that the listener is accepting connections. TLS may terminate at
a reverse proxy, but the public `wss` URL and internal transport must be
configurable independently.
Admin start controls launch Tidal in a separate PHP CLI worker; stop controls
use the shared file-based stop signal and wait for the worker to exit. The
launcher uses native process detachment for Windows and POSIX systems rather
than relying on shell-specific daemon commands. Authorized administrators can
start, stop, and restart the worker from the Hydro2 configuration page. The
worker invokes the normalized `TidalStart` CLI route; the `~` in its route
declaration suppresses the route prefix and is not part of the CLI argument.

Core and Tidal logs use independent file paths and minimum severity levels.
Tidal messages are written through the Tidal log channel and also emitted by
the same logger to CLI output, subject to that channel's threshold.

## Package manifests

Manifests have a schema version distinct from the package release version.
Package identity is `vendor/name`; package releases and minimum dependency
versions use Semantic Versioning. A manifest declares required PHP/extensions,
dependencies, autoloading, and registrations such as services, controllers,
providers, views, and assets. Legacy four-part numeric versions are accepted
only when reading manifests without a schema version.

The loader validates the complete dependency graph before registration. Missing
packages, incompatible constraints, malformed metadata, and dependency cycles
are reported with the package and requirement involved. The loader does not
silently remove packages from the graph.

## Compatibility and extraction

Contract changes are introduced behind adapters where practical. Existing
behavior is covered by contract tests before implementations are moved.
Deprecated entry points remain available for a documented transition period;
breaking changes require a major release and migration notes.

The intended optional boundaries are identity/account management, email,
admin UI, and database drivers. Applications that do not install those packages
should not load or configure their services. Tidal is included in the Hydro2
distribution but remains an independently managed service.
The MySQL persistence adapter is the first extracted package boundary:
`Pivel/Hydro2MySql` depends on Hydro2 core, while the JSON and SQLite adapters
remain in core. The previous Hydro2 MySQL class name remains as a compatibility
subclass for applications that install the optional package.

Older CCMS packages and future content-management features are outside this
contract and are not part of this migration.
