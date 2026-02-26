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

  /**
   * Detecta request de Visual Builder (Divi 4/5) en frontend/admin/AJAX.
   */
  public static function is_visual_builder_request(): bool {
    if (function_exists('et_core_is_fb_enabled') && et_core_is_fb_enabled()) {
      return true;
    }

    if (function_exists('et_fb_is_enabled') && et_fb_is_enabled()) {
      return true;
    }

    if (defined('ET_FB_ENABLED') && ET_FB_ENABLED) {
      return true;
    }

    $et_fb = $_REQUEST['et_fb'] ?? null;
    if ($et_fb !== null) {
      $raw = is_string($et_fb) ? wp_unslash($et_fb) : (string) $et_fb;
      $val = strtolower(trim((string) $raw));
      if (in_array($val, ['1', 'true', 'on', 'yes'], true)) {
        return true;
      }
    }

    if (defined('DOING_AJAX') && DOING_AJAX) {
      $action = isset($_REQUEST['action']) ? sanitize_key(wp_unslash((string) $_REQUEST['action'])) : '';
      if ($action !== '' && (
        strpos($action, 'et_fb') === 0 ||
        strpos($action, 'et_builder') === 0 ||
        strpos($action, 'divi') === 0
      )) {
        return true;
      }
    }

    return false;
  }
}
