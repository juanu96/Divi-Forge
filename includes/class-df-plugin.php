<?php
if (!defined('ABSPATH')) exit;

final class DF_Plugin
{
  private static $instance = null;

  /** @var DF_Registry */
  public $registry;

  public static function instance(): self
  {
    if (!self::$instance) self::$instance = new self();
    return self::$instance;
  }

  public function boot(): void
  {
    $this->registry = new DF_Registry();

    // Load module definitions bundled with the plugin and extension directories.
    $directories = apply_filters('divi_forge_module_directories', [DF_PATH . 'modules']);
    if (is_array($directories)) {
      foreach ($directories as $modules_dir) {
        if (is_string($modules_dir) && $modules_dir !== '') {
          $this->load_modules_from_dir($modules_dir);
        }
      }
    }
    do_action('divi_forge_register_modules', $this->registry);

    // En VB, forzamos enqueue de assets de todos los módulos para que el canvas del editor
    // tenga CSS/JS aunque el render ocurra por AJAX.
    add_action('wp_enqueue_scripts', function () {
      $this->enqueue_visual_builder_assets();
    }, 99);

    add_action('admin_enqueue_scripts', function () {
      $this->enqueue_visual_builder_assets();
    }, 99);

    DF_D5_Bridge::boot($this->registry);

    add_action('admin_notices', function () {
      if (!current_user_can('activate_plugins')) return;
      if (DF_Divi::is_v5()) return;

      echo '<div class="notice notice-error"><p>';
      echo esc_html__('Divi Forge requires Divi 5.', 'divi-forge');
      echo '</p></div>';
    });

    // CLI
    if (defined('WP_CLI') && WP_CLI) {
      DF_CLI::register_commands();
    }
  }

  private function load_modules_from_dir(string $modules_dir): void
  {
    if (!is_dir($modules_dir)) return;

    $items = glob(trailingslashit($modules_dir) . '*', GLOB_ONLYDIR);
    if (!$items) return;

    foreach ($items as $module_folder) {
      $def_file = trailingslashit($module_folder) . 'module.php';
      if (!file_exists($def_file)) continue;

      $def = require $def_file;
      if (is_array($def)) {
        $def['__path'] = $module_folder;
        $def = apply_filters('divi_forge_module_definition', $def, $module_folder);
        if (!is_array($def)) continue;
        $this->registry->register_definition($def);
      }
    }
  }

  private function enqueue_visual_builder_assets(): void
  {
    if (!DF_Divi::is_v5()) return;
    if (!DF_Divi::is_visual_builder_request()) return;

    foreach ($this->registry->flattened() as $def) {
      DF_Assets::enqueue_for_module($def, sanitize_key((string) ($def['slug'] ?? '')));
    }
  }
}
