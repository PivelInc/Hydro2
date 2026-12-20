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

## License

Hydro2 is distributed under the [MIT License](./LICENSE).
