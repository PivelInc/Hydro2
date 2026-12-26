# Browser smoke test

The browser smoke test starts the minimal reference app with an isolated
temporary application directory and checks its rendered page, required Core
CSS/module responses, and browser errors.

From the repository root:

```sh
composer install
npm ci --prefix tests/browser
npm exec --prefix tests/browser -- playwright install chromium
npm test --prefix tests/browser
```

CI runs this check with Chromium on PHP 8.4. The temporary app directory and
PHP development server are removed when the test command exits.
