# Hydro2

[![Tests](https://github.com/PivelInc/Hydro2/actions/workflows/ci.yml/badge.svg?branch=roadmap/runtime-baseline)](https://github.com/PivelInc/Hydro2/actions/workflows/ci.yml)

Hydro2 is a modular PHP framework with optional UI, Identity, Email, Tidal, and
Admin packages.

See the [architecture contracts](./docs/architecture.md) for the kernel and
package boundaries, and the [UI system guide](./docs/ui-system.md) for Twig
templates, component composition, and client-side conventions.
The [API reference](./docs/api.md) documents the core PHP entry points and
interfaces, while the [package HTTP endpoint reference](./docs/api-endpoints.md)
lists endpoints by package. The [release roadmap](./docs/roadmap.md) tracks the
proposed distribution and deployment work. The [changelog](./CHANGELOG.md)
records user-facing release changes.

## Requirements

- PHP 8.3 or newer, before PHP 9.0
- Composer 2
- PHP extension `pdo`

Hydro2Tidal additionally requires the `sockets` extension. SMTP TLS requires
`openssl`. The MySQL and SQLite persistence providers additionally require
`pdo_mysql` and `pdo_sqlite`, respectively. The MySQL adapter is distributed
as the optional `Pivel/Hydro2MySql` package; JSON and SQLite persistence remain
available from Hydro2 core.

## Install and run

From the Hydro2 repository root:

```sh
composer install
php -S 127.0.0.1:8000 -t web web/router.php
```

The repository root is a development project that consumes the Core and
optional packages through local Composer path repositories. Each distributable
package has its own Composer metadata alongside its Hydro2 `manifest.json`.
The clean consumer fixture under
[examples/composer-consumer](./examples/composer-consumer/README.md) verifies
that consumers can select packages without the monorepo's autoload mappings.

Open <http://127.0.0.1:8000/>. The built-in PHP server command is for local
development only. In deployment, point the web server document root at `web/`
and configure it to route non-file requests to `web/index.php`.

For this source-copy release, the root tag `v2.5.0` identifies the monorepo
snapshot; the optional packages in it carry their `1.0.0` manifest versions.
This does not publish independent Composer package releases. Decide the
package-specific Composer version and tag mapping before publishing Composer
artifacts.

## Tests

Install the development dependencies and run the test suite with:

```sh
composer install
composer test
```

Continuous integration runs the suite on PHP 8.3, 8.4, and 8.5.

The [source-copy consumer fixture](./examples/source-copy-consumer/README.md)
documents and verifies manual package and web-file copying without the
monorepo's package autoloader. From the repository root, run it with:

```sh
composer install --working-dir=examples/source-copy-consumer --prefer-dist --no-interaction
php examples/source-copy-consumer/verify.php
```

## Minimal reference app

The [minimal reference app](./examples/minimal-app) demonstrates an application
package that uses Hydro2 routing, the built-in view templates, and JSON-backed
configuration without loading the Admin, identity, email, Tidal, or MySQL
packages. From the repository root, start it with:

```sh
php -S 127.0.0.1:8001 -t examples/minimal-app/public examples/minimal-app/public/router.php
```

Open <http://127.0.0.1:8001/>. Save a message with:

```sh
curl -X POST -d "message=Hello from my app" http://127.0.0.1:8001/api/message
```

The message is stored in the framework's JSON-backed configuration entity and
rendered by the app's own view template. Runtime data and logs are written
under `examples/minimal-app/app/`.

## Tidal configuration

Tidal listens on `0.0.0.0:8080` by default, while its public websocket URL is
derived from the HTTP request's scheme and host (`ws` for HTTP and `wss` for
HTTPS) with the `/ws` path. Set an explicit public URL for deployments using a
reverse proxy, nonstandard public port, or different websocket path.

Install Hydro2Admin, Hydro2Identity, and Hydro2Tidal to manage these settings in
the Admin panel at **Hydro2 > Configuration > Framework**
(`/admin/hydro2/config/framework`). Users need the
`managehydro2configuration` permission. The page configures the IPv4 listen
address and port, internal host used by Hydro2's event publisher, WebSocket
path, optional public `ws://` or `wss://` URL, and separate core and Tidal log
files and minimum levels. The internal host defaults to `127.0.0.1`; the path
defaults to `/ws`.

Settings are stored by Hydro2; The page also shows the worker status and
provides start, stop, and restart controls. If saved listener or logging
settings differ from a running worker, restart Tidal to apply them. Tidal's
status and stop-signal files are kept under the application's `.state/tidal`
directory by default.

The default listener binds to all IPv4 interfaces. Restrict the listen address
and apply appropriate firewall rules for your deployment. Tidal does not
terminate TLS itself; deployments using HTTPS should expose a `wss://` public
URL and configure TLS termination at the reverse proxy.

The HTTP status endpoint returns `status` as a boolean for compatibility,
`state` as `starting`, `running`, `stopping`, or `stopped`, and the resolved
`public_url`. Import the browser client and pass that URL to `Tidal.Connect()`
when using a non-default public endpoint:

```js
import { Tidal } from "/h2_modules/Pivel/Hydro2Tidal/Tidal.js";

Tidal.Connect(token, publicUrl);
```

## License

Hydro2 is distributed under the [MIT License](./LICENSE).
