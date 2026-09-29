<?php
if (!defined('ABSPATH')) exit;

$get = static function (string $key, $default = '') use ($module) {
  return $module->df_prop($key, $default);
};

$css_value = static function ($value, string $default = ''): string {
  $value = is_scalar($value) ? trim((string) $value) : '';
  if ($value === '') return $default;
  return preg_match('/^[#a-zA-Z0-9.,%()\s-]+$/', $value) ? $value : $default;
};

$position = (string) $get('position', 'top-left');
$positions = ['top-left', 'middle-left', 'bottom-left', 'top-center', 'top-right', 'middle-right', 'bottom-right', 'bottom-center', 'custom'];
if (!in_array($position, $positions, true)) $position = 'top-left';

$image = trim((string) $get('image', ''));
$alt = trim((string) $get('alt_text', ''));
$expand = $get('expand_on_scroll', 'off') === 'on';
$object_position = (string) $get('object_position', 'center center');
$allowed_object_positions = ['center center', 'center top', 'center bottom', 'left center', 'right center'];
if (!in_array($object_position, $allowed_object_positions, true)) $object_position = 'center center';

$responsive_styles = DF_Helpers::responsive_style_data($module, [
  '--df-bgi-custom-left' => ['field' => 'custom_left', 'default' => '0%', 'filter' => $css_value],
  '--df-bgi-custom-top' => ['field' => 'custom_top', 'default' => '0%', 'filter' => $css_value],
  '--df-bgi-custom-width' => ['field' => 'custom_width', 'default' => '20%', 'filter' => $css_value],
  '--df-bgi-custom-height' => ['field' => 'custom_height', 'default' => '180px', 'filter' => $css_value],
  '--df-bgi-radius' => ['field' => 'border_radius', 'default' => '28px', 'filter' => $css_value],
], 'df-bgi-item');

$style_vars = [
  '--df-bgi-object-position' => $object_position,
  '--df-bgi-z' => (string) max(1, min(20, absint($get('z_index', 2)))),
  '--df-bgi-float-delay' => (string) max(0, min(4, (float) $get('float_delay', 0))) . 's',
];

$style_attr = $responsive_styles['style'];
foreach ($style_vars as $name => $value) {
  $style_attr .= $name . ':' . $value . ';';
}
?>
<figure
  id="<?php echo esc_attr($responsive_styles['id']); ?>"
  class="df-bgi-item df-bgi-item--<?php echo esc_attr($position); ?>"
  style="<?php echo esc_attr($style_attr); ?>"
  data-position="<?php echo esc_attr($position); ?>"
  data-expand="<?php echo esc_attr($expand ? 'on' : 'off'); ?>"
>
  <?php if ($responsive_styles['css'] !== '') : ?><style><?php echo wp_strip_all_tags($responsive_styles['css']); ?></style><?php endif; ?>
  <?php if ($image !== '') : ?>
    <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($alt); ?>" loading="lazy" draggable="false" />
  <?php else : ?>
    <span class="df-bgi-item__placeholder" aria-hidden="true">Add image</span>
  <?php endif; ?>
</figure>
