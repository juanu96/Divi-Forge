<?php
if (!defined('ABSPATH')) exit;

final class DF_Assets {

  public static function enqueue_for_module(array $def, ?string $render_slug): void {
    $assets = $def['assets'] ?? [];
    if (!is_array($assets)) return;

    $base_dir = $def['__path'] ?? '';
    if (!$base_dir) return;

    $slug = sanitize_key($def['slug'] ?? ($render_slug ?? 'df-module'));
    $handle_base = 'divi-forge-' . $slug;

    $folder = basename($base_dir);

    if (!empty($assets['css'])) {
      $css_rel = ltrim((string) $assets['css'], '/');
      $css_abs = trailingslashit($base_dir) . $css_rel;
      $css_url = DF_URL . 'modules/' . $folder . '/' . $css_rel;

      if (file_exists($css_abs)) {
        wp_enqueue_style($handle_base, $css_url, [], DF_VER);
      }
    }

    if (!empty($assets['js'])) {
      $js_rel = ltrim((string) $assets['js'], '/');
      $js_abs = trailingslashit($base_dir) . $js_rel;
      $js_url = DF_URL . 'modules/' . $folder . '/' . $js_rel;

      if (file_exists($js_abs)) {
        wp_enqueue_script($handle_base, $js_url, ['jquery'], DF_VER, true);
      }
    }
  }
}
