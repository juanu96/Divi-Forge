# Nested Divi 5 Modules

Divi Forge supports recursive Divi 5 element trees. A custom module can contain:

- Inline Divi Forge child definitions.
- Other independently registered Divi Forge modules.
- Native Divi modules such as `divi/social-media-follow`.
- Native parent modules whose own children create a third level or deeper.

The registry recursively indexes every inline `children` definition. The PHP bridge and Visual Builder receive the same canonical `parentName`, `childrenName`, WordPress `parent`, and `allowedBlocks` relationships.

## Required Parent Contract

A module that visually contains Divi elements must declare `nested_elements` and render exactly one nested slot:

```php
return [
  'name' => 'Example Container',
  'slug' => 'df_example_container',
  'nested_elements' => true,
  'allow_all_elements' => true,
  'nestable' => true,
  'allowed_children' => [
    'divi/social-media-follow',
  ],
  'child_item_text' => 'Social Media Follow',
  'view' => 'view.php',
];
```

The corresponding view must place `$content` in the slot:

```php
<div class="example-container__elements" data-df-nested-slot>
  <?php echo is_string($content) ? $content : ''; ?>
</div>
```

`$content` is rendered child-module HTML on the frontend. In the Visual Builder, `ChildModulesContainer` is portaled into the same slot, so native children retain their own editor and descendants.

## Child Names

Use canonical Divi block names for native or external children:

```php
'allowed_children' => [
  'divi/social-media-follow',
  'divi/text',
  'divi-forge/df-badia-animated-text',
],
```

For backward compatibility, local slugs and `allowed_child_types` are accepted. Local names such as `df_card_item` are normalized to `divi-forge/df-card-item`. New code should use `allowed_children`.

## Recursive Custom Children

Inline custom definitions may contain their own children. The registry inherits the module path, category, parent name, and depth automatically.

```php
'nested_elements' => true,
'allowed_children' => ['df_group'],
'children' => [
  [
    'name' => 'Group',
    'slug' => 'df_group',
    'nested_elements' => true,
    'allow_all_elements' => true,
    'allowed_children' => ['df_group_item', 'divi/image'],
    'children' => [
      [
        'name' => 'Group Item',
        'slug' => 'df_group_item',
        'fields' => [],
        'view' => 'group-item.php',
      ],
    ],
    'view' => 'group.php',
  ],
],
```

Both `view.php` and `group.php` need a `data-df-nested-slot` element because both definitions set `nested_elements`.

## module.json

The top-level `module.json` must keep the same public relationship metadata used by `module.php`. Generate it with `wp dforge sync-metadata` instead of editing relationship keys by hand:

```json
{
  "name": "divi-forge/df-example-container",
  "childrenName": ["divi/social-media-follow"],
  "childModuleName": "divi/social-media-follow",
  "childModuleTitle": "Social Media Follow",
  "allowAllElements": true,
  "nestable": true,
  "attributes": {}
}
```

The bridge also derives and supplies these relationships at runtime. Keeping the JSON synchronized is still required because Divi reads it during server-side module registration and migration.

## Custom Slot Selector

The standard slot is strongly preferred. A module may override it when necessary:

```php
'nested_selector' => '.my-special-slot',
'nested_tag_name' => 'section',
```

The selector must identify one stable element in the rendered view. It must not change with state or responsive breakpoints.

## Rules And Limitations

- A definition slug must be unique across the plugin.
- Do not manually assign `parent_slug`, `parent_name`, or `depth` to inline children; the registry derives them.
- A native child keeps ownership of its own descendants. Do not redeclare native grandchildren in the custom parent.
- Do not move nested modules to another DOM parent with frontend JavaScript. Render them in the slot so Divi's block tree and DOM tree agree.
- The bridge currently supports one element slot per custom module instance.
- Use `children` for inline custom definitions and `allowed_children` for every child type accepted by the parent.
- After changing relationships, run `wp dforge sync-metadata`, increment `DF_VER`, reload the Visual Builder, and run `wp dforge validate`.

## Three-Level Native Example

`Badia Menu` is the reference implementation:

```text
divi-forge/df-badia-menu
  divi/social-media-follow
    divi/social-media-follow-network
```

Only the first relationship is declared by Badia Menu. Divi owns and serializes the second relationship.
