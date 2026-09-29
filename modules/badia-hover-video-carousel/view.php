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

$number = static function ($value, float $default, float $min, float $max): float {
  $value = is_numeric($value) ? (float) $value : $default;
  return max($min, min($max, $value));
};

$responsive_styles = DF_Helpers::responsive_style_data($module, [
  '--df-bhvc-visible' => [
    'field' => 'visible_slides',
    'default' => '4.2',
    'defaults' => ['tablet' => '2.6', 'phone' => '1.25'],
    'filter' => static function ($value): string {
      return (string) max(1, min(8, is_numeric($value) ? (float) $value : 4.2));
    },
  ],
  '--df-bhvc-gap' => ['field' => 'slide_gap', 'default' => '16px', 'filter' => $css_value],
  '--df-bhvc-height' => ['field' => 'slide_height', 'default' => '356px', 'filter' => $css_value],
  '--df-bhvc-active-height' => ['field' => 'active_height', 'default' => '404px', 'filter' => $css_value],
  '--df-bhvc-radius' => ['field' => 'slide_radius', 'default' => '18px', 'filter' => $css_value],
  '--df-bhvc-duration' => [
    'field' => 'transition_speed',
    'default' => '420',
    'filter' => static function ($value): string {
      return round(max(100, min(1500, is_numeric($value) ? (float) $value : 420))) . 'ms';
    },
  ],
  '--df-bhvc-active-shadow' => ['field' => 'active_shadow', 'default' => '0 20px 42px rgba(0,0,0,.18)', 'filter' => $css_value],
  '--df-bhvc-arrow-size' => ['field' => 'arrow_size', 'default' => '48px', 'filter' => $css_value],
  '--df-bhvc-arrow-bg' => ['field' => 'arrow_background', 'default' => '#ffffff', 'filter' => $css_value],
  '--df-bhvc-arrow-color' => ['field' => 'arrow_color', 'default' => '#111111', 'filter' => $css_value],
  '--df-bhvc-dot-size' => ['field' => 'dot_size', 'default' => '8px', 'filter' => $css_value],
  '--df-bhvc-dot-color' => ['field' => 'dot_color', 'default' => 'rgba(0,0,0,.22)', 'filter' => $css_value],
  '--df-bhvc-dot-active' => ['field' => 'dot_active_color', 'default' => '#df030d', 'filter' => $css_value],
], 'df-bhvc');
$style_attr = $responsive_styles['style'];

$defaults = [];
if (isset($def['children'][0]['fields']) && is_array($def['children'][0]['fields'])) {
  foreach ($def['children'][0]['fields'] as $field_key => $field_def) {
    if (!is_array($field_def)) continue;
    $defaults[(string) $field_key] = $field_def['default'] ?? '';
  }
}

$slides = [];
$raw_content = is_string($content) ? $content : '';
if ($raw_content !== '' && function_exists('get_shortcode_regex')) {
  $pattern = get_shortcode_regex(['df_badia_hover_video_slide']);
  if ($pattern && preg_match_all('/' . $pattern . '/s', $raw_content, $matches, PREG_SET_ORDER)) {
    $charset = function_exists('get_bloginfo') ? (get_bloginfo('charset') ?: 'UTF-8') : 'UTF-8';
    foreach ($matches as $match) {
      $atts = shortcode_parse_atts($match[3] ?? '');
      if (!is_array($atts)) $atts = [];
      $slide = $defaults;
      foreach ($atts as $key => $value) {
        $slide[sanitize_key((string) $key)] = html_entity_decode((string) $value, ENT_QUOTES, $charset);
      }
      $slides[] = $slide;
    }
  }
}

if (!$slides) {
  for ($index = 0; $index < 5; $index++) {
    $slides[] = $defaults;
  }
}

$show_arrows = $get('show_arrows', 'on') !== 'off';
$show_dots = $get('show_dots', 'on') !== 'off';
$loop = $get('loop', 'on') !== 'off';
$drag = $get('drag_enabled', 'on') !== 'off';
$center_mode = $get('center_mode', 'off') === 'on';
$autoplay = $get('autoplay', 'off') === 'on';
$autoplay_interval = (int) round($number($get('autoplay_interval', 4000), 4000, 1000, 20000));
$active_position = (int) round($number($get('active_position', 3), 3, 1, 8));
$drag_threshold = (int) round($number($get('drag_threshold', 20), 20, 5, 50));
$video_loop = $get('video_loop', 'on') !== 'off';
$video_controls = $get('video_controls', 'off') === 'on';
$reset_video = $get('reset_video', 'on') !== 'off';
$scroll_by = (int) round($number($get('scroll_by', 1), 1, 1, 6));
?>
<section
  id="<?php echo esc_attr($responsive_styles['id']); ?>"
  class="df-bhvc"
  style="<?php echo esc_attr($style_attr); ?>"
  data-loop="<?php echo esc_attr($loop ? 'on' : 'off'); ?>"
  data-drag="<?php echo esc_attr($drag ? 'on' : 'off'); ?>"
  data-center-mode="<?php echo esc_attr($center_mode ? 'on' : 'off'); ?>"
  data-autoplay="<?php echo esc_attr($autoplay ? 'on' : 'off'); ?>"
  data-autoplay-interval="<?php echo esc_attr((string) $autoplay_interval); ?>"
  data-active-position="<?php echo esc_attr((string) $active_position); ?>"
  data-drag-threshold="<?php echo esc_attr((string) $drag_threshold); ?>"
  data-scroll-by="<?php echo esc_attr((string) $scroll_by); ?>"
  data-reset-video="<?php echo esc_attr($reset_video ? 'on' : 'off'); ?>"
>
  <?php if ($responsive_styles['css'] !== '') : ?><style><?php echo wp_strip_all_tags($responsive_styles['css']); ?></style><?php endif; ?>
  <div class="df-bhvc__viewport" tabindex="0" aria-label="<?php echo esc_attr__('Hover video carousel', 'divi-forge'); ?>">
    <div class="df-bhvc__track">
      <?php foreach ($slides as $index => $slide) :
        $image = trim((string) ($slide['image'] ?? ''));
        $video_url = trim((string) ($slide['video_url'] ?? ''));
        $video = $video_url !== '' ? $video_url : trim((string) ($slide['video'] ?? ''));
        $alt = trim((string) ($slide['alt_text'] ?? ''));
        $object_position = (string) ($slide['object_position'] ?? 'center center');
        if (!in_array($object_position, ['center center', 'center top', 'center bottom', 'left center', 'right center'], true)) {
          $object_position = 'center center';
        }
      ?>
        <article class="df-bhvc__slide" data-slide="<?php echo esc_attr((string) $index); ?>" tabindex="0" style="--df-bhvc-object-position:<?php echo esc_attr($object_position); ?>;">
          <?php if ($image !== '') : ?>
            <img class="df-bhvc__image" src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($alt); ?>" loading="<?php echo $index < 4 ? 'eager' : 'lazy'; ?>" draggable="false" />
          <?php else : ?>
            <span class="df-bhvc__placeholder">Add image</span>
          <?php endif; ?>

          <?php if ($video !== '') : ?>
            <video
              class="df-bhvc__video"
              src="<?php echo esc_url($video); ?>"
              muted
              playsinline
              preload="metadata"
              <?php if ($video_loop) : ?>loop<?php endif; ?>
              <?php if ($video_controls) : ?>controls<?php endif; ?>
              aria-label="<?php echo esc_attr($alt !== '' ? $alt : sprintf(__('Slide video %d', 'divi-forge'), $index + 1)); ?>"
            ></video>
          <?php endif; ?>
        </article>
      <?php endforeach; ?>
    </div>
  </div>

  <?php if ($show_arrows) : ?>
    <button class="df-bhvc__arrow df-bhvc__arrow--prev" type="button" data-direction="-1" aria-label="<?php echo esc_attr__('Previous slides', 'divi-forge'); ?>">
      <span aria-hidden="true"><?php echo esc_html((string) $get('previous_icon', '←')); ?></span>
    </button>
    <button class="df-bhvc__arrow df-bhvc__arrow--next" type="button" data-direction="1" aria-label="<?php echo esc_attr__('Next slides', 'divi-forge'); ?>">
      <span aria-hidden="true"><?php echo esc_html((string) $get('next_icon', '→')); ?></span>
    </button>
  <?php endif; ?>

  <?php if ($show_dots) : ?>
    <div class="df-bhvc__dots" role="tablist" aria-label="<?php echo esc_attr__('Carousel pages', 'divi-forge'); ?>"></div>
  <?php endif; ?>
</section>
