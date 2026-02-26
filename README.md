# Divi Forge — Full Documentation

Divi Forge is a developer-first WordPress plugin that helps you build **custom Divi modules** faster using a **declarative module definition** (`module.php`) + **PHP templates** (`view.php`).

This documentation reflects the current Divi Forge approach we built in this chat:
- **Divi 4 (Legacy):** stable Visual Builder preview using **server-side rendering** (recommended: `vb_support = partial`).
- **Divi 5 (Future/Bridge-ready):** keep a clean separation so you can later add a native Divi 5 build pipeline without breaking Divi 4.

---

## Table of Contents

1. [Requirements](#requirements)  
2. [Install & Setup](#install--setup)  
3. [Project Structure](#project-structure)  
4. [Core Concepts](#core-concepts)  
5. [Creating a Module](#creating-a-module)  
6. [Fields (Content Tab)](#fields-content-tab)  
7. [Design Tab Styling (Advanced Fields)](#design-tab-styling-advanced-fields)  
8. [Custom “Design” Controls (Range, etc.)](#custom-design-controls-range-etc)  
9. [Applying CSS from Custom Fields](#applying-css-from-custom-fields)  
10. [Per-module Assets (CSS/JS)](#per-module-assets-cssjs)  
11. [Divi 4 Visual Builder Notes](#divi-4-visual-builder-notes)  
12. [Troubleshooting](#troubleshooting)  
13. [Best Practices](#best-practices)  
14. [Roadmap Ideas](#roadmap-ideas)  

---

## Requirements

- WordPress 6.x+
- Divi Theme or Divi Builder plugin
- PHP 7.4+ (recommended 8.x)
- (Optional) WP-CLI if you later add/grow the generator commands

---

## Install & Setup

1. Copy the plugin folder into:
   - `wp-content/plugins/divi-forge/`
2. Activate **Divi Forge** in WP Admin → Plugins
3. Clear Divi cache (recommended, especially while developing):
   - Divi → Theme Options → Builder → Advanced → **Clear Static CSS**
4. Open Divi Builder and look for the **Divi Forge** category.

---

## Project Structure

A typical Divi Forge plugin structure looks like:

```
divi-forge/
  divi-forge.php
  includes/
    class-df-plugin.php
    class-df-divi.php
    class-df-base-module.php
    class-df-registry.php
    class-df-module-factory.php
    class-df-renderer.php
    class-df-assets.php
    helpers.php
    (optional) class-df-cli.php
    (optional) class-df-d5-bridge.php
  modules/
    feature-card/
      module.php
      view.php
      style.css
      script.js
```

> Your exact filenames may differ slightly, but the ideas are the same:
> **modules are folders**, each folder contains a **definition** and a **template** (and optional assets).

---

## Core Concepts

### 1) Declarative modules
Each module is defined by returning an array from `module.php`, e.g.

- `name`, `slug`, `category`
- `fields` → controls in **Content** tab
- `advanced` → controls in **Design** tab (Divi `advanced_fields`)
- `assets` → module CSS/JS
- `view` → PHP file that outputs HTML

### 2) Stable selectors + %%order_class%%
Divi generates a unique class per module instance. We use:

- `%%order_class%%` in selectors so styles apply only to the specific module instance

Example selector in `advanced`:
- `%%order_class%% .df-feature-card__title`

### 3) Divi 4 Visual Builder render strategy
Divi 4 Visual Builder can show raw internal strings if a module is treated as full React VB without a compiled component.  
For stable preview **without** shipping React bundles, use:

- `vb_support = partial` (Divi 4)

---

## Creating a Module

Create a folder:

```
modules/my-module/
  module.php
  view.php
  style.css        (optional)
  script.js        (optional)
```

### module.php — minimum example

```php
<?php
if (!defined('ABSPATH')) exit;

return [
  'name'     => 'My Module',
  'slug'     => 'df_my_module',
  'category' => 'Divi Forge',

  'fields' => [
    'title' => [
      'label'   => 'Title',
      'type'    => 'text',
      'default' => 'Hello',
    ],
  ],

  'view' => 'view.php',
];
```

### view.php — minimum example

```php
<?php
if (!defined('ABSPATH')) exit;

$title = $module->df_prop('title', '');
?>
<div class="df-my-module">
  <h3 class="df-my-module__title"><?php echo esc_html($title); ?></h3>
</div>
```

> The `$module->df_prop()` helper is what keeps your template clean and consistent.

---

## Fields (Content Tab)

Anything inside `fields` becomes a control (usually under **Content**).

Common types used in Divi Forge:
- `text`
- `textarea`
- `upload`
- `yes_no_button`
- `select`
- `range` (custom sizing controls)

Example:

```php
'fields' => [
  'title' => [
    'label'   => 'Title',
    'type'    => 'text',
    'default' => 'Feature title',
  ],
  'description' => [
    'label'   => 'Description',
    'type'    => 'textarea',
    'default' => 'Short description here',
  ],
  'image' => [
    'label'   => 'Image',
    'type'    => 'upload',
    'default' => '',
  ],
]
```

### Moving a field to Design tab
Divi decides tab placement using `tab_slug`.

- Content tab is usually: `tab_slug = general`
- Design tab is: `tab_slug = advanced`

Example field shown in **Design → Sizing**:

```php
'image_max_width' => [
  'label'       => 'Image Max Width',
  'type'        => 'range',
  'default'     => '180px',
  'tab_slug'    => 'advanced',
  'toggle_slug' => 'sizing',
]
```

---

## Design Tab Styling (Advanced Fields)

Divi’s Design tab is powered by **advanced_fields** configuration (mapped by selector).

In Divi Forge we add an `advanced` key in `module.php` and then merge it into `$this->advanced_fields` inside the module base class.

### Example: map Design controls to internal markup

If your `view.php` has:

```html
<h3 class="df-feature-card__title">...</h3>
<p class="df-feature-card__desc">...</p>
<a class="df-button">...</a>
<div class="df-feature-card__media"><img ... /></div>
```

You can map:
- Title typography → `%%order_class%% .df-feature-card__title`
- Body typography → `%%order_class%% .df-feature-card__desc`
- Button styles → `%%order_class%% .df-button`
- Image shadow/border → `%%order_class%% .df-feature-card__media img`

### Example: `advanced` block

```php
'advanced' => [
  'fonts' => [
    'title' => [
      'label' => 'Title',
      'css'   => [
        'main' => '%%order_class%% .df-feature-card__title',
      ],
    ],
    'body' => [
      'label' => 'Description',
      'css'   => [
        'main' => '%%order_class%% .df-feature-card__desc',
      ],
    ],
    'button' => [
      'label' => 'Button Text',
      'css'   => [
        'main' => '%%order_class%% .df-button',
      ],
    ],
  ],

  'button' => [
    'button' => [
      'label' => 'Button',
      'css'   => [
        'main' => '%%order_class%% .df-button',
      ],
      'use_alignment' => true,
    ],
  ],

  'background' => [
    'css' => [
      'main' => '%%order_class%% .df-feature-card',
    ],
  ],

  'borders' => [
    'image' => [
      'label_prefix' => 'Image',
      'css' => [
        'main' => [
          'border_radii'  => '%%order_class%% .df-feature-card__media img',
          'border_styles' => '%%order_class%% .df-feature-card__media img',
        ],
      ],
    ],
  ],

  'box_shadow' => [
    'image' => [
      'label' => 'Image Shadow',
      'css'   => [
        'main' => '%%order_class%% .df-feature-card__media img',
      ],
    ],
  ],

  'filters' => [
    'child_filters_target' => [
      'tab_slug'    => 'advanced',
      'toggle_slug' => 'filters',
      'css' => [
        'main' => '%%order_class%% .df-feature-card__media img',
      ],
    ],
  ],
],
```

---

## Custom “Design” Controls (Range, etc.)

Some controls are not fully native “advanced_fields” (example: image max width).  
You can still create them as `fields` with:

- `tab_slug => 'advanced'`
- `toggle_slug => 'sizing'` (or `border`, `filters`, etc.)

Example:

```php
'image_max_width' => [
  'label'          => 'Image Max Width',
  'type'           => 'range',
  'default'        => '180px',
  'range_settings' => [
    'min'  => '50',
    'max'  => '800',
    'step' => '1',
  ],
  'allowed_units' => ['px', '%', 'vw'],
  'tab_slug'      => 'advanced',
  'toggle_slug'   => 'sizing',
],
```

---

## Applying CSS from Custom Fields

When a field is custom (not handled by Divi advanced_fields), you must apply the value yourself during render.

The most common approach in Divi 4 is:

- `ET_Builder_Element::set_style($render_slug, ...)`

Example: apply image max-width + border-radius to your internal `<img>`

```php
if (class_exists('ET_Builder_Element')) {
  $img_max_w = $this->df_prop('image_max_width', '');
  if ($img_max_w !== '') {
    ET_Builder_Element::set_style($render_slug, [
      'selector'    => '%%order_class%% .df-feature-card__media img',
      'declaration' => sprintf('max-width:%s;', esc_attr($img_max_w)),
    ]);
  }

  $img_radius = $this->df_prop('image_border_radius', '');
  if ($img_radius !== '') {
    ET_Builder_Element::set_style($render_slug, [
      'selector'    => '%%order_class%% .df-feature-card__media img',
      'declaration' => sprintf('border-radius:%s;', esc_attr($img_radius)),
    ]);
  }
}
```

---

## Per-module Assets (CSS/JS)

Divi Forge modules can ship local assets:

```
modules/feature-card/
  style.css
  script.js
```

And in `module.php`:

```php
'assets' => [
  'css' => 'style.css',
  'js'  => 'script.js',
],
```

Recommended behavior:
- Load module assets only when the module renders (frontend + VB as needed).
- Keep CSS scoped under internal selectors (and preferably `%%order_class%%` if you inject inline styles).

---

## Divi 4 Visual Builder Notes

### Why `vb_support = partial`?
Divi 4 Visual Builder can try to render “full VB” modules using React.  
If you don’t ship a compiled React component for the module slug, VB may show internal raw strings.

Best practice for a PHP-rendered module (Divi 4):
- `vb_support = partial`

### Wrapper output
Divi expects a predictable wrapper with module order class.  
Use the built-in wrapper methods when available (example `_render_module_wrapper`), or wrap with:

- `ET_Builder_Element::get_module_order_class($render_slug)`

---

## Troubleshooting

### 1) Module shows on frontend but not in Visual Builder
- Ensure Divi 4 uses: `vb_support = partial`
- Clear Divi cache:
  - Divi → Theme Options → Builder → Advanced → Clear Static CSS
- Hard refresh the builder (Ctrl+F5)

### 2) A control appears under Content but you want it in Design
- In the field definition, set:
  - `tab_slug => 'advanced'`
  - an appropriate `toggle_slug` like `sizing`, `border`, `filters`

### 3) Design tab styles don’t apply
- Verify your selectors in `advanced` match your `view.php` markup
- Prefix selectors with `%%order_class%%`

### 4) Custom sizing fields don’t affect HTML
- You must apply them manually via `ET_Builder_Element::set_style()` in render

---

## Best Practices

- Keep your module markup stable: use consistent internal BEM-like classes.
- Always map Design controls to internal selectors via `%%order_class%%`.
- Avoid heavy CSS rules that override Divi’s generated styles on the same elements (especially buttons).
- For buttons, keep a predictable class like `.df-button` and let Divi handle the design.
- Prefer “Design” controls for appearance and “Content” controls for data.

---

## Roadmap Ideas

- CLI generator: `wp divi-forge make:module my_module "My Module"`
- Remove `eval()` if you used it early; prefer concrete PHP classes or a stable runtime module class.
- Divi 5 native build: Vite/Webpack pipeline that outputs a React component per module
- Shared presets: “Title + Description + Button + Image” as reusable module scaffolds
- Better responsive fields (desktop/tablet/phone) for sizing controls

---

## License

GPL-2.0-or-later
