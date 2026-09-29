<?php
if (!defined('ABSPATH')) exit;

final class DF_Helpers {

  /**
   * Build scoped CSS custom properties from Divi responsive field values.
   */
  public static function responsive_style_data($module, array $variables, string $id_prefix = 'df-responsive'): array {
    $id_prefix = sanitize_html_class($id_prefix);
    $id = function_exists('wp_unique_id')
      ? wp_unique_id($id_prefix . '-')
      : $id_prefix . '-' . uniqid();
    $values_by_device = ['desktop' => [], 'tablet' => [], 'phone' => []];

    foreach ($variables as $variable => $spec) {
      if (!is_string($variable) || strpos($variable, '--') !== 0) continue;
      if (is_string($spec)) $spec = ['field' => $spec];
      if (!is_array($spec)) continue;

      $field = (string) ($spec['field'] ?? '');
      if ($field === '' || !is_object($module) || !method_exists($module, 'df_prop_responsive')) continue;

      $default = $spec['default'] ?? '';
      $device_defaults = is_array($spec['defaults'] ?? null) ? $spec['defaults'] : [];
      $filter = $spec['filter'] ?? null;
      $responsive = $module->df_prop_responsive($field, $default);

      foreach (array_keys($values_by_device) as $breakpoint) {
        $value = $responsive[$breakpoint] ?? $default;
        if (
          array_key_exists($breakpoint, $device_defaults)
          && method_exists($module, 'df_prop_state')
          && $module->df_prop_state($field, $breakpoint, 'value', '') === ''
        ) {
          $value = $device_defaults[$breakpoint];
        }
        if (is_callable($filter)) $value = call_user_func($filter, $value, $default, $breakpoint);
        $value = is_scalar($value) ? trim((string) $value) : '';
        if ($value === '') $value = is_scalar($default) ? trim((string) $default) : '';
        if ($value !== '') $values_by_device[$breakpoint][$variable] = $value;
      }
    }

    $declarations = static function (array $items, bool $important = false): string {
      $css = '';
      foreach ($items as $name => $value) {
        $css .= $name . ':' . $value . ($important ? '!important' : '') . ';';
      }
      return $css;
    };

    $selector = '#' . $id;
    $css = '';
    if ($values_by_device['tablet']) {
      $css .= '@media(max-width:980px){' . $selector . '{' . $declarations($values_by_device['tablet'], true) . '}}';
    }
    if ($values_by_device['phone']) {
      $css .= '@media(max-width:767px){' . $selector . '{' . $declarations($values_by_device['phone'], true) . '}}';
    }

    return [
      'id' => $id,
      'style' => $declarations($values_by_device['desktop']),
      'css' => $css,
    ];
  }

  /**
   * Fields declarativos => estructura get_fields() de Divi
   * MVP: text, textarea, richtext, upload, yes_no, select
   *
   * $inject permite inyectar propiedades por defecto en todos los campos,
   * por ejemplo computed_affects => ['__df_preview'] para VB.
   */
  public static function normalize_divi_fields(array $fields, array $inject = []): array {
    $out = [];

    foreach ($fields as $key => $f) {
      if (!is_array($f)) continue;

      $type    = $f['type'] ?? 'text';
      $label   = $f['label'] ?? ucwords(str_replace('_', ' ', (string) $key));
      $default = $f['default'] ?? '';

      switch ($type) {
        case 'textarea':
          $divi_type = 'textarea';
          break;
        case 'richtext':
          $divi_type = 'tiny_mce';
          break;
        case 'upload':
        case 'image':
          $divi_type = 'upload';
          break;
        case 'yes_no':
        case 'toggle':
          $divi_type = 'yes_no_button';
          break;
        case 'color':
        case 'color-alpha':
          $divi_type = 'color-alpha';
          break;
        case 'select':
          $divi_type = 'select';
          break;
        case 'range':
          $divi_type = 'range';
          break;
        default:
          $divi_type = 'text';
      }

      $field = [
        'label'           => $label,
        'type'            => $divi_type,
        'option_category' => $f['option_category'] ?? 'basic_option',
        'description'     => $f['description'] ?? '',
        'default'         => $default,
        'toggle_slug'     => $f['toggle_slug'] ?? 'main_content',
        'tab_slug'        => $f['tab_slug'] ?? 'general',
      ];

      $has_custom_options = is_array($f['options'] ?? null);
      if ($has_custom_options) {
        $field['options'] = $f['options'];
      } elseif ($divi_type === 'select') {
        $field['options'] = [];
      } elseif ($divi_type === 'yes_no_button') {
        $field['options'] = [
          'off' => esc_html__('No', 'divi-forge'),
          'on'  => esc_html__('Yes', 'divi-forge'),
        ];
      }

      // ✅ Inyección de defaults (ej computed_affects)
      foreach ($inject as $ik => $iv) {
        if (!isset($field[$ik])) {
          $field[$ik] = $iv;
        }
      }

      // Permite override explícito por field
      foreach ($f as $k2 => $v2) {
        if (in_array($k2, ['label','type','default','options','description','toggle_slug','tab_slug','option_category'], true)) {
          continue;
        }
        $field[$k2] = $v2;
      }

      $out[$key] = $field;
    }

    return $out;
  }

  public static function build_advanced_fields(array $def): array {
    $styles = $def['styles'] ?? [];

    $advanced = [
      'fonts' => [
        'body' => [
          'label' => esc_html__('Text', 'divi-forge'),
          'css'   => [ 'main' => '%%order_class%%' ],
        ],
      ],
    ];

    if (!empty($styles['button'])) {
      $advanced['button'] = [
        'button' => [
          'label' => esc_html__('Button', 'divi-forge'),
          'css'   => [ 'main' => '%%order_class%% .df-button' ],
        ],
      ];
    }

    return $advanced;
  }
}

function df_esc($v): string {
  return esc_html(is_scalar($v) ? (string) $v : '');
}
