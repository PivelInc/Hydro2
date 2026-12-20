# Hydro2

[![Tests](https://github.com/PivelInc/Hydro2/actions/workflows/ci.yml/badge.svg?branch=roadmap/runtime-baseline)](https://github.com/PivelInc/Hydro2/actions/workflows/ci.yml)

Hydro2 is a modular PHP framework with a browser UI and the Tidal websocket
server.

See the [architecture contracts](./docs/architecture.md) for the kernel and
package boundaries.

## Requirements

- PHP 8.3 or newer, before PHP 9.0
- Composer 2
- PHP extensions `pdo` and `sockets`

The MySQL and SQLite persistence providers additionally require `pdo_mysql` and
`pdo_sqlite`, respectively.
The MySQL adapter is distributed as the optional `Pivel/Hydro2MySql` package;
JSON and SQLite persistence remain available from Hydro2 core.

## Install and run

From the Hydro2 repository root:

```sh
composer install
php -S 127.0.0.1:8000 -t web web/router.php
```

Open <http://127.0.0.1:8000/>. The built-in PHP server command is for local
development only. In deployment, point the web server document root at `web/`
and configure it to route non-file requests to `web/index.php`.

The Composer package version is derived from Git tags. Keep each release tag
and the four-part version in `app/Pivel/Hydro2/manifest.json` aligned when
preparing a release; development branches retain the last released package
version.

## Tests

Install the development dependencies and run the test suite with:

```sh
composer install
composer test
```

Continuous integration runs the suite on PHP 8.3, 8.4, and 8.5.

## Tidal configuration

Tidal listens on `0.0.0.0:8080` by default, while its public websocket URL is
derived from the HTTP request's scheme and host (`ws` for HTTP and `wss` for
HTTPS) with the `/ws` path. Set an explicit public URL for deployments using a
reverse proxy, nonstandard public port, or different websocket path. Configure
deployments with:

- `HYDRO2_TIDAL_LISTEN_ADDRESS` and `HYDRO2_TIDAL_LISTEN_PORT` for the
  IPv4 listener.
- `HYDRO2_TIDAL_INTERNAL_HOST` for Hydro2's server-side event publisher
  (defaults to `127.0.0.1`).
- `HYDRO2_TIDAL_PATH` for the listener handshake path (defaults to `/ws`).
- `HYDRO2_TIDAL_PUBLIC_URL` to override the public `ws://` or `wss://` URL,
  including its externally routed path.
- `HYDRO2_TIDAL_STATE_DIRECTORY` to select the directory used for process
  status and stop signals.

The HTTP status endpoint returns `status` as a boolean for compatibility,
`state` as `starting`, `running`, `stopping`, or `stopped`, and the resolved
`public_url`. Pass that URL to `H.Tidal.Connect(token, publicUrl)` when using a
non-default public endpoint.

## License

Hydro2 is distributed under the [MIT License](./LICENSE).
