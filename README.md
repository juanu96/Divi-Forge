# Divi Forge

Divi Forge is a Divi 5-only WordPress plugin for building declarative custom modules with shared PHP templates and per-module assets.

## Requirements

- WordPress 6.x+
- Divi 5
- PHP 7.4+

This plugin requires Divi 5.

## Structure

```text
divi-forge/
  divi-forge.php
  includes/
    class-df-plugin.php
    class-df-divi.php
    class-df-registry.php
    class-df-render.php
    class-df-assets.php
    class-df-d5-bridge.php
    helpers.php
  assets/
    d5/
      divi-forge-d5.js
  modules/
    product-hero-slider/
      module.php
      view.php
      item.php
      style.css
      script.js
```

## Creating Modules

Each module lives in `modules/<module-folder>/` and returns a declarative array from `module.php`.

```php
<?php
if (!defined('ABSPATH')) exit;

return [
  'name' => 'My Module',
  'slug' => 'df_my_module',
  'category' => 'Divi Forge',
  'fields' => [
    'title' => [
      'label' => 'Title',
      'type' => 'text',
      'default' => 'Hello',
    ],
  ],
  'assets' => [
    'css' => 'style.css',
    'js' => 'script.js',
  ],
  'view' => 'view.php',
];
```

Child/repeater modules are declared with `children`, as used by `Product Hero Slider`.

Nested Divi 5 element trees, including native Divi children and arbitrary custom depth, are documented in [NESTED-MODULES.md](NESTED-MODULES.md).

The complete field, asset, migration, extension, and release contract is documented in [MODULE-AUTHORING.md](MODULE-AUTHORING.md).

## Divi 5 Bridge

`includes/class-df-d5-bridge.php` exposes module definitions to `assets/d5/divi-forge-d5.js`, registers Divi 5 modules through the builder API, and renders previews through the shared PHP renderer.

Module assets are enqueued only when a module renders or while the Divi 5 Visual Builder is active.

## Validation

Run this after changing module relationships or metadata:

```bash
wp dforge validate
wp dforge sync-metadata --dry-run
wp dforge sync-metadata
# Or without WP-CLI:
php scripts/sync-metadata.php --dry-run
php scripts/sync-metadata.php
php scripts/validate.php
```

The validator checks the complete recursive definition graph, duplicate or missing custom children, cycles, nested slots, WordPress block registration, and synchronized top-level metadata.
