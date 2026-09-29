<?php
if (!defined('ABSPATH')) exit;

final class DF_CLI {

  public static function register_commands(): void {
    \WP_CLI::add_command('divi-forge', [self::class, 'root']);
    \WP_CLI::add_command('divi-forge make:module', [self::class, 'make_module']);
    \WP_CLI::add_command('divi-forge validate', [self::class, 'validate']);
    \WP_CLI::add_command('divi-forge sync-metadata', [self::class, 'sync_metadata']);

    \WP_CLI::add_command('dforge', [self::class, 'root']);
    \WP_CLI::add_command('dforge make:module', [self::class, 'make_module']);
    \WP_CLI::add_command('dforge validate', [self::class, 'validate']);
    \WP_CLI::add_command('dforge sync-metadata', [self::class, 'sync_metadata']);
  }

  public static function root($args, $assoc_args) {
    \WP_CLI::log("Divi Forge CLI");
    \WP_CLI::log("  wp dforge make:module <slug> --name='My Module'");
    \WP_CLI::log("  wp dforge validate");
    \WP_CLI::log("  wp dforge sync-metadata [--dry-run]");
  }

  public static function validate($args, $assoc_args): void {
    $result = DF_Plugin::instance()->registry->validate();

    foreach ($result['warnings'] as $warning) {
      \WP_CLI::warning($warning);
    }
    foreach ($result['errors'] as $error) {
      \WP_CLI::log('ERROR: ' . $error);
    }

    if ($result['errors']) {
      \WP_CLI::error(sprintf('Validation failed with %d error(s).', count($result['errors'])));
      return;
    }

    \WP_CLI::success(sprintf(
      'Validated %d module definition(s) with %d warning(s).',
      count(DF_Plugin::instance()->registry->flattened()),
      count($result['warnings'])
    ));
  }

  public static function make_module($args, $assoc_args) {
    $slug = isset($args[0]) ? sanitize_title($args[0]) : '';
    if (!$slug) {
      \WP_CLI::error("Usage: wp dforge make:module <slug> --name='My Module'");
      return;
    }

    $name = $assoc_args['name'] ?? ucwords(str_replace('-', ' ', $slug));
    $dir  = trailingslashit(DF_PATH . 'modules') . $slug;
    $divi_slug = 'df_' . str_replace('-', '_', $slug);
    $block_name = 'divi-forge/' . str_replace('_', '-', $divi_slug);

    if (is_dir($dir)) {
      \WP_CLI::error("Module already exists: {$dir}");
      return;
    }

    wp_mkdir_p($dir);

    file_put_contents($dir . '/module.json', json_encode([
      'name' => $block_name,
      'd4Shortcode' => $divi_slug,
      'moduleClassName' => 'et_pb_' . $divi_slug,
      'moduleOrderClassName' => 'et_pb_' . $divi_slug,
      'title' => $name,
      'titles' => $name,
      'category' => 'Divi Forge',
      'childrenName' => [],
      'attributes' => new \stdClass(),
      'version' => DF_VER,
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    file_put_contents($dir . '/module.php', self::tpl_module_php($name, $slug));
    file_put_contents($dir . '/view.php', self::tpl_view_php($name, $slug));
    file_put_contents($dir . '/style.css', "/* {$name} styles */\n");
    file_put_contents($dir . '/script.js', "/* {$name} scripts */\n");

    \WP_CLI::success("Created Divi 5 module: {$slug}");
  }

  public static function sync_metadata($args, $assoc_args): void {
    $dry_run = !empty($assoc_args['dry-run']);
    $changed = 0;

    foreach (DF_Plugin::instance()->registry->all() as $def) {
      $path = trailingslashit((string) ($def['__path'] ?? '')) . 'module.json';
      $existing = [];
      if (is_file($path)) {
        $decoded = json_decode((string) file_get_contents($path), true);
        if (is_array($decoded)) $existing = $decoded;
      }

      $metadata = DF_Registry::metadata_for_definition($def, $existing);
      $json = wp_json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . "\n";
      $current = is_file($path) ? (string) file_get_contents($path) : '';
      if ($current === $json) continue;

      $changed++;
      \WP_CLI::log(($dry_run ? 'Would update: ' : 'Updated: ') . $path);
      if (!$dry_run && file_put_contents($path, $json) === false) {
        \WP_CLI::error('Unable to write metadata: ' . $path);
      }
    }

    if ($dry_run) {
      \WP_CLI::success(sprintf('%d module metadata file(s) would change.', $changed));
    } else {
      \WP_CLI::success(sprintf('Synchronized %d module metadata file(s).', $changed));
    }
  }

  private static function tpl_module_php(string $name, string $slug): string {
    $divi_slug = 'df_' . str_replace('-', '_', $slug);

    return <<<PHP
<?php
if (!defined('ABSPATH')) exit;

return [
  'name'       => '{$name}',
  'slug'       => '{$divi_slug}',
  'category'   => 'Divi Forge',
  'fields' => [
    'title' => [
      'label'   => 'Title',
      'type'    => 'text',
      'default' => '{$name}',
    ],
    'content' => [
      'label'   => 'Content',
      'type'    => 'richtext',
      'default' => '',
    ],
  ],

  'assets' => [
    'css' => 'style.css',
    'js'  => 'script.js',
  ],

  'view' => 'view.php',
];
PHP;
  }

  private static function tpl_view_php(string $name, string $slug): string {
    return <<<PHP
<?php
if (!defined('ABSPATH')) exit;

\$title = \$module->df_prop('title', '');
\$body  = \$module->df_prop('content', '');
?>
<div class="df {$slug}">
  <h3 class="df-title"><?php echo df_esc(\$title); ?></h3>

  <?php if (!empty(\$body)) : ?>
    <div class="df-body">
      <?php echo wp_kses_post(\$body); ?>
    </div>
  <?php endif; ?>
</div>
PHP;
  }
}
