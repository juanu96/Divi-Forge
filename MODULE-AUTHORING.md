# Divi Forge Module Authoring

This document is the compatibility contract for Divi Forge modules. Read it together with `NESTED-MODULES.md` before changing the framework or adding a module.

## Definition

Each top-level module lives in `modules/<folder>/` and returns an array from `module.php`. The minimum keys are `name`, `slug`, `fields`, and `view`.

Field definitions support the usual `label`, `type`, `default`, `tab_slug`, and `toggle_slug` keys plus:

```php
'headline' => [
  'label' => 'Headline',
  'type' => 'text',
  'default' => '',
  'dynamic_content' => ['type' => 'text'],
  'responsive' => true,
  'hover' => true,
  'sticky' => true,
],
```

`dynamic_content` may be `false`, a Divi content type string, or a feature configuration array. Text and image-compatible fields enable the matching dynamic content type by default.

Responsive editing is enabled for every custom field by default. Set `'responsive' => false` on a field only when different device values would be invalid, or set `'responsive_fields' => false` on the module to opt the whole definition out. Views that use responsive values directly should use `df_prop_responsive()` and emit the necessary breakpoint-specific markup or CSS.

For CSS custom properties, use `DF_Helpers::responsive_style_data()` so the
Visual Builder preview and public frontend consume the same desktop, tablet,
and phone values. Add its returned `id` and `style` to the module root and
print the returned `css` once inside that root. Do not create separate
Desktop, Tablet, or Mobile fields for one visual property.

Inside a view, `$module->df_prop('headline')` returns the normalized desktop value. Responsive and state-aware values are available through:

```php
$values = $module->df_prop_responsive('headline', 'Fallback');
$tablet_hover = $module->df_prop_state('headline', 'tablet', 'hover', 'Fallback');
```

## Native Design Groups

Native Divi font and button groups are declared under `advanced`. Always give each group a concrete selector rooted at `%%order_class%%`:

```php
'advanced' => [
  'fonts' => [
    'title' => [
      'label' => 'Title',
      'css' => ['main' => '%%order_class%% .df-example__title'],
    ],
  ],
  'button' => [
    'cta' => [
      'label' => 'CTA Button',
      'css' => ['main' => '%%order_class%% .df-example__button'],
    ],
  ],
],
```

Divi Forge forwards Divi 5's `defaultPrintedStyleAttrs` to the PHP renderer and Visual Builder style components. Consequently, values shown by the active Divi preset are applied even before the user changes a control. Do not duplicate those preset values in module CSS; module CSS should provide only a resilient visual fallback and structural styles.

## Assets

The shorthand remains supported:

```php
'assets' => ['css' => 'style.css', 'js' => 'script.js'],
```

Use declarative entries when dependencies or loading behavior matter:

```php
'assets' => [
  'css' => [
    ['file' => 'base.css'],
    ['file' => 'print.css', 'media' => 'print'],
  ],
  'js' => [
    ['file' => 'script.js', 'deps' => [], 'strategy' => 'defer', 'in_footer' => true],
    ['file' => 'enhancement.js', 'type' => 'module'],
  ],
],
```

Supported asset keys are `file`, `handle`, `deps`, `version`, `media`, `in_footer`, `strategy`, and `type`. Scripts do not depend on jQuery unless it is explicitly listed. In `WP_DEBUG`, local file modification times are used as versions unless an explicit version is supplied.

External module directories should set `__url` in their filtered definition or resolve it with `divi_forge_module_asset_url`.

## Schema Migrations

Never silently rename or remove a saved field. Increment `schema_version` and describe each upgrade:

```php
'schema_version' => 2,
'migrations' => [
  [
    'from' => 1,
    'to' => 2,
    'rename' => ['old_title' => 'title'],
    'defaults' => ['show_title' => 'on'],
    'remove' => ['obsolete_option'],
  ],
],
'aliases' => ['df_old_module_slug'],
```

Use `responsive_merge` when legacy device-specific fields must become one
responsive Divi field:

```php
'responsive_merge' => [
  'visible_slides' => [
    'desktop' => 'visible_desktop',
    'tablet' => 'visible_tablet',
    'phone' => 'visible_phone',
  ],
],
```

Migrations run in the Visual Builder preview, AJAX renderer, and frontend renderer. Aliases register hidden legacy block names so old page content continues to render while only the canonical module appears in the library. Keep migrations sequential and never reuse an old schema version.

## Metadata

`module.php` is the source of truth for names and child relationships. Synchronize top-level `module.json` files after definition changes:

```bash
wp dforge sync-metadata --dry-run
wp dforge sync-metadata
wp dforge validate
```

Unknown metadata keys are preserved. Divi Forge owns the identity, title, category, children, nesting, attributes, and version keys.

## Extension Hooks

- `divi_forge_module_directories`: add directories containing module folders.
- `divi_forge_module_definition`: alter a loaded definition before registration.
- `divi_forge_register_modules`: register definitions directly with the registry.
- `divi_forge_module_asset_url`: resolve an asset URL for definitions outside this plugin.

Every slug must be globally unique. If another plugin already registered the canonical WordPress block name, Divi Forge leaves that block untouched and reports the conflict during development instead of replacing it.

## Release Checklist

1. Synchronize metadata.
2. Run `wp dforge validate` or `php scripts/validate.php`.
3. Run PHP and JavaScript syntax checks.
4. Test frontend rendering at desktop, tablet, and phone sizes.
5. In an authenticated Visual Builder session, insert, edit, save, reload, duplicate, copy/paste, and delete the module. For nested modules, repeat those actions on every supported child depth.
