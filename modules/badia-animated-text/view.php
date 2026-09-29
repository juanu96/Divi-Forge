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

$choice = static function ($value, array $allowed, string $default): string {
  $value = is_scalar($value) ? (string) $value : '';
  return in_array($value, $allowed, true) ? $value : $default;
};

$eyebrow_text = trim((string) $get('eyebrow_text', ''));
$text_one = trim((string) $get('text_one', '<p>First text</p>'));
$text_two = trim((string) $get('text_two', '<p>Second text</p>'));
$line_svg = trim((string) $get('line_svg', ''));
$eyebrow_alignment = $choice($get('eyebrow_alignment', 'center'), ['start', 'center', 'end'], 'center');
$eyebrow_show_lines = $get('eyebrow_show_lines', 'on') !== 'off';
$position = $choice($get('second_position', 'right'), ['right', 'left', 'top', 'bottom'], 'right');
$content_alignment = $choice($get('content_alignment', 'start'), ['start', 'center', 'end'], 'start');
$text_alignment = $choice($get('text_alignment', 'left'), ['left', 'center', 'right'], 'left');
$item_alignment = $choice($get('item_alignment', 'baseline'), ['start', 'center', 'end', 'baseline'], 'baseline');
$animation_type = $choice($get('animation_type', 'fade-up'), ['fade', 'fade-up', 'fade-down', 'fade-left', 'fade-right', 'zoom', 'reveal'], 'fade-up');
$easing = $choice($get('animation_easing', 'smooth'), ['smooth', 'ease-out', 'ease-in-out', 'linear'], 'smooth');
$animation_enabled = $get('animation_enabled', 'on') !== 'off';
$animation_loop = $get('animation_loop', 'off') === 'on';
$animation_replay = $get('animation_replay', 'off') === 'on';
$duration = max(100, min(5000, absint($get('animation_duration', 850))));
$delay = max(0, min(5000, absint($get('animation_delay', 0))));
$line_delay = max(0, min(5000, absint($get('line_animation_delay', 180))));
$threshold = max(0, min(1, (float) $get('animation_threshold', .25)));

$easing_values = [
  'smooth' => 'cubic-bezier(.22,1,.36,1)',
  'ease-out' => 'ease-out',
  'ease-in-out' => 'ease-in-out',
  'linear' => 'linear',
];

$responsive_styles = DF_Helpers::responsive_style_data($module, [
  '--df-bat-eyebrow-line-color' => ['field' => 'eyebrow_line_color', 'default' => '#df030d', 'filter' => $css_value],
  '--df-bat-eyebrow-line-width' => ['field' => 'eyebrow_line_width', 'default' => '10px', 'filter' => $css_value],
  '--df-bat-eyebrow-line-thickness' => ['field' => 'eyebrow_line_thickness', 'default' => '1px', 'filter' => $css_value],
  '--df-bat-eyebrow-line-gap' => ['field' => 'eyebrow_line_gap', 'default' => '7px', 'filter' => $css_value],
  '--df-bat-eyebrow-spacing' => ['field' => 'eyebrow_spacing', 'default' => '14px', 'filter' => $css_value],
  '--df-bat-gap' => ['field' => 'text_gap', 'default' => '18px', 'filter' => $css_value],
  '--df-bat-first-max' => ['field' => 'first_text_width', 'default' => '100%', 'filter' => $css_value],
  '--df-bat-second-max' => ['field' => 'second_text_width', 'default' => '100%', 'filter' => $css_value],
  '--df-bat-line-width' => ['field' => 'line_width', 'default' => '100%', 'filter' => $css_value],
  '--df-bat-line-x' => ['field' => 'line_x', 'default' => '0px', 'filter' => $css_value],
  '--df-bat-line-y' => ['field' => 'line_y', 'default' => '0px', 'filter' => $css_value],
  '--df-bat-line-rotation' => ['field' => 'line_rotation', 'default' => '0deg', 'filter' => $css_value],
  '--df-bat-line-opacity' => ['field' => 'line_opacity', 'default' => '1', 'filter' => $css_value],
  '--df-bat-distance' => ['field' => 'animation_distance', 'default' => '36px', 'filter' => $css_value],
], 'df-bat');

$style_vars = [
  '--df-bat-duration' => $duration . 'ms',
  '--df-bat-delay' => $delay . 'ms',
  '--df-bat-line-delay' => ($delay + $line_delay) . 'ms',
  '--df-bat-easing' => $easing_values[$easing],
];

$style_attr = $responsive_styles['style'];
foreach ($style_vars as $name => $value) {
  $style_attr .= $name . ':' . $value . ';';
}

$classes = [
  'df-bat',
  'df-bat--' . $position,
  'df-bat--content-' . $content_alignment,
  'df-bat--text-' . $text_alignment,
  'df-bat--items-' . $item_alignment,
  'df-bat--eyebrow-' . $eyebrow_alignment,
];
if (!$animation_enabled) $classes[] = 'is-animation-disabled';
if ($animation_loop) $classes[] = 'has-animation-loop';
if (!$eyebrow_show_lines) $classes[] = 'has-no-eyebrow-lines';
?>
<section
  id="<?php echo esc_attr($responsive_styles['id']); ?>"
  class="<?php echo esc_attr(implode(' ', $classes)); ?>"
  style="<?php echo esc_attr($style_attr); ?>"
  data-animation="<?php echo esc_attr($animation_type); ?>"
  data-animation-enabled="<?php echo esc_attr($animation_enabled ? 'on' : 'off'); ?>"
  data-animation-loop="<?php echo esc_attr($animation_loop ? 'on' : 'off'); ?>"
  data-animation-replay="<?php echo esc_attr($animation_replay ? 'on' : 'off'); ?>"
  data-animation-threshold="<?php echo esc_attr((string) $threshold); ?>"
>
  <?php if ($responsive_styles['css'] !== '') : ?><style><?php echo wp_strip_all_tags($responsive_styles['css']); ?></style><?php endif; ?>
  <?php if ($eyebrow_text !== '') : ?>
    <div class="df-bat__eyebrow">
      <span class="df-bat__eyebrow-text"><?php echo esc_html($eyebrow_text); ?></span>
    </div>
  <?php endif; ?>

  <div class="df-bat__inner">
    <?php if ($text_one !== '') : ?>
      <div class="df-bat__text-one"><?php echo wp_kses_post($text_one); ?></div>
    <?php endif; ?>

    <?php if ($text_two !== '' || $line_svg !== '') : ?>
      <div class="df-bat__second-wrap">
        <?php if ($text_two !== '') : ?>
          <div class="df-bat__motion df-bat__text-two"><?php echo wp_kses_post($text_two); ?></div>
        <?php endif; ?>

        <?php if ($line_svg !== '') : ?>
          <span class="df-bat__line-positioner" aria-hidden="true">
            <img class="df-bat__motion df-bat__line" src="<?php echo esc_url($line_svg); ?>" alt="" loading="lazy" draggable="false" />
          </span>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>
</section>
