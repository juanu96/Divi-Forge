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

    // Load module definitions
    $this->load_modules_from_dir(DF_PATH . 'modules');

    // En VB, forzamos enqueue de assets de todos los módulos para que el canvas del editor
    // tenga CSS/JS aunque el render ocurra por AJAX.
    add_action('wp_enqueue_scripts', function () {
      $this->enqueue_visual_builder_assets();
    }, 99);

    add_action('admin_enqueue_scripts', function () {
      $this->enqueue_visual_builder_assets();
    }, 99);

    // Dual target boot
    if (DF_Divi::is_v5()) {
      // Divi 5 Native
      DF_D5_Bridge::boot($this->registry);
    } else {
      // Divi 4 Legacy
      add_action('et_builder_ready', function () {
        $this->register_divi_legacy_modules();
      });
    }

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
        $this->registry->register_definition($def);
      }
    }
  }

  private function register_divi_legacy_modules(): void
  {
    // ✅ Ahora Divi ya cargó ET_Builder_Module
    if (!class_exists('ET_Builder_Module')) return;

    // ✅ Cargamos estas clases JUSTO aquí para evitar el bug de orden de carga
    require_once DF_PATH . 'includes/class-df-base-module.php';
    require_once DF_PATH . 'includes/class-df-module-factory.php';

    foreach ($this->registry->all() as $def) {
      DF_Module_Factory::register_divi_module($def);
    }
  }

  private function enqueue_visual_builder_assets(): void
  {
    if (!DF_Divi::is_visual_builder_request()) return;

    foreach ($this->registry->all() as $def) {
      DF_Assets::enqueue_for_module($def, sanitize_key((string) ($def['slug'] ?? '')));

      $children = $def['children'] ?? [];
      if (!is_array($children)) continue;

      foreach ($children as $child_def) {
        if (!is_array($child_def)) continue;
        $child_def['__path'] = $def['__path'] ?? '';

        DF_Assets::enqueue_for_module(
          $child_def,
          sanitize_key((string) ($child_def['slug'] ?? ''))
        );
      }
    }
  }
}
