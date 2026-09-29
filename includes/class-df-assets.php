<?php
if (!defined('ABSPATH')) exit;

final class DF_Assets {

  public static function enqueue_for_module(array $def, ?string $render_slug): void {
    $assets = $def['assets'] ?? [];
    $base_dir = (string) ($def['__path'] ?? '');
    if (!is_array($assets) || $base_dir === '') return;

    $slug = sanitize_key($def['slug'] ?? ($render_slug ?? 'df-module'));
    $base_url = self::module_base_url($def, $base_dir);
    if ($base_url === '') return;

    foreach (self::normalize_entries($assets['css'] ?? []) as $index => $asset) {
      $relative = ltrim((string) ($asset['file'] ?? ''), '/');
      if ($relative === '') continue;
      $absolute = trailingslashit($base_dir) . $relative;
      if (!is_file($absolute)) continue;

      $handle = self::asset_handle($slug, 'css', $index, $asset);
      wp_enqueue_style(
        $handle,
        trailingslashit($base_url) . $relative,
        self::dependencies($asset),
        self::version($absolute, $asset),
        (string) ($asset['media'] ?? 'all')
      );
    }

    foreach (self::normalize_entries($assets['js'] ?? []) as $index => $asset) {
      $relative = ltrim((string) ($asset['file'] ?? ''), '/');
      if ($relative === '') continue;
      $absolute = trailingslashit($base_dir) . $relative;
      if (!is_file($absolute)) continue;

      $handle = self::asset_handle($slug, 'js', $index, $asset);
      wp_enqueue_script(
        $handle,
        trailingslashit($base_url) . $relative,
        self::dependencies($asset),
        self::version($absolute, $asset),
        array_key_exists('in_footer', $asset) ? (bool) $asset['in_footer'] : true
      );

      $strategy = (string) ($asset['strategy'] ?? '');
      if (in_array($strategy, ['defer', 'async'], true)) {
        wp_script_add_data($handle, 'strategy', $strategy);
      }
      if (($asset['type'] ?? '') === 'module') {
        wp_script_add_data($handle, 'type', 'module');
      }
    }
  }

  /** @return array<int,array<string,mixed>> */
  private static function normalize_entries($value): array {
    if (is_string($value) && $value !== '') return [['file' => $value]];
    if (!is_array($value) || !$value) return [];
    if (isset($value['file'])) return [$value];

    $entries = [];
    foreach ($value as $item) {
      if (is_string($item) && $item !== '') $entries[] = ['file' => $item];
      elseif (is_array($item) && !empty($item['file'])) $entries[] = $item;
    }
    return $entries;
  }

  private static function module_base_url(array $def, string $base_dir): string {
    $url = (string) ($def['__url'] ?? '');
    if ($url !== '') return $url;

    $normalized_path = wp_normalize_path($base_dir);
    $plugin_path = wp_normalize_path(DF_PATH);
    if (strpos($normalized_path, $plugin_path) === 0) {
      return DF_URL . ltrim(substr($normalized_path, strlen($plugin_path)), '/');
    }

    return (string) apply_filters('divi_forge_module_asset_url', '', $def, $base_dir);
  }

  /** @return array<int,string> */
  private static function dependencies(array $asset): array {
    if (!isset($asset['deps']) || !is_array($asset['deps'])) return [];
    return array_values(array_filter(array_map('sanitize_key', $asset['deps'])));
  }

  private static function version(string $absolute, array $asset): string {
    if (array_key_exists('version', $asset) && $asset['version'] !== '') {
      return (string) $asset['version'];
    }
    if (defined('WP_DEBUG') && WP_DEBUG) {
      $modified = filemtime($absolute);
      if ($modified !== false) return (string) $modified;
    }
    return DF_VER;
  }

  private static function asset_handle(string $slug, string $type, int $index, array $asset): string {
    if (!empty($asset['handle'])) return sanitize_key((string) $asset['handle']);
    $suffix = $index > 0 ? '-' . ($index + 1) : '';
    return 'divi-forge-' . $slug . ($type === 'js' ? '-script' : '') . $suffix;
  }
}
