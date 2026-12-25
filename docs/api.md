# Hydro2 PHP API

This reference describes public PHP contracts for Hydro2 Core and its
first-party packages. All packages currently use lock-step versioning.
Optional package contracts are available only when the package source is
present in a runtime-discovered application directory and its manifest loads.
For HTTP endpoints, see the
[package API endpoint reference](./api-endpoints.md).

| Package | Composer package | PHP namespace | Version |
| --- | --- | --- | --- |
| Hydro2 Core | `pivel/hydro2` | `Pivel\Hydro2\` | `2.5.0` |
| Hydro2 Identity | `pivel/hydro2-identity` | `Pivel\Hydro2Identity\` | `2.5.0` |
| Hydro2 Email | `pivel/hydro2-email` | `Pivel\Hydro2Email\` | `2.5.0` |
| Hydro2 Admin | `pivel/hydro2-admin` | `Pivel\Hydro2Admin\` | `2.5.0` |
| Hydro2 Tidal | `pivel/hydro2-tidal` | `Pivel\Hydro2Tidal\` | `2.5.0` |
| Hydro2 UI | `pivel/hydro2-ui` | `Pivel\Hydro2UI\` | `2.5.0` |
| Hydro2 MySQL | `pivel/hydro2-mysql` | `Pivel\Hydro2MySql\` | `2.5.0` |

## Hydro2 Core (`pivel/hydro2`)

## Creating and running an application

`Pivel\Hydro2\Hydro2::CreateHydro2App()` creates the framework application,
registers the package autoloader and core services, validates package
dependencies, and registers controllers and services from usable package
manifests.

```php
use Pivel\Hydro2\Hydro2;

$app = Hydro2::CreateHydro2App(
    webDir: __DIR__ . '/public',
    appDir: __DIR__ . '/app',
    additionalAppDirs: [__DIR__ . '/modules'],
);

$app->Run();
```

`webDir` is the web document directory, `appDir` is the primary package
directory, and `additionalAppDirs` contains other package directories. Omit
these arguments to use the framework defaults. Package discovery, autoloading,
and manifest registration are described in the
[architecture guide](./architecture.md).

The application also exposes:

- `RegisterSingleton($class, $interface = null)` and
  `RegisterTransient($class, $interface = null)` for dependency registration.
- `ResolveDependency($classOrInterface, $args = [])` to construct or retrieve a
  registered dependency. Constructor parameters are injected when their types
  are registered; `$args` supplies remaining constructor arguments.
- `ResolveOptionalDependency($classOrInterface)` to resolve a registered
  optional capability or receive `null` when it is not registered.
- `processRequest(Request $request)` to dispatch an already-created request.

Services declared in package manifests are registered by the framework during
application creation. Register custom services before resolving them.

## Declaring HTTP routes

Routes are discovered from controller classes listed in package manifests.
Controller methods marked with `#[Route]` return an HTTP `Response`; a
`#[RoutePrefix]` may be applied to the controller class.

```php
use Pivel\Hydro2\Controllers\BaseController;
use Pivel\Hydro2\Extensions\Route;
use Pivel\Hydro2\Extensions\RoutePrefix;
use Pivel\Hydro2\Models\HTTP\JsonResponse;
use Pivel\Hydro2\Models\HTTP\Method;
use Pivel\Hydro2\Models\HTTP\Request;
use Pivel\Hydro2\Models\HTTP\Response;

#[RoutePrefix('api/example')]
final class ExampleController extends BaseController
{
    public function __construct(Request $request)
    {
        parent::__construct($request);
    }

    #[Route(Method::GET, 'status')]
    public function GetStatus(): Response
    {
        return new JsonResponse(['status' => 'ok']);
    }
}
```

The example handles `GET /api/example/status`. Route methods may be repeated
on one method. A route path beginning with `~` bypasses the class prefix.

## Core service interfaces

These interfaces are the stable injection points for core services and
extension implementations. Resolve and type-hint interfaces rather than
concrete service classes where an interface is provided.

### Configuration

`Pivel\Hydro2\Services\IConfigurationService` stores string values:

- `Get(string $key, ?string $default = null): ?string` returns the saved value
  or the default.
- `GetAll(): array<string, string>` returns all values indexed by key.
- `Set(string $key, string $value): void` creates or replaces a value.
- `Delete(string $key): bool` deletes a value and reports whether it existed.

The built-in implementation persists entries using the configured entity
provider. Empty keys and persistence failures are reported as exceptions.

### Logging and environment

- `ILoggerService` provides `Info`, `Warn`, `Error`, and `Debug`, each accepting
  a package/channel name and message.
- `IEnvironmentService::GetEnvironmentType(): EnvironmentType` returns
  `Production`, `Staging`, or `Development`.

### Realtime capability

`IRealtimeTokenService` is an optional Core capability, so Identity does not
require a specific realtime package:

- `IsAvailable(): bool` reports whether token creation is available.
- `CreateUserToken(DateTime $expires, string $userId): ?string` returns a
  user-scoped token, or `null` when the provider cannot create one.

### Entity persistence

`IEntityService` selects repositories and providers for entity classes:

- `GetRepository(string $entityClass): IEntityRepository` returns the
  repository for an entity type.
- `GetProvider(string $entityClass): IEntityPersistenceProvider` returns the
  provider selected for that entity.
- `SavePersistenceProfile(EntityPersistenceProfile $profile): bool` creates or
  updates a provider profile.
- `Read(string $entityClass, Query $query): object` reads one matching entity.
- `GetAvailableProviders(): array` lists registered provider class names.
- `IsProviderValid(string $providerClass): bool`,
  `IsHostValid(EntityPersistenceProfile $profile): bool`, and
  `IsUserValid(EntityPersistenceProfile $profile): bool` validate a provider
  and its connection settings.

`IEntityRepository<TEntity>` operates on one entity class. `Read()` returns
matching entities and accepts a nullable `Query`; `ReadById()` returns one
entity or `null`; `Count()` counts matches; and `Create()`, `Update()`, and
`Delete()` report success as booleans. `CreateCollection()` creates missing
storage for the entity. `ReadByIdIntoSubEntity()` populates an existing related
entity object.

`IEntityPersistenceProvider` is the storage adapter contract. Implementations
validate persistence profiles, expose optional database-schema operations,
create collections from `EntityDefinition`, and implement `Select`, `Count`,
`Insert`, `InsertOrUpdate`, and `Delete`. Providers must also implement the
static `ConvertValueToStorage()` and `ConvertValueFromStorage()` conversions.
Selection and mutation methods may throw `TableNotFoundException` when the
target collection does not exist.

Queries are composed with `Pivel\Hydro2\Extensions\Query`:

```php
use Pivel\Hydro2\Extensions\Query;
use Pivel\Hydro2\Models\Database\Order;

$query = (new Query())
    ->Equal('enabled', true)
    ->OrderBy('name', Order::Ascending)
    ->Slice(0, 25);

$users = $entityService->GetRepository(User::class)->Read($query);
```

Filter conditions are parameterized by the query/provider layer. Available
conditions include equality and comparisons, `Like`/`NotLike`, spatial
predicates, boolean query composition, pagination, and ordering. See the
`Query` class for the complete method list.

### View rendering and JSON conversion

- `ITemplateRenderer::Render(string $templatePath, array $data = [],
  string|bool $autoescape = 'html', ?Closure $viewRenderer = null): string`
  renders a template. The optional callback lets templates render nested
  Hydro2 views.
- `JsonDeserializable::jsonDeserialize(mixed $object): ?self` is implemented by
  value types that can be reconstructed from decoded JSON. Return `null` when
  the input cannot be converted.

For view composition, asset requirements, Twig conventions, and client-side
components, see the [UI system guide](./ui-system.md).

### Admin page extension contract

Feature packages can contribute an Admin page without depending on Hydro2Admin.
Extend Core's `BaseAdminPanelViewPage`, provide its `Content` value, and
reference the page class from an `admin_panel_nodes` manifest entry. The Admin
host resolves and renders the page as a normal Core view.

### Core contract source reference

Interface sources are the canonical method signature references; the final
entry is the Core page extension base class:

- [IConfigurationService](../app/Pivel/Hydro2/Services/IConfigurationService.php)
- [ILoggerService](../app/Pivel/Hydro2/Services/ILoggerService.php)
- [IEnvironmentService](../app/Pivel/Hydro2/Services/IEnvironmentService.php)
- [IRealtimeTokenService](../app/Pivel/Hydro2/Services/IRealtimeTokenService.php)
- [IEntityService](../app/Pivel/Hydro2/Services/Entity/IEntityService.php)
- [IEntityRepository](../app/Pivel/Hydro2/Services/Entity/IEntityRepository.php)
- [IEntityPersistenceProvider](../app/Pivel/Hydro2/Services/Entity/IEntityPersistenceProvider.php)
- [ITemplateRenderer](../app/Pivel/Hydro2/Views/Rendering/ITemplateRenderer.php)
- [JsonDeserializable](../app/Pivel/Hydro2/Extensions/JsonDeserializable/JsonDeserializable.php)
- [BaseAdminPanelViewPage](../app/Pivel/Hydro2/Views/BaseAdminPanelViewPage.php)

## Optional package contracts

The package namespaces below follow their PSR-4 mappings. Hydro2Identity,
Hydro2Email, Hydro2Admin, Hydro2Tidal, Hydro2UI, and Hydro2MySql are Composer
packages named `pivel/hydro2-{identity,email,admin,tidal,ui,mysql}`.

### Hydro2Identity (`Pivel\Hydro2Identity`)

`IIdentityService` is the package's service contract and is registered as a
singleton by the Identity manifest. It uses Core `Request` and `Query` types
and returns Identity domain objects.

| Area | Contract |
| --- | --- |
| Users | `GetVisitorUser(): User`, `GetUserFromRequestOrVisitor(Request): User`, `IsEmailInUseByUser(string): bool`, `CreateNewUser(string, string, bool, UserRole): ?User`, `UpdateUser(User &$user): bool`, `DeleteUser(User): bool`, `GetUsersMatchingQuery(Query): User[]`, `GetUserFromId(string): ?User`, and `GetUserFromEmail(string): ?User`. `GetUserFromRequestOrVisitor()` returns the visitor identity when the request has no valid session. |
| Verification | `GetEmailVerificationUrl(Request, User, bool $regenerate = false): string` creates a verification URL; pass `true` to regenerate its token. |
| Sessions | `GetSessionFromRequest(Request, $random_id = null, $key = null, $ignore_browser = false): ?Session`, `GetSessionFromRandomId(string): ?Session`, `StartSession(User, Request): ?Session`, and `ExpireSession(Session &$session): bool`. |
| Roles | `GetVisitorUserRole(): UserRole`, `GetDefaultNewUserRole(): UserRole`, `GetUserRoleFromId(int): ?UserRole`, `GetUserRolesMatchingQuery(Query): UserRole[]`, `CreateNewUserRole(UserRole &$role): ?UserRole`, `UpdateUserRole(UserRole &$role): bool`, and `DeleteUserRole(UserRole): bool`. |
| Password resets and permissions | `GetPasswordResetTokenFromString(string): ?PasswordResetToken`, `GetPasswordResetUrl(Request, User, PasswordResetToken): string`, and `GetAvailablePermissions(): Permission[]`. |

The service interface is
[IIdentityService](../app/Pivel/Hydro2Identity/Services/Identity/IIdentityService.php);
the registered implementation is
[IdentityService](../app/Pivel/Hydro2Identity/Services/IdentityService.php).
The main domain types are [User](../app/Pivel/Hydro2Identity/Models/Identity/User.php),
[UserRole](../app/Pivel/Hydro2Identity/Models/Identity/UserRole.php),
[Session](../app/Pivel/Hydro2Identity/Models/Identity/Session.php),
[PasswordResetToken](../app/Pivel/Hydro2Identity/Models/Identity/PasswordResetToken.php),
and [Permission](../app/Pivel/Hydro2Identity/Models/Identity/Permission.php).
`UserRole` exposes `HasPermission()`, `GrantPermission()`, and
`DenyPermission()` for permission checks and changes. Permission identifiers
are defined by the [Permissions enum](../app/Pivel/Hydro2Identity/Models/Permissions.php).
The registered
[UserNotificationService](../app/Pivel/Hydro2Identity/Services/UserNotificationService.php)
exposes `SendEmailToUser(User, BaseEmailView): bool`; it sends through the
`noreply` outbound profile and returns `false` if that provider is unavailable
or the send fails.

### Hydro2Email (`Pivel\Hydro2Email`)

[`IOutboundEmailProvider`](../app/Pivel/Hydro2Email/Services/Email/IOutboundEmailProvider.php)
is the provider contract. Implementations receive an
`OutboundEmailProfile` in their constructor and send an `EmailMessage`:

```php
public function __construct(OutboundEmailProfile $profile);
public function SendEmail(EmailMessage $message, bool $throwExceptions = false): bool;
```

By default, a provider reports an unsuccessful send with `false`. When
`$throwExceptions` is true, provider-specific failures may be thrown. The
built-in [SMTPProvider](../app/Pivel/Hydro2Email/Services/Email/SMTPProvider.php)
uses Core email exceptions for connection, TLS, and authentication failures.
The package requires `ext-openssl` when SMTP TLS is used.

The singleton [EmailService](../app/Pivel/Hydro2Email/Services/Email/EmailService.php)
provides:

- `GetOutboundEmailProviderInstance(string $key): ?IOutboundEmailProvider` to
  resolve and cache a provider from a stored profile.
- `GetOutboundEmailProvider(OutboundEmailProfile $profile): ?IOutboundEmailProvider`
  to create a provider from a profile.
- `GetAvailableProviders(): string[]` to list supported profile types. The
  current built-in type is `smtp`.

`EmailMessage` is constructed from a `BaseEmailView`, the `Hydro2` application,
and recipient arrays (`To`, optional `Cc`, `Bcc`, and `ReplyTo`). It exposes
HTML/plaintext body setters and getters, `GetSubject()`, and
`GetAllRecipients()`. Body getters accept an `Encoding` and line-ending
override. See [EmailMessage](../app/Pivel/Hydro2Email/Models/Email/EmailMessage.php),
[EmailAddress](../app/Pivel/Hydro2Email/Models/Email/EmailAddress.php),
[OutboundEmailProfile](../app/Pivel/Hydro2Email/Models/Email/OutboundEmailProfile.php),
and [Encoding](../app/Pivel/Hydro2Email/Models/Email/Encoding.php) for their
fields and constructors. `OutboundEmailProfile` JSON serialization omits its
password. `Encoding` provides `ENC_OTHER`, `ENC_BINARY`, `ENC_7BIT`, `ENC_8BIT`,
`ENC_QUOTEDPRINTABLE`, and `ENC_BASE64`. Email view templates and their PHP contract are described in the
[UI system guide](./ui-system.md#email-views).

### Hydro2Tidal (`Pivel\Hydro2Tidal`)

The package registers [ITidalService](../app/Pivel/Hydro2Tidal/Services/Tidal/ITidalService.php)
as a singleton implemented by
[TidalService](../app/Pivel/Hydro2Tidal/Services/Tidal/TidalService.php). It covers:

- Remote event publication with `PublishRemoteEvent(string $event, ?array $data = null): bool`.
- User- or reference-scoped token creation and lookup:
  `CreateToken(DateTime $expires, ?User $user, ?string $reference = null): TidalToken`,
  `GetTokenByValue(string): ?TidalToken`,
  `GetTokensByUserId(Uuid): TidalToken[]`,
  `GetTokensByReference(string): TidalToken[]`, and
  `DeleteTokensByReference(string): void`.
- `GetPublicUrl(string $httpBaseUrl): string`, health and restart queries
  (`GetStatus()`, `IsRestartRequired()`, `IsTidalRunning()`), and service
  lifecycle operations (`StartTidalWorker()`, `StartTidalService()`,
  `StopTidalService()`).

`PublishRemoteEvent()` returns `false` if Tidal is stopped or the internal
WebSocket publication fails. The token model has an expiration time and may be
associated with a user, a reference string, or both. Status is one of the
`starting`, `running`, `stopping`, or `stopped` cases in
[TidalStatus](../app/Pivel/Hydro2Tidal/Services/Tidal/TidalStatus.php).
The associated data types are
[TidalToken](../app/Pivel/Hydro2Tidal/Services/Tidal/TidalToken.php),
[TidalConnection](../app/Pivel/Hydro2Tidal/Services/Tidal/TidalConnection.php),
and [TidalConfiguration](../app/Pivel/Hydro2Tidal/Services/Tidal/TidalConfiguration.php).

`ITidalServer` is the lower-level server contract:
[interface](../app/Pivel/Hydro2Tidal/Services/Tidal/ITidalServer.php),
implemented by [TidalServer](../app/Pivel/Hydro2Tidal/Services/Tidal/TidalServer.php).
It defines server start/stop/status operations, event subscription and
publication, and delivery to all clients, users with a permission, token
reference, user ID, or individual client token. `TidalConnection` represents a
connected WebSocket client; application code should normally use
`ITidalService` rather than manipulate connections directly.

`TidalConfiguration` is an immutable, validated snapshot of listener address/port, internal host,
WebSocket path, optional public URL, and worker state directory. If no public
URL is configured, `GetPublicUrl()` derives `ws://` or `wss://` from the HTTP
base URL. Tidal also implements Core's optional
[`IRealtimeTokenService`](../app/Pivel/Hydro2/Services/IRealtimeTokenService.php)
through [TidalSessionTokenService](../app/Pivel/Hydro2Tidal/Services/Tidal/TidalSessionTokenService.php);
Identity consumes that Core interface without depending on Tidal.

### Hydro2Admin (`Pivel\Hydro2Admin`)

Hydro2Admin currently defines no package-specific PHP interface or service
contract. It supplies the Admin host, built-in administration pages, and the
HTTP controllers listed in the
[endpoint reference](./api-endpoints.md#hydro2admin). Application and feature
packages contribute their own Admin pages through Core's
[`BaseAdminPanelViewPage`](../app/Pivel/Hydro2/Views/BaseAdminPanelViewPage.php)
and manifest `admin_panel_nodes`; they should not extend or depend on the Admin
host implementation.

### Hydro2UI (`Pivel\Hydro2UI`)

Hydro2UI defines concrete view components rather than PHP interfaces. Its
components extend Core's `BaseView` and follow the sibling Twig template and
`GetTemplateData()` contract:

- General components: [MultiPageCard](../app/Pivel/Hydro2UI/Views/Components/MultiPageCard.php),
  [SortableTable](../app/Pivel/Hydro2UI/Views/Components/SortableTable.php),
  and [Spinner](../app/Pivel/Hydro2UI/Views/Components/Spinner.php).
- Forms: [Form](../app/Pivel/Hydro2UI/Views/Components/Form/Form.php),
  [FormField](../app/Pivel/Hydro2UI/Views/Components/Form/FormField.php),
  [FormInputGroup](../app/Pivel/Hydro2UI/Views/Components/Form/FormInputGroup.php),
  [FormSubmitField](../app/Pivel/Hydro2UI/Views/Components/Form/FormSubmitField.php),
  [LabelledFormField](../app/Pivel/Hydro2UI/Views/Components/Form/LabelledFormField.php),
  [LabelledFormPasswordField](../app/Pivel/Hydro2UI/Views/Components/Form/LabelledFormPasswordField.php),
  and [RichSelect](../app/Pivel/Hydro2UI/Views/Components/Form/RichSelect.php).
- Data and navigation views: [RichTable](../app/Pivel/Hydro2UI/Views/Components/RichTable/RichTable.php)
  and the [MasterDetail components](../app/Pivel/Hydro2UI/Views/Components/MasterDetail/).

Composition, template requirements, asset declarations, and client-side
conventions are covered in the [UI system guide](./ui-system.md).

### Hydro2MySql (`Pivel\Hydro2MySql`)

Hydro2MySql defines no package-specific interface. Its
[MySqlPersistenceProvider](../app/Pivel/Hydro2MySql/Services/Entity/MySqlPersistenceProvider.php)
implements Core's
[`IEntityPersistenceProvider`](../app/Pivel/Hydro2/Services/Entity/IEntityPersistenceProvider.php)
and is registered as an optional persistence provider by its package
manifest. Configure it through an `EntityPersistenceProfile` and select it
through Core's `IEntityService`; applications do not need to instantiate the
provider directly. The package requires `ext-pdo_mysql`.
