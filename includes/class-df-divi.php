<?php
if (!defined('ABSPATH')) exit;

final class DF_Divi {

  public static function is_divi_active(): bool {
    // Divi Theme o Divi Builder plugin suelen exponer ET_CORE_VERSION / ET_BUILDER_VERSION
    return defined('ET_CORE_VERSION') || defined('ET_BUILDER_VERSION') || class_exists('ET_Builder_Module');
  }

  public static function get_builder_version(): string {
    if (defined('ET_BUILDER_VERSION')) return (string) ET_BUILDER_VERSION;
    if (defined('ET_CORE_VERSION')) return (string) ET_CORE_VERSION;
    return '0.0.0';
  }

  /**
   * Detección pragmática:
   * - Si el builder version es >= 5.0.0 => Divi 5
   * - O si existe algún “hook/objeto” del API JS (lo manejamos del lado JS también)
   */
  public static function is_v5(): bool {
    $v = self::get_builder_version();
    return version_compare($v, '5.0.0', '>=');
  }
}
