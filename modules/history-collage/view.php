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

$number = static function ($value, float $default): float {
  return is_numeric($value) ? (float) $value : $default;
};

$defaults = [
  ['width' => '78%', 'x' => '15%', 'y' => '15%', 'layer' => '1', 'date' => '1960', 'button' => 'THE BEGINNING'],
  ['width' => '43%', 'x' => '24%', 'y' => '54%', 'layer' => '3', 'date' => '1963', 'button' => 'THE EVOLUTION'],
  ['width' => '42%', 'x' => '4%', 'y' => '4%', 'layer' => '4', 'date' => '1975', 'button' => 'THE ORIGINAL'],
];

$make_item = static function (array $data, int $index) use ($defaults, $css_value): array {
  $fallback = $defaults[$index] ?? [
    'width' => '38%',
    'x' => (($index * 18) % 62) . '%',
    'y' => (($index * 16) % 58) . '%',
    'layer' => (string) ($index + 1),
    'date' => '',
    'button' => 'LEARN MORE',
  ];

  return [
    'admin_title' => trim((string) ($data['admin_title'] ?? '')),
    'image' => trim((string) ($data['image'] ?? '')),
    'image_alt' => trim((string) ($data['image_alt'] ?? '')),
    'button_text' => trim((string) ($data['button_text'] ?? $fallback['button'])),
    'button_url' => trim((string) ($data['button_url'] ?? '#')),
    'date' => trim((string) ($data['date'] ?? $fallback['date'])),
    'description' => trim((string) ($data['description'] ?? '')),
    'width' => $css_value($data['width'] ?? ($data['desktop_width'] ?? ''), $fallback['width']),
    'x' => $css_value($data['x'] ?? ($data['desktop_x'] ?? ''), $fallback['x']),
    'y' => $css_value($data['y'] ?? ($data['desktop_y'] ?? ''), $fallback['y']),
    'rotation' => $css_value($data['rotation'] ?? ($data['desktop_rotation'] ?? ''), '0deg'),
    'layer' => max(1, min(20, absint($data['layer'] ?? ($data['desktop_layer'] ?? $fallback['layer'])))),
    'button_right' => $css_value($data['button_right'] ?? '', '3%'),
    'button_bottom' => $css_value($data['button_bottom'] ?? '', '7%'),
  ];
};

$items = [];
$raw_content = is_string($content) ? $content : '';

if ($raw_content !== '' && function_exists('get_shortcode_regex')) {
  $pattern = get_shortcode_regex(['df_history_collage_item']);
  if ($pattern && preg_match_all('/' . $pattern . '/s', $raw_content, $matches, PREG_SET_ORDER)) {
    $charset = function_exists('get_bloginfo') ? (get_bloginfo('charset') ?: 'UTF-8') : 'UTF-8';
    foreach ($matches as $index => $match) {
      $atts = shortcode_parse_atts($match[3] ?? '');
      if (!is_array($atts)) $atts = [];
      $data = [];
      foreach ($atts as $key => $value) {
        $data[sanitize_key((string) $key)] = html_entity_decode((string) $value, ENT_QUOTES, $charset);
      }
      $items[] = $make_item($data, $index);
    }
  }
}

if (!$items) {
  foreach ($defaults as $index => $fallback) {
    $items[] = $make_item([
      'admin_title' => 'History Item ' . ($index + 1),
      'date' => $fallback['date'],
      'button_text' => $fallback['button'],
      'description' => 'Add an image and historical description in this item.',
    ], $index);
  }
}

$highlights = max(-100, min(100, $number($get('hover_highlights', 0), 0)));
$shadows = max(-100, min(100, $number($get('hover_shadows', 0), 0)));
$brightness = max(.2, min(2, $number($get('hover_brightness', 1.06), 1.06) + ($shadows * .002) + ($highlights * .001)));
$contrast = max(.2, min(2.5, $number($get('hover_contrast', .94), .94) + ($highlights * .002) - ($shadows * .0015)));

$responsive_styles = DF_Helpers::responsive_style_data($module, [
  '--df-hc-max-w' => ['field' => 'content_max_width', 'default' => '620px', 'filter' => $css_value],
  '--df-hc-height' => ['field' => 'collage_height', 'default' => '570px', 'filter' => $css_value],
  '--df-hc-saturation' => ['field' => 'hover_saturation', 'default' => '1.28', 'filter' => $css_value],
  '--df-hc-sepia' => ['field' => 'hover_sepia', 'default' => '.28', 'filter' => $css_value],
  '--df-hc-hue' => ['field' => 'hover_hue', 'default' => '-16deg', 'filter' => $css_value],
  '--df-hc-button-bg' => ['field' => 'button_background', 'default' => '#df030d', 'filter' => $css_value],
  '--df-hc-button-color' => ['field' => 'button_text_color', 'default' => '#ffffff', 'filter' => $css_value],
  '--df-hc-button-radius' => ['field' => 'button_radius', 'default' => '18px', 'filter' => $css_value],
  '--df-hc-mobile-width' => ['field' => 'slide_width', 'default' => '86%', 'filter' => $css_value],
  '--df-hc-mobile-gap' => ['field' => 'carousel_gap', 'default' => '22px', 'filter' => $css_value],
  '--df-hc-mobile-image-h' => ['field' => 'carousel_image_height', 'default' => '290px', 'filter' => $css_value],
  '--df-hc-dot' => ['field' => 'dot_color', 'default' => 'rgba(255,255,255,.38)', 'filter' => $css_value],
  '--df-hc-dot-active' => ['field' => 'dot_active_color', 'default' => '#ffffff', 'filter' => $css_value],
], 'df-hc');

$style_vars = [
  '--df-hc-brightness' => rtrim(rtrim(number_format($brightness, 3, '.', ''), '0'), '.'),
  '--df-hc-contrast' => rtrim(rtrim(number_format($contrast, 3, '.', ''), '0'), '.'),
  '--df-hc-duration' => max(100, min(1500, absint($get('transition_speed', 320)))) . 'ms',
];

$style_attr = $responsive_styles['style'];
foreach ($style_vars as $name => $value) {
  $style_attr .= $name . ':' . $value . ';';
}

$show_dots = $get('show_dots', 'on') !== 'off';
$autoplay = $get('autoplay', 'off') === 'on';
$autoplay_interval = max(1500, min(12000, absint($get('autoplay_interval', 4500))));
?>
<section
  id="<?php echo esc_attr($responsive_styles['id']); ?>"
  class="df-hc"
  style="<?php echo esc_attr($style_attr); ?>"
  data-mobile-autoplay="<?php echo esc_attr($autoplay ? 'on' : 'off'); ?>"
  data-autoplay-interval="<?php echo esc_attr((string) $autoplay_interval); ?>"
>
  <?php if ($responsive_styles['css'] !== '') : ?><style><?php echo wp_strip_all_tags($responsive_styles['css']); ?></style><?php endif; ?>
  <div class="df-hc__track" tabindex="0" aria-label="<?php echo esc_attr__('Badia history timeline', 'divi-forge'); ?>">
    <?php foreach ($items as $index => $item) : ?>
      <?php
      $item_style = '--df-hc-item-w:' . $item['width'] . ';--df-hc-item-x:' . $item['x'] . ';--df-hc-item-y:' . $item['y'] . ';--df-hc-item-r:' . $item['rotation'] . ';--df-hc-item-z:' . $item['layer'] . ';--df-hc-button-right:' . $item['button_right'] . ';--df-hc-button-bottom:' . $item['button_bottom'] . ';';
      ?>
      <article class="df-hc__item" style="<?php echo esc_attr($item_style); ?>" data-index="<?php echo esc_attr((string) $index); ?>" tabindex="0">
        <div class="df-hc__visual">
          <?php if ($item['image'] !== '') : ?>
            <img class="df-hc__image" src="<?php echo esc_url($item['image']); ?>" alt="<?php echo esc_attr($item['image_alt']); ?>" loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>" draggable="false" />
          <?php else : ?>
            <span class="df-hc__placeholder"><?php echo esc_html__('Add image', 'divi-forge'); ?></span>
          <?php endif; ?>

          <?php if ($item['button_text'] !== '') : ?>
            <a class="df-hc__button" href="<?php echo esc_url($item['button_url'] !== '' ? $item['button_url'] : '#'); ?>">
              <?php echo esc_html($item['button_text']); ?>
            </a>
          <?php endif; ?>
        </div>

        <div class="df-hc__mobile-copy">
          <?php if ($item['date'] !== '') : ?>
            <div class="df-hc__date"><?php echo esc_html($item['date']); ?></div>
          <?php endif; ?>
          <?php if ($item['description'] !== '') : ?>
            <p class="df-hc__description"><?php echo nl2br(esc_html($item['description'])); ?></p>
          <?php endif; ?>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php if ($show_dots && count($items) > 1) : ?>
    <div class="df-hc__dots" role="tablist" aria-label="<?php echo esc_attr__('Timeline navigation', 'divi-forge'); ?>">
      <?php foreach ($items as $index => $item) : ?>
        <button class="df-hc__dot<?php echo $index === 0 ? ' is-active' : ''; ?>" type="button" data-index="<?php echo esc_attr((string) $index); ?>" aria-label="<?php echo esc_attr(sprintf(__('Go to history item %d', 'divi-forge'), $index + 1)); ?>" aria-current="<?php echo $index === 0 ? 'true' : 'false'; ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
