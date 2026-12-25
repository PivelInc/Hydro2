# API collection

`Hydro2 combined Test Sequence.postman_collection.json` is a sanitized
Postman v2.1 export of the pre-extraction, monolithic API test sequence. It
still needs review against the current optional-package routes before it can
be treated as the 2.5.0 API suite or enabled in CI.

The collection uses `baseUrl`, `adminEmail`, and `adminPassword` variables.
They are intentionally empty in the committed collection. Set them in a local
Postman environment, with `baseUrl` set to the application origin without a
trailing slash. `adminEmail` must match the email and `adminPassword` the
password supplied to the initial-user setup command. Mark the password
variable as secret in Postman and never export an environment containing the
populated credentials:

`php hydro2 CreateAdminUser email=<email> password=<password>`

Create that account only in a disposable test deployment with Hydro2Identity
installed. The authenticated requests assume this CLI-created user exists;
they do not rely on an existing account. Do not commit an environment exported
with populated credentials. Local Postman environment exports in this
directory are ignored by Git.

The collection's email addresses and hosts use the reserved `.invalid` domain,
and its profile passwords are dummy values. Keep the suite isolated from
production services, especially when exercising outbound-email requests.
