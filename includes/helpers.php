<?php
if (!defined('ABSPATH')) exit;

final class DF_Helpers {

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

      $divi_type = match ($type) {
        'textarea' => 'textarea',
        'richtext' => 'tiny_mce',
        'upload', 'image' => 'upload',
        'yes_no', 'toggle' => 'yes_no_button',
        'select' => 'select',
        'range' => 'range',
        default => 'text',
      };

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
