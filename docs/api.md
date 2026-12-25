# Hydro2 Core API

This reference describes the public PHP entry points and interfaces provided
by the `Pivel/Hydro2` core package, version 2.5.0. For HTTP endpoints grouped
by package, see the [package API endpoint reference](./api-endpoints.md).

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

## Interface source reference

Each interface declaration is also documented in PHPDoc for IDE consumers:

- [IConfigurationService](../app/Pivel/Hydro2/Services/IConfigurationService.php)
- [ILoggerService](../app/Pivel/Hydro2/Services/ILoggerService.php)
- [IEnvironmentService](../app/Pivel/Hydro2/Services/IEnvironmentService.php)
- [IRealtimeTokenService](../app/Pivel/Hydro2/Services/IRealtimeTokenService.php)
- [IEntityService](../app/Pivel/Hydro2/Services/Entity/IEntityService.php)
- [IEntityRepository](../app/Pivel/Hydro2/Services/Entity/IEntityRepository.php)
- [IEntityPersistenceProvider](../app/Pivel/Hydro2/Services/Entity/IEntityPersistenceProvider.php)
- [ITemplateRenderer](../app/Pivel/Hydro2/Views/Rendering/ITemplateRenderer.php)
- [JsonDeserializable](../app/Pivel/Hydro2/Extensions/JsonDeserializable/JsonDeserializable.php)
