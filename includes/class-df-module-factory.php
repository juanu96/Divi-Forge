<?php
if (!defined('ABSPATH')) exit;

final class DF_Module_Factory {

  public static function register_divi_module(array $def): void {
    $children = self::normalize_children($def);
    if ($children) {
      $allowed_child_types = [];

      foreach ($children as $child_def) {
        $child_slug = sanitize_key($child_def['slug'] ?? '');
        if (!$child_slug) continue;

        $allowed_child_types[] = $child_slug;
        self::register_one($child_def);
      }

      if ($allowed_child_types) {
        $def['child_slug'] = $allowed_child_types[0];
        $def['allowed_child_types'] = $allowed_child_types;
      }
    }

    self::register_one($def);
  }

  private static function register_one(array $def): void {
    $slug = sanitize_key($def['slug'] ?? '');
    if (!$slug) return;

    $class = 'DF_Module_' . str_replace('-', '_', $slug);

    if (!class_exists($class)) {
      self::define_module_class($class, $def);
    }

    if (class_exists($class)) {
      new $class();
    }
  }

  private static function normalize_children(array $parent_def): array {
    $children = $parent_def['children'] ?? [];
    if (!is_array($children)) return [];

    $out = [];
    foreach ($children as $child) {
      if (!is_array($child)) continue;
      $slug = sanitize_key($child['slug'] ?? '');
      if (!$slug) continue;

      $out[] = array_merge([
        'type' => 'child',
        'category' => (string) ($parent_def['category'] ?? 'Divi Forge'),
        'vb_support' => (string) ($parent_def['vb_support'] ?? 'partial'),
        '__path' => $parent_def['__path'] ?? '',
      ], $child);
    }

    return $out;
  }

  private static function define_module_class(string $class, array $def): void {
    $export = var_export($def, true);
    $code = '
      class ' . $class . ' extends DF_Base_Module {
        protected static $df_definition = ' . $export . ';
      }
    ';
    eval($code);
  }
}
