# API integration tests

The Postman v2.1 collections are reconciled with the current package routes:

- `collections/identity.postman_collection.json` covers Identity login/logout,
  user, and user-role APIs.
- `collections/admin.postman_collection.json` covers Admin persistence and
  outbound-email profile APIs, plus the admin page. It does not send test
  email or connect to an external persistence service.
- `collections/tidal.postman_collection.json` covers the Tidal status API.

Run the suite from the repository root with Node.js 22.13 or newer, after
installing the root Composer dependencies:

```sh
npm ci --prefix tests/api
npm test --prefix tests/api
```

The runner creates a temporary application directory, seeds a disposable
admin using the `CreateAdminUser` CLI route, starts PHP's built-in server, and
runs each collection with a temporary Newman environment. It removes the
temporary app and credentials afterward. The test admin email uses the
reserved `.invalid` domain; tests do not require an existing account,
developer-provided credentials, or external services.

The runner writes a summary to
`tests/api/test-results/api-integration-report.json`. It contains collection
names, statuses, and aggregate counts only. The detailed Newman reports and
temporary environment are not retained. CI uploads this sanitized summary as
the `api-integration-report` artifact.

On Windows, PHP must be available on `PATH`; the runner supports `.bat` PHP
shims. Set `PHP_BINARY` to a specific PHP executable if multiple installations
are present.

The lockfile overrides older Newman dependency constraints with patched
releases. `newman-faker-compat.cjs` adapts the newer Faker API expected by those
patched dependencies; keep it until Postman Collection removes its legacy API
dependency.
