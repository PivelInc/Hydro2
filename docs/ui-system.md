# Hydro2 UI and templating system

This document defines the authoring contract for Hydro2 views and the migration
path for package UIs. TaxiSite and Zapatch are not migrated by this change.

## Current migration status

- `ITemplateRenderer` is the renderer boundary. `TwigTemplateRenderer` provides
  Twig 3 with HTML autoescaping and strict variable checks.
- Twig is optional for applications that do not render Twig views. Add
  `twig/twig` to the application dependencies to use the Twig renderer.
- A `BaseView` with a sibling `.template.twig` file uses that template and the
  explicit array returned by `GetTemplateData()`.
- The fallback web page and Hydro2 email views use Twig. Email HTML and
  plaintext are separate templates, and each email view declares its subject.
- Other Hydro2 views still use the old parser. Do not add new templates in that
  format; migration of the Admin, identity, and component views remains
  outstanding.
- Client-side assets and component loading are not yet unified. The conventions
  below describe the target for new and migrated package UIs.

## PHP view contract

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
with `.template.twig`. Twig uses HTML autoescaping by default; undefined
variables are errors. Do not expose service objects or query data from Twig.
Load data in PHP and pass it explicitly.

Use `|raw` only for trusted markup created by the framework. In particular,
`BaseWebView` treats its `Head` and `Body` slots as trusted HTML; user-provided
values must remain ordinary escaped data.

Twig inheritance is supported. Web views can extend
`BaseWebView.template.twig` and override its `title` and `body` blocks.
`RequireScript` and `RequireStyle` remain the current asset-registration
mechanism for the migrated fallback page; a package-wide asset publication
contract is still to be completed.

## Email views

Each `BaseEmailView` requires both:

- `<ViewName>.emailtemplate.html.twig`
- `<ViewName>.emailtemplate.txt.twig`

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
- Declare every browser-delivered file in the owning package's `web_files`
  manifest list. Do not rely on files being available merely because they are
  next to PHP source files.
- The Tidal browser client should be imported only by applications that use
  Tidal; it should not be coupled to general DOM helpers.

Do not introduce a second component convention such as `div.h2-view`,
`data-view`, or dynamic class loading from an element's `is` attribute.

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
