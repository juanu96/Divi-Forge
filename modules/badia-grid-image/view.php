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

$responsive_styles = DF_Helpers::responsive_style_data($module, [
  '--df-bgi-height' => ['field' => 'min_height', 'default' => '100vh', 'filter' => $css_value],
  '--df-bgi-content-width' => ['field' => 'content_width', 'default' => '46%', 'filter' => $css_value],
  '--df-bgi-content-y' => ['field' => 'content_y', 'default' => '50%', 'filter' => $css_value],
  '--df-bgi-content-gap' => ['field' => 'content_gap', 'default' => '28px', 'filter' => $css_value],
  '--df-bgi-content-clearance' => [
    'field' => 'content_clearance',
    'default' => '28px',
    'defaults' => ['tablet' => '24px', 'phone' => '20px'],
    'filter' => $css_value,
  ],
  '--df-bgi-button-bg' => ['field' => 'button_background', 'default' => '#df030d', 'filter' => $css_value],
  '--df-bgi-button-color' => ['field' => 'button_text_color', 'default' => '#ffffff', 'filter' => $css_value],
  '--df-bgi-button-radius' => ['field' => 'button_radius', 'default' => '999px', 'filter' => $css_value],
  '--df-bgi-button-px' => ['field' => 'button_padding_x', 'default' => '24px', 'filter' => $css_value],
  '--df-bgi-button-py' => ['field' => 'button_padding_y', 'default' => '14px', 'filter' => $css_value],
  '--df-bgi-float-distance' => ['field' => 'float_distance', 'default' => '8px', 'filter' => $css_value],
], 'df-bgi');
$style_attr = $responsive_styles['style'];

$button_text = trim((string) $get('button_text', 'EXPLORE RECIPES'));
$button_url = trim((string) $get('button_url', '#'));
$button_icon = (string) $get('button_icon', '→');
$new_tab = $get('button_new_tab', 'off') === 'on';
$scroll_enabled = $get('scroll_animation', 'on') !== 'off';
$expand_mobile = false;
$float_images = $get('float_images', 'on') !== 'off';
$scroll_length = max(.5, min(4, (float) $get('scroll_length', 1.6)));
$scroll_smoothing = max(.04, min(.35, (float) $get('scroll_smoothing', .14)));
$nested_content = is_string($content) ? $content : '';
?>
<section
  id="<?php echo esc_attr($responsive_styles['id']); ?>"
  class="df-bgi<?php echo $float_images ? ' has-floating-images' : ''; ?>"
  style="<?php echo esc_attr($style_attr); ?>"
  data-scroll-animation="<?php echo esc_attr($scroll_enabled ? 'on' : 'off'); ?>"
  data-expand-mobile="<?php echo esc_attr($expand_mobile ? 'on' : 'off'); ?>"
  data-scroll-length="<?php echo esc_attr((string) $scroll_length); ?>"
  data-scroll-smoothing="<?php echo esc_attr((string) $scroll_smoothing); ?>"
>
  <?php if ($responsive_styles['css'] !== '') : ?><style><?php echo wp_strip_all_tags($responsive_styles['css']); ?></style><?php endif; ?>
  <div class="df-bgi__children" data-df-nested-slot>
    <?php echo $nested_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Divi renders trusted nested module HTML. ?>
  </div>

  <?php if ($button_text !== '') : ?>
    <a
      class="df-bgi__button"
      href="<?php echo esc_url($button_url !== '' ? $button_url : '#'); ?>"
      <?php if ($new_tab) : ?>target="_blank" rel="noopener noreferrer"<?php endif; ?>
    >
      <span><?php echo esc_html($button_text); ?></span>
      <?php if ($button_icon !== '') : ?>
        <span class="df-bgi__button-icon" aria-hidden="true"><?php echo esc_html($button_icon); ?></span>
      <?php endif; ?>
    </a>
  <?php endif; ?>
</section>
