# HTTP API endpoints by package

This reference lists the HTTP routes registered by the first-party Hydro2
packages in the 2.5.0 source tree. Routes are relative to the application
origin. A route is available only when its package manifest and dependencies
are loaded successfully.

Requests can provide arguments as query parameters, standard PHP form fields,
or a JSON object with `Content-Type: application/json`. Identity login creates
the `sridkey` session cookie; send it with requests that require authentication.
If a realtime token provider is available, login may also return a `tidal_token`.
Several protected routes deliberately return `404` when the caller lacks
permission. Permission names in the tables are abbreviated; the registered keys
include the owning package prefix, such as
`pivel/hydro2identity/viewusers`.

## Hydro2 Core

Core supplies the route-discovery and dispatch infrastructure, but no
package-specific JSON REST API. Its fallback routes render the default page at
`GET /` and `POST /`; unmatched `GET` and `POST` paths return `404` after
package routes have been considered.

## Hydro2Identity

Implementation: [Identity controllers](../app/Pivel/Hydro2Identity/Controllers/).

### Login, users, and sessions

| Method | Path | Access | Behavior |
| --- | --- | --- | --- |
| `POST` | `/api/hydro2/identity/sessions`, `/api/hydro2/identity/login`, `/login`, `/api/login` | Public | Accepts `email` and `password`; returns authentication state and sets `sridkey` on success. |
| `GET` | `/login` | Public | Renders the login page, or redirects an already-authenticated user. |
| `GET` | `/logout` | Session optional | Expires the current session and redirects to `/login`. |
| `GET` | `/api/hydro2/identity/users` | `viewusers` | Returns the matching user list; supports the framework's list query options. |
| `POST` | `/api/hydro2/identity/users` | `createusers` | Creates a user from required `email` and `name`, with optional `role_id`, `enabled`, and `needs_review`; sends an email-verification message. Returns `201`. |
| `GET` | `/api/hydro2/identity/users/{uuid}` | `viewusers` | Returns one user. |
| `POST` | `/api/hydro2/identity/users/{uuid}` | `manageusers` | Updates `email` and `name`; administrators may also set `role_id`, `needs_review`, `enabled`, `reset_failed_login_attempts`, and `reset_failed_2fa_attempts`. Returns `204`. |
| `DELETE` | `/api/hydro2/identity/users/{uuid}` | `manageusers` | Deletes a user. Returns `204`. |
| `GET` | `/api/hydro2/identity/users/{uuid}/sessions` | `viewusersessions`, or the user themself | Lists sessions for a user. |
| `DELETE` | `/api/hydro2/identity/sessions/{sessionid}` | `endusersessions`, or the session owner | Expires a session. Returns `204`. |
| `POST` | `/api/hydro2/identity/users/{uuid}/changepassword`, `/api/hydro2/identity/changeuserpassword` | Current password or valid reset token | Accepts `new_password` and either `password` or `reset_token`; sends a password-change notification. Returns `204` on success. |
| `POST` | `/api/hydro2/identity/users/{uuid}/sendpasswordreset`, `/api/hydro2/identity/sendpasswordreset` | Public | Accepts a user `uuid` or `email`; creates a reset token and sends a reset email. Returns `204` on success. |
| `GET` | `/verifyuseremail[/{uuid}]`, `/resetpassword[/{uuid}]` | Token-based browser flows | Renders email-verification and password-reset pages; these are HTML flows, not JSON endpoints. |

Changing a user's email address triggers verification and notification emails.
The `changeuserpassword` alias accepts `uuid` or `email` to identify the user;
the path form identifies the user with `{uuid}`.
The `CreateAdminUser` command creates the initial administrator from the CLI;
it is not an HTTP endpoint. Permission keys are defined by
[`Pivel\Hydro2Identity\Models\Permissions`](../app/Pivel/Hydro2Identity/Models/Permissions.php).
Email-verification and password-reset routes can send email; use a test email
provider when exercising them.

### User roles and permissions

| Method | Path | Access | Behavior |
| --- | --- | --- | --- |
| `GET` | `/api/hydro2/identity/userroles` | `manageuserroles`, `createusers`, or `manageusers` | Returns the matching role list. |
| `POST` | `/api/hydro2/identity/userroles` | `createuserroles` | Creates a role. Accepts `name`, `description`, `max_login_attempts`, `max_session_length_minutes`, `days_until_2fa_setup_required`, `challenge_interval`, `max_2fa_attempts`, and a list of permission keys. Returns `201`. |
| `GET` | `/api/hydro2/identity/userroles/{id}` | `manageuserroles`, `createusers`, or `manageusers` | Returns one role. |
| `POST` | `/api/hydro2/identity/userroles/{id}` | `manageuserroles` | Updates the role fields listed above and replaces its permission list. Returns `204`. |
| `DELETE` | `/api/hydro2/identity/userroles/{id}` | `manageuserroles` | Deletes a role with no assigned users. Returns `204`; returns `409` while users still have the role. |
| `GET` | `/api/hydro2/identity/permissions` | `manageuserroles` or `createuserroles` | Lists available permission keys. |

`{id}` is an integer role ID; `{uuid}` is a user UUID. Invalid permission keys
are rejected with `422`. Role and user list routes support the framework's
search, sort, and pagination query options.

## Hydro2Admin

Implementation: [Admin controllers](../app/Pivel/Hydro2Admin/Controllers/).
Protected API routes require the `sridkey` session and the permission shown.
Missing permission is generally reported as `404`.

### Persistence profiles

All routes below require `managepersistenceprofiles`.

| Method | Path | Behavior |
| --- | --- | --- |
| `GET` | `/api/hydro2/persistence/profiles` | Lists configured profiles. |
| `GET` | `/api/hydro2/persistence/providers` | Lists registered persistence providers. |
| `POST` | `/api/hydro2/persistence/validatehost` | Accepts `provider` and `host`; returns `204` when valid, otherwise `400`. |
| `POST` | `/api/hydro2/persistence/validateuser` | Accepts `provider`, `host`, and optional `username`/`password`; returns validation results including `cancreatedb` and `availabledatabaseschemas`. |
| `POST` | `/api/hydro2/persistence/profiles`, `/api/hydro2/persistence/profiles/{key}` | Saves a profile using `provider`, `host`, optional `username`, `password`, and `database`. The path key is optional and defaults to `primary`. Returns `204`. |

### Outbound email profiles

All routes below require `manageoutboundemailprofiles`.

| Method | Path | Behavior |
| --- | --- | --- |
| `GET` | `/api/hydro2/email/outboundprofiles` | Lists configured outbound profiles. |
| `GET` | `/api/hydro2/email/outboundprofileproviders` | Lists registered outbound-email providers. |
| `GET` | `/api/hydro2/email/outboundprofiles/{key}` | Returns one profile. |
| `POST` | `/api/hydro2/email/outboundprofiles` | Creates a profile; `key` is required. |
| `POST` | `/api/hydro2/email/outboundprofiles/{key}` | Creates or updates a profile. |
| `DELETE` | `/api/hydro2/email/outboundprofiles/{key}` | Deletes a profile. Returns `204`. |
| `POST` | `/api/hydro2/email/outboundprofiles/{key}/test` | Sends a test message to optional `to` (defaults to the current user's address). Returns `204` on success. |

Create and update accept profile fields including `label`, `type`,
`sender_address`, `sender_name`, `require_auth`, `username`, `password`,
`host`, `port`, and `secure`. The test route performs a real outbound send;
use only a disposable profile and recipient in non-production tests.

### Admin panel

`GET /admin` and `GET /admin/{*path}` serve the Admin HTML interface. An
unauthenticated request redirects to `/login`; an authenticated user requires
`viewadminpanel`, otherwise the route returns `403`.

## Hydro2Tidal

Implementation: [Tidal controllers](../app/Pivel/Hydro2Tidal/Controllers/).

| Method | Path | Access | Behavior |
| --- | --- | --- | --- |
| `GET` | `/api/hydro2/tidal/status` | Public | Returns `status` (boolean), `state` (`starting`, `running`, `stopping`, or `stopped`), and `public_url`. |
| `POST` | `/api/hydro2/configuration/settings` | `managehydro2configuration` | Saves environment, Tidal, and logging settings. Requires `environment_type`, `tidal_listen_address`, `tidal_listen_port`, `tidal_internal_host`, `tidal_path`, `tidal_public_url`, `core_log_path`, `core_log_level`, `tidal_log_path`, and `tidal_log_level`. |
| `POST` | `/api/hydro2/configuration/tidal/start` | `managehydro2configuration` | Starts the Tidal worker. |
| `POST` | `/api/hydro2/configuration/tidal/stop` | `managehydro2configuration` | Stops the Tidal service. |
| `POST` | `/api/hydro2/configuration/tidal/restart` | `managehydro2configuration` | Stops and starts the Tidal worker. |

The configuration and control routes return JSON; a worker-control failure
returns `503`. The Tidal package also provides the `TidalStart` and
`TidalStop` CLI commands, which are separate from this HTTP API.

## Packages without direct HTTP endpoints

- **Hydro2UI** provides view components and browser assets; the Admin pages
  render these assets, but the package has no controller-owned API routes.
- **Hydro2Email** provides message and outbound-provider services. Profile
  management is exposed through Hydro2Admin's outbound-email routes above.
- **Hydro2MySql** registers a persistence provider when installed. It is
  discoverable through Hydro2Admin's persistence-provider endpoint and has no
  package-owned HTTP routes.

Core and optional package PHP interfaces are documented in the
[Core API reference](./api.md) and the corresponding package sources.
