# Hydro2 Composer consumer fixture

This fixture resolves Hydro2 Core and Hydro2UI from their package-level Composer
metadata. It intentionally does not include the monorepo's root autoload rules
or other optional Hydro2 packages.

From this directory, run:

```sh
composer install --prefer-dist --no-interaction
php verify.php
```

The fixture uses local path repositories to test development before package
publication. Its version overrides mirror the package manifests; published
consumers will resolve versions from Composer repositories instead.
`verify.php` checks that Composer installed and autoloaded Core and UI, and did
not install or expose the other optional packages.
