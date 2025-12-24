<?php
if (!defined('ABSPATH')) exit;

final class DF_Module_Factory {

  public static function register_divi_module(array $def): void {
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
