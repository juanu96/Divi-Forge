<?php
if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit;
}

$wp_load = dirname(__DIR__, 4) . '/wp-load.php';
if (!is_file($wp_load)) {
  fwrite(STDERR, "Unable to locate wp-load.php.\n");
  exit(2);
}

require $wp_load;

if (!class_exists('DF_Plugin')) {
  fwrite(STDERR, "Divi Forge is not active.\n");
  exit(2);
}

$registry = DF_Plugin::instance()->registry;
$result = $registry->validate();

$recursive_probe = new DF_Registry();
$recursive_probe->register_definition([
  'name' => 'Probe Root',
  'slug' => 'df_probe_root',
  'children' => [[
    'name' => 'Probe Group',
    'slug' => 'df_probe_group',
    'children' => [[
      'name' => 'Probe Item',
      'slug' => 'df_probe_item',
    ]],
  ]],
]);
$probe_defs = $recursive_probe->flattened();
if (
  count($probe_defs) !== 3
  || ($probe_defs['df_probe_group']['parent_name'] ?? '') !== 'divi-forge/df-probe-root'
  || ($probe_defs['df_probe_item']['parent_name'] ?? '') !== 'divi-forge/df-probe-group'
  || ($probe_defs['df_probe_item']['depth'] ?? 0) !== 2
) {
  $result['errors'][] = 'Recursive custom definition indexing failed.';
}

$metadata_probe = DF_Registry::metadata_for_definition([
  'name' => 'Probe Container',
  'slug' => 'df_probe_container',
  'nested_elements' => true,
  'allow_all_elements' => true,
  'allowed_children' => ['divi/text'],
], ['customKey' => 'preserved']);
if (
  ($metadata_probe['name'] ?? '') !== 'divi-forge/df-probe-container'
  || ($metadata_probe['childrenName'] ?? []) !== ['divi/text']
  || empty($metadata_probe['nestable'])
  || empty($metadata_probe['allowAllElements'])
  || ($metadata_probe['customKey'] ?? '') !== 'preserved'
  || !is_object($metadata_probe['attributes'] ?? null)
) {
  $result['errors'][] = 'Generated module metadata contract failed.';
}

$migration_method = new ReflectionMethod(DF_D5_Bridge::class, 'migrate_attributes');
$migration_method->setAccessible(true);
$migrated = $migration_method->invoke(null, [
  'schema_version' => 2,
  'migrations' => [[
    'from' => 1,
    'to' => 2,
    'rename' => ['old_title' => 'title'],
    'defaults' => ['enabled' => 'on'],
    'responsive_merge' => [
      'gap' => [
        'desktop' => 'gap_desktop',
        'tablet' => 'gap_tablet',
        'phone' => 'gap_phone',
      ],
    ],
    'remove' => ['obsolete'],
  ]],
], [
  'old_title' => ['innerContent' => ['desktop' => ['value' => 'Legacy']]],
  'obsolete' => 'remove me',
  'gap_desktop' => '30px',
  'gap_tablet' => '20px',
  'gap_phone' => '12px',
]);
if (
  !isset($migrated['title'])
  || isset($migrated['old_title'])
  || isset($migrated['obsolete'])
  || ($migrated['enabled'] ?? '') !== 'on'
  || ($migrated['gap']['innerContent']['desktop']['value'] ?? '') !== '30px'
  || ($migrated['gap']['innerContent']['tablet']['value'] ?? '') !== '20px'
  || ($migrated['gap']['innerContent']['phone']['value'] ?? '') !== '12px'
  || isset($migrated['gap_desktop'])
  || isset($migrated['gap_tablet'])
  || isset($migrated['gap_phone'])
  || ($migrated['dfSchemaVersion'] ?? 0) !== 2
) {
  $result['errors'][] = 'Declarative attribute migration contract failed.';
}

$payload_method = new ReflectionMethod(DF_D5_Bridge::class, 'format_module_payload');
$payload_method->setAccessible(true);
$menu_definition = $registry->get('df_badia_menu');
$menu_payload = is_array($menu_definition) ? $payload_method->invoke(null, $menu_definition) : [];
if (($menu_payload['responsive_fields'] ?? null) !== true) {
  $result['errors'][] = 'Responsive fields must be enabled by default for Divi Forge modules.';
}

$font_fallback_method = new ReflectionMethod(DF_D5_Bridge::class, 'font_fallback_styles');
$font_fallback_method->setAccessible(true);
$default_font_css = $font_fallback_method->invoke(
  null,
  'df_probe',
  [
    'advanced' => [
      'fonts' => [
        'title' => [
          'css' => ['main' => '%%order_class%% .df-probe__title'],
        ],
      ],
    ],
  ],
  [],
  0,
  [
    'title' => [
      'decoration' => [
        'font' => [
          'font' => [
            'desktop' => [
              'value' => [
                'family' => 'Oswald',
                'size' => '17px',
              ],
            ],
          ],
        ],
      ],
    ],
  ]
);
if (
  strpos($default_font_css, '.et_pb_df_probe_0 .df-probe__title') === false
  || !preg_match('/font-family:\s*[\'\"]?Oswald/i', $default_font_css)
  || !preg_match('/font-size:\s*17px/i', $default_font_css)
) {
  $result['errors'][] = 'Divi default printed font styles were not preserved by the frontend fallback.';
}

$font_selector_method = new ReflectionMethod(DF_D5_Bridge::class, 'font_selector_for_definition');
$font_selector_method->setAccessible(true);
$theme_builder_selector = $font_selector_method->invoke(
  null,
  'df_probe',
  ['css' => ['main' => '%%order_class%% .df-probe__title']],
  0,
  '.et_pb_df_probe_0_tb_header'
);
if ($theme_builder_selector !== '.et_pb_df_probe_0_tb_header .df-probe__title') {
  $result['errors'][] = 'Theme Builder order-class suffixes are not preserved by frontend style fallbacks.';
}

$nested_fixture = <<<'BLOCKS'
<!-- wp:divi-forge/df-badia-menu -->
<!-- wp:divi/social-media-follow -->
<!-- wp:divi/social-media-follow-network /-->
<!-- /wp:divi/social-media-follow -->
<!-- /wp:divi-forge/df-badia-menu -->
BLOCKS;
$parsed_fixture = parse_blocks($nested_fixture);
$serialized_fixture = serialize_blocks($parsed_fixture);
$parsed_fixture = parse_blocks($serialized_fixture);
$level_one = $parsed_fixture[0]['innerBlocks'][0] ?? [];
$level_two = $level_one['innerBlocks'][0] ?? [];

if (
  ($parsed_fixture[0]['blockName'] ?? '') !== 'divi-forge/df-badia-menu'
  || ($level_one['blockName'] ?? '') !== 'divi/social-media-follow'
  || ($level_two['blockName'] ?? '') !== 'divi/social-media-follow-network'
) {
  $result['errors'][] = 'WordPress failed to preserve the three-level nested block fixture.';
} else {
  $rendered_fixture = render_block($parsed_fixture[0]);
  if (
    strpos($rendered_fixture, 'data-df-nested-slot') === false
    || strpos($rendered_fixture, 'et_pb_social_media_follow') === false
  ) {
    $result['errors'][] = 'The three-level Badia Menu fixture did not render its native child tree.';
  }
}

foreach ($result['warnings'] as $warning) {
  fwrite(STDOUT, 'WARNING: ' . $warning . PHP_EOL);
}

foreach ($result['errors'] as $error) {
  fwrite(STDERR, 'ERROR: ' . $error . PHP_EOL);
}

$count = count($registry->flattened());
if ($result['errors']) {
  fwrite(STDERR, sprintf("Validation failed for %d definitions.\n", $count));
  exit(1);
}

fwrite(STDOUT, sprintf(
  "Validated %d module definitions with %d warning(s).\n",
  $count,
  count($result['warnings'])
));
