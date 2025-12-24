<?php
if (!defined('ABSPATH')) exit;

final class DF_CLI {

  public static function register_commands(): void {
    \WP_CLI::add_command('divi-forge', [self::class, 'root']);
    \WP_CLI::add_command('divi-forge make:module', [self::class, 'make_module']);

    \WP_CLI::add_command('dforge', [self::class, 'root']);
    \WP_CLI::add_command('dforge make:module', [self::class, 'make_module']);
  }

  public static function root($args, $assoc_args) {
    \WP_CLI::log("Divi Forge CLI");
    \WP_CLI::log("  wp dforge make:module <slug> --name='My Module'");
  }

  public static function make_module($args, $assoc_args) {
    $slug = isset($args[0]) ? sanitize_title($args[0]) : '';
    if (!$slug) {
      \WP_CLI::error("Usage: wp dforge make:module <slug> --name='My Module'");
      return;
    }

    $name = $assoc_args['name'] ?? ucwords(str_replace('-', ' ', $slug));
    $dir  = trailingslashit(DF_PATH . 'modules') . $slug;

    if (is_dir($dir)) {
      \WP_CLI::error("Module already exists: {$dir}");
      return;
    }

    wp_mkdir_p($dir);

    file_put_contents($dir . '/module.json', json_encode([
      'name' => $name,
      'slug' => 'df_' . str_replace('-', '_', $slug),
      'category' => 'Divi Forge',
      'version' => DF_VER,
      'targets' => ['divi4_legacy' => true, 'divi5_native' => true],
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

    file_put_contents($dir . '/module.php', self::tpl_module_php($name, $slug));
    file_put_contents($dir . '/view.php', self::tpl_view_php($name, $slug));
    file_put_contents($dir . '/style.css', "/* {$name} styles */\n");
    file_put_contents($dir . '/script.js', "/* {$name} scripts */\n");

    \WP_CLI::success("Created module (Dual Target): {$slug}");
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
  'vb_support' => 'on',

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
