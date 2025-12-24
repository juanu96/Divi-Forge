<?php
if (!defined('ABSPATH')) exit;

final class DF_D5_Bridge {

  /** Evita doble boot si por alguna razón se llama 2 veces */
  private static $booted = false;

  public static function boot(DF_Registry $registry): void {
    if (self::$booted) return;
    self::$booted = true;

    // Enqueue JS bridge en admin (Divi 5)
    add_action('admin_enqueue_scripts', function () use ($registry) {
      if (!DF_Divi::is_divi_active()) return;

      wp_register_script(
        'divi-forge-d5',
        DF_URL . 'assets/d5/divi-forge-d5.js',
        [],
        DF_VER,
        true
      );

      wp_localize_script('divi-forge-d5', 'DiviForgeD5', self::build_d5_payload($registry));
      wp_enqueue_script('divi-forge-d5');
    });

    // AJAX renderer (solo lo registramos una vez)
    add_action('wp_ajax_divi_forge_render', [self::class, 'ajax_render']);
    add_action('wp_ajax_nopriv_divi_forge_render', [self::class, 'ajax_render']);
  }

  private static function build_d5_payload(DF_Registry $registry): array {
    $modules = [];

    foreach ($registry->all() as $def) {
      $slug = sanitize_key($def['slug'] ?? '');
      if (!$slug) continue;

      $fields = is_array($def['fields'] ?? null) ? $def['fields'] : [];
      $attrs = [];

      foreach ($fields as $key => $f) {
        if (!is_array($f)) continue;
        $attrs[$key] = [
          'type'    => (string) ($f['type'] ?? 'text'),
          'label'   => (string) ($f['label'] ?? $key),
          'default' => $f['default'] ?? '',
          'options' => is_array($f['options'] ?? null) ? $f['options'] : [],
        ];
      }

      $modules[] = [
        'name'     => (string) ($def['name'] ?? $slug),
        'slug'     => $slug,
        'category' => (string) ($def['category'] ?? 'Divi Forge'),
        'attrs'    => $attrs,
      ];
    }

    return [
      'version' => DF_VER,
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'modules' => $modules,
    ];
  }

  /**
   * AJAX endpoint: devuelve HTML renderizado usando view.php (shared renderer)
   */
  public static function ajax_render(): void {
    $slug = isset($_POST['slug']) ? sanitize_key(wp_unslash($_POST['slug'])) : '';
    if (!$slug) wp_send_json_error(['message' => 'Missing slug'], 400);

    // attrs puede venir como array (FormData attrs[key]) o como JSON string
    $attrs = $_POST['attrs'] ?? [];
    if (is_string($attrs)) {
      $decoded = json_decode(wp_unslash($attrs), true);
      if (is_array($decoded)) $attrs = $decoded;
    }
    if (!is_array($attrs)) $attrs = [];

    $def = DF_Plugin::instance()->registry->get($slug);
    if (!$def) wp_send_json_error(['message' => 'Unknown module'], 404);

    // Encolar assets del módulo (FE) si existen
    DF_Assets::enqueue_for_module($def, $slug);

    // Render callback opcional
    if (isset($def['render']) && is_callable($def['render'])) {
      $html = (string) call_user_func($def['render'], $attrs, null, null);
      wp_send_json_success(['html' => $html]);
    }

    $view = $def['view'] ?? 'view.php';

    // Wrapper mínimo para compatibilidad con views existentes ($module->df_prop)
    $module = new class($attrs) {
      public $props = [];
      public function __construct($props){ $this->props = is_array($props) ? $props : []; }
      public function df_prop(string $key, $default=''){ return $this->props[$key] ?? $default; }
    };

    $html = DF_Render::view($def, $view, [
      'props'   => $attrs,
      'content' => null,
      'module'  => $module,
    ]);

    wp_send_json_success(['html' => (string) $html]);
  }
}
