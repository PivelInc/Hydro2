# Hydro2 UI and templating system

This document defines the authoring contract for Hydro2 views and the migration
path for package UIs. TaxiSite and Zapatch are not migrated by this change.

## Current migration status

- `ITemplateRenderer` is the renderer boundary. `TwigTemplateRenderer` provides
  Twig 3 with HTML autoescaping and strict variable checks.
- All Hydro2 core views and the minimal reference app use Twig; the custom
  template parser has been removed. Every `BaseView` must have a sibling
  `.html.twig` file and provide the data it needs through
  `GetTemplateData()`.
- Twig is a runtime dependency because Hydro2's fallback and Admin views use
  Twig. `CreateHydro2App()` loads the Composer autoloader at `../vendor/autoload.php`
  relative to the app directory when present; applications must run Composer
  installation so `twig/twig` is available. The Hydro2 package manifest registers
  `TwigTemplateRenderer`.
- `render_view()` composes only `BaseView` instances or view classes resolved
  through Hydro2 dependency injection. Rendered child views are trusted
  framework markup; ordinary data remains escaped.
- Email HTML and plaintext are separate templates, and each email view declares
  its subject.
- Browser behavior uses native ES modules and Custom Elements. `RequireScript`
  and `RequireStyle` attributes emit external module and stylesheet URLs.

## PHP view contract

- Shared form, table, and master-detail components are owned by the optional
  Hydro2UI package. Identity, Tidal, Email, and Admin own their feature views
  and contribute Admin pages through Core's `BaseAdminPanelViewPage` contract
  rather than depending on the Admin host.
View classes provide only the data a template needs:

```php
protected function GetTemplateData(): array
{
    return [
        'DisplayName' => $this->DisplayName,
    ];
}
```

Place the Twig template beside its view class and name it by replacing `.php`
with `.html.twig`. Twig uses HTML autoescaping by default; undefined
variables are errors. Do not expose service objects or query data from Twig.
Load data in PHP and pass it explicitly.

Use `|raw` only for trusted markup created by the framework. In particular,
`BaseWebView` treats its `Head` and `Body` slots as trusted HTML; user-provided
values must remain ordinary escaped data.

Twig inheritance is supported. Web views can extend
`BaseWebView.html.twig` and override its `title` and `body` blocks.
`RequireScript` and `RequireStyle` collect assets from rendered child views,
deduplicate each URL, and inject them into the base web template. Scripts are
emitted as `type="module"`.

## Email views

Each `BaseEmailView` requires both:

- `<ViewName>.html.twig`
- `<ViewName>.txt.twig`

HTML templates use normal Twig HTML escaping. Plaintext templates disable HTML
escaping and must not contain HTML markup. Set `Subject` in the view class and
include only the values needed by each template in `GetTemplateData()`.

## Client-side target

New client behavior should use native ES modules and browser Custom Elements:

- Import dependencies explicitly; do not add new globals to `window`.
- Define reusable elements with `customElements.define()` and give each element
  a stable, package-owned tag name.
- Keep behavior in external `.js` modules and styling in external `.css`
  files. Avoid inline scripts, inline stylesheets, and script attributes that
  contain source code.
- Declare every browser-delivered file, including transitive module imports, in
  the owning package's `web_files` manifest list. URLs emitted by the view
  attributes are rooted at the web server; corresponding manifest paths omit
  the leading slash and `web/` prefix.
- The Tidal browser client should be imported only by applications that use
  Tidal; it should not be coupled to general DOM helpers.

Do not introduce a second component convention such as `div.h2-view`,
`data-view`, or dynamic class loading from an element's `is` attribute.

The shared Hydro2 DOM helper is imported as a module:

```js
import H from "/h2_modules/Pivel/Hydro2/dom.js";
```

Applications using Tidal import it separately:

```js
import { Tidal } from "/h2_modules/Pivel/Hydro2Tidal/Tidal.js";

const tidal = Tidal.Connect(token, publicUrl);
```

`publicUrl` may be omitted to use the current host's `/ws` endpoint. The Tidal
client module has no dependency on the DOM helper and is not loaded by core
views.

## TaxiSite and Zapatch migration checklist

For a future package migration:

1. Inventory the package's PHP view classes, template files, inline scripts,
   styles, global helpers, and current asset URLs.
2. Move each server template to Twig with an explicit `GetTemplateData()`
   implementation. Keep controller and service logic in PHP.
3. Split HTML email and plaintext email templates and declare subjects in PHP.
4. Convert client behavior to external ES modules and Custom Elements. Remove
   both `h2-view` loading and the `.h2-view`/`data-view` convention.
5. Add all delivered CSS, JavaScript, and other static files to the package
   manifest and verify the installed URLs.
6. Add focused rendering and asset tests. Verify escaping, missing-template
   failures, and both email formats.
7. Exercise each migrated page in a browser. Resolve console errors and
   uncaught exceptions, including errors that predate the template migration.
