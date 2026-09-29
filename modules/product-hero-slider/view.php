<?php
if (!defined('ABSPATH')) exit;

$get = static function (string $key, $default = '') use ($module) {
  return $module->df_prop($key, $default);
};

$css_value = static function ($value, string $default = ''): string {
  $value = is_scalar($value) ? trim((string) $value) : '';
  if ($value === '') return $default;

  if (preg_match('/^\$variable\((.*)\)\$$/s', $value, $matches)) {
    $decoded = json_decode(stripslashes((string) $matches[1]), true);
    $global_color = $decoded['value']['name'] ?? '';

    if (is_string($global_color) && $global_color !== '') {
      $value = $global_color;
    }
  }

  if (preg_match('/var\(\s*--(gcid-[a-zA-Z0-9_-]+)\s*(?:,\s*([^)]+))?\)/', $value, $matches)) {
    $global_color = $matches[1];
    $fallback = isset($matches[2]) ? trim((string) $matches[2]) : '';

    if (function_exists('et_builder_get_global_color')) {
      $resolved = (string) et_builder_get_global_color($global_color);
      if ($resolved !== '' && $resolved !== $global_color) {
        return $resolved;
      }
    }

    return $fallback !== '' ? $fallback : $default;
  }

  if (preg_match('/^gcid-[a-zA-Z0-9_-]+$/', $value)) {
    if (function_exists('et_builder_get_global_color')) {
      $resolved = (string) et_builder_get_global_color($value);
      if ($resolved !== '' && $resolved !== $value) {
        return $resolved;
      }
    }

    return $default;
  }

  return preg_match('/^[#a-zA-Z0-9.,%()\s-]+$/', $value) ? $value : $default;
};

$css_url_value = static function ($value): string {
  $value = is_scalar($value) ? trim((string) $value) : '';
  if ($value === '') return '';
  return 'url("' . esc_url($value) . '")';
};

$image_filter = static function ($value, $default = '') use ($css_url_value): string {
  return $css_url_value($value) ?: (string) $default;
};

$responsive_styles = DF_Helpers::responsive_style_data($module, [
  '--df-phs-min-h' => ['field' => 'min_height', 'default' => '580px', 'filter' => $css_value],
  '--df-phs-max-w' => ['field' => 'content_max_width', 'default' => '1160px', 'filter' => $css_value],
  '--df-phs-curve-top-space' => ['field' => 'curve_top_padding', 'default' => '72px', 'filter' => $css_value],
  '--df-phs-top-overlap' => ['field' => 'top_curve_overlap', 'default' => '0px', 'filter' => $css_value],
  '--df-phs-curve-bottom-space' => ['field' => 'curve_bottom_padding', 'default' => '84px', 'filter' => $css_value],
  '--df-phs-bottom-overlap' => ['field' => 'bottom_curve_overlap', 'default' => '0px', 'filter' => $css_value],
  '--df-phs-top-overlay-bg' => ['field' => 'top_overlay_color', 'default' => 'var(--df-phs-active-slide-bg)', 'filter' => $css_value],
  '--df-phs-top-overlay-image' => ['field' => 'top_overlay_image', 'default' => 'var(--df-phs-active-slide-bg-image)', 'filter' => $image_filter],
  '--df-phs-bottom-overlay-bg' => ['field' => 'bottom_overlay_color', 'default' => 'var(--df-phs-active-slide-bg)', 'filter' => $css_value],
  '--df-phs-bottom-overlay-image' => ['field' => 'bottom_overlay_image', 'default' => 'var(--df-phs-active-slide-bg-image)', 'filter' => $image_filter],
  '--df-phs-text' => ['field' => 'text_color', 'default' => '#111111', 'filter' => $css_value],
  '--df-phs-accent' => ['field' => 'accent_color', 'default' => '#111111', 'filter' => $css_value],
  '--df-phs-headline' => ['field' => 'headline_size', 'default' => '62px', 'filter' => $css_value],
  '--df-phs-script' => ['field' => 'script_size', 'default' => '74px', 'filter' => $css_value],
  '--df-phs-script-line-w' => ['field' => 'script_line_width', 'default' => '190px', 'filter' => $css_value],
  '--df-phs-script-line-spacing' => ['field' => 'script_line_spacing', 'default' => '-64px', 'filter' => $css_value],
  '--df-phs-decor-arrow-w' => ['field' => 'decor_arrow_width', 'default' => '86px', 'filter' => $css_value],
  '--df-phs-decor-arrow-x' => ['field' => 'decor_arrow_x', 'default' => '42%', 'filter' => $css_value],
  '--df-phs-decor-arrow-y' => ['field' => 'decor_arrow_y', 'default' => '54%', 'filter' => $css_value],
  '--df-phs-product-title' => ['field' => 'product_title_size', 'default' => '36px', 'filter' => $css_value],
  '--df-phs-btn-bg' => ['field' => 'button_background', 'default' => '#ffffff', 'filter' => $css_value],
  '--df-phs-btn-text' => ['field' => 'button_text_color', 'default' => '#111111', 'filter' => $css_value],
  '--df-phs-btn-radius' => ['field' => 'button_radius', 'default' => '18px', 'filter' => $css_value],
  '--df-phs-arrow-bg' => ['field' => 'arrow_background', 'default' => '#ffffff', 'filter' => $css_value],
  '--df-phs-arrow-color' => ['field' => 'arrow_color', 'default' => '#111111', 'filter' => $css_value],
  '--df-phs-arrow-size' => ['field' => 'arrow_size', 'default' => '56px', 'filter' => $css_value],
  '--df-phs-dot' => ['field' => 'dot_color', 'default' => 'rgba(255,255,255,.38)', 'filter' => $css_value],
  '--df-phs-dot-active' => ['field' => 'dot_active_color', 'default' => '#ffffff', 'filter' => $css_value],
  '--df-phs-dot-size' => ['field' => 'dot_size', 'default' => '16px', 'filter' => $css_value],
  '--df-phs-dot-radius' => ['field' => 'dot_radius', 'default' => '999px', 'filter' => $css_value],
  '--df-phs-dot-border' => ['field' => 'dot_border_width', 'default' => '1.5px', 'filter' => $css_value],
  '--df-phs-dot-gap' => ['field' => 'dot_gap', 'default' => '17px', 'filter' => $css_value],
  '--df-phs-product-w' => ['field' => 'product_width', 'default' => '580px', 'filter' => $css_value],
  '--df-phs-product-shadow' => ['field' => 'product_shadow', 'default' => '0 26px 38px rgba(0,0,0,.26)', 'filter' => $css_value],
  '--df-phs-orbit-w' => ['field' => 'orbit_width', 'default' => '460px', 'filter' => $css_value],
], 'df-phs');
$style_vars = [];

$slide_field_defaults = [];
if (isset($def['children'][0]['fields']) && is_array($def['children'][0]['fields'])) {
  foreach ($def['children'][0]['fields'] as $field_key => $field_def) {
    if (!is_array($field_def)) continue;
    $slide_field_defaults[(string) $field_key] = $field_def['default'] ?? '';
  }
}

$make_slide = static function (array $data) use ($slide_field_defaults): array {
  $data = array_merge($slide_field_defaults, $data);

  return [
    'eyebrow' => (string) ($data['eyebrow'] ?? ''),
    'headline' => trim((string) ($data['headline'] ?? '')),
    'script' => (string) ($data['script'] ?? ''),
    'product_title' => trim((string) ($data['product_title'] ?? '')),
    'button_text' => (string) ($data['button_text'] ?? ''),
    'button_url' => (string) ($data['button_url'] ?? '#'),
    'product_image' => (string) ($data['product_image'] ?? ''),
    'circle_image' => (string) ($data['circle_image'] ?? ''),
    'background_color' => (string) ($data['background_color'] ?? ''),
    'background_image' => (string) ($data['background_image'] ?? ''),
    'slide_text_color' => (string) ($data['slide_text_color'] ?? ''),
    'slide_accent_color' => (string) ($data['slide_accent_color'] ?? ''),
    'slide_headline_size' => (string) ($data['slide_headline_size'] ?? ''),
    'slide_script_size' => (string) ($data['slide_script_size'] ?? ''),
    'slide_product_title_size' => (string) ($data['slide_product_title_size'] ?? ''),
    'slide_button_background' => (string) ($data['slide_button_background'] ?? ''),
    'slide_button_text_color' => (string) ($data['slide_button_text_color'] ?? ''),
    'slide_button_radius' => (string) ($data['slide_button_radius'] ?? ''),
    'slide_product_width' => (string) ($data['slide_product_width'] ?? ''),
    'slide_product_shadow' => (string) ($data['slide_product_shadow'] ?? ''),
    'slide_circle_width' => (string) ($data['slide_circle_width'] ?? ''),
  ];
};

$slide_style = static function (array $slide) use ($css_value, $css_url_value): string {
  $vars = [
    '--df-phs-slide-bg' => $css_value($slide['background_color'] ?? '', ''),
    '--df-phs-slide-bg-image' => $css_url_value($slide['background_image'] ?? ''),
    '--df-phs-text' => $css_value($slide['slide_text_color'] ?? '', ''),
    '--df-phs-accent' => $css_value($slide['slide_accent_color'] ?? '', ''),
    '--df-phs-headline' => $css_value($slide['slide_headline_size'] ?? '', ''),
    '--df-phs-script' => $css_value($slide['slide_script_size'] ?? '', ''),
    '--df-phs-product-title' => $css_value($slide['slide_product_title_size'] ?? '', ''),
    '--df-phs-btn-bg' => $css_value($slide['slide_button_background'] ?? '', ''),
    '--df-phs-btn-text' => $css_value($slide['slide_button_text_color'] ?? '', ''),
    '--df-phs-btn-radius' => $css_value($slide['slide_button_radius'] ?? '', ''),
    '--df-phs-product-w' => $css_value($slide['slide_product_width'] ?? '', ''),
    '--df-phs-product-shadow' => $css_value($slide['slide_product_shadow'] ?? '', ''),
    '--df-phs-orbit-w' => $css_value($slide['slide_circle_width'] ?? '', ''),
  ];

  $style = '';
  foreach ($vars as $name => $value) {
    if ($value === '') continue;
    $style .= $name . ':' . $value . ';';
  }

  return $style;
};

$slides = [];
$raw_content = is_string($content) ? $content : '';

if ($raw_content !== '' && function_exists('get_shortcode_regex')) {
  $pattern = get_shortcode_regex(['df_product_hero_slide']);

  if ($pattern && preg_match_all('/' . $pattern . '/s', $raw_content, $matches, PREG_SET_ORDER)) {
    $charset = function_exists('get_bloginfo') ? (get_bloginfo('charset') ?: 'UTF-8') : 'UTF-8';

    foreach ($matches as $match) {
      $atts = shortcode_parse_atts($match[3] ?? '');
      if (!is_array($atts)) $atts = [];

      $item = [];
      foreach ($atts as $key => $value) {
        $item[sanitize_key((string) $key)] = html_entity_decode((string) $value, ENT_QUOTES, $charset);
      }

      if (!empty($match[5]) && empty($item['headline'])) {
        $item['headline'] = html_entity_decode((string) $match[5], ENT_QUOTES, $charset);
      }

      $slide = $make_slide($item);
      if ($slide['headline'] !== '' || $slide['product_image'] !== '' || $slide['product_title'] !== '') {
        $slides[] = $slide;
      }
    }
  }
}

if (!$slides) {
  $fallback = [
    'eyebrow' => '— NEW PRODUCTS —',
    'headline' => "THERE'S ALWAYS\nSOMETHING NEW",
    'script' => 'To Try',
    'product_title' => "COFFEE\nPEPPER RUB",
    'button_text' => 'VIEW PRODUCT',
    'button_url' => '#',
    'product_image' => '',
    'circle_image' => '',
    'background_color' => '',
    'background_image' => '',
  ];

  $slides[] = $make_slide($fallback);
}

$initial_slide = $slides[0] ?? [];
$style_vars['--df-phs-active-slide-bg'] = $css_value($initial_slide['background_color'] ?? '', 'transparent');
$style_vars['--df-phs-active-slide-bg-image'] = $css_url_value($initial_slide['background_image'] ?? '') ?: 'none';

$style_attr = $responsive_styles['style'];
foreach ($style_vars as $name => $value) {
  $style_attr .= $name . ':' . $value . ';';
}

$show_arrows = $get('show_arrows', 'on') === 'on';
$show_dots = $get('show_dots', 'on') === 'on';
$autoplay = $get('autoplay', 'on') === 'on';
$interval = absint($get('autoplay_interval', 5200));
if ($interval < 1000) {
  $interval = 5200;
}
$orbit_image = (string) $get('orbit_image', '');
$script_line_image = (string) $get('script_line_image', DF_URL . 'assets/product-hero-slider/script-line.svg');
$decor_arrow_image = (string) $get('decor_arrow_image', DF_URL . 'assets/product-hero-slider/product-arrow.svg');
$button_icon_image = (string) $get('button_icon_image', DF_URL . 'assets/product-hero-slider/button-arrow.svg');
$button_icon_style = $button_icon_image !== ''
  ? sprintf("--df-phs-button-icon-image:url('%s')", esc_url($button_icon_image))
  : '';
$arrow_normal_image = (string) $get('arrow_normal_image', DF_URL . 'assets/product-hero-slider/arrow-icon.svg');
$arrow_active_image = (string) $get('arrow_active_image', DF_URL . 'assets/product-hero-slider/arrow-icon-active.svg');
$arrow_button_class = ($arrow_normal_image !== '' || $arrow_active_image !== '') ? ' df-phs__arrow--image' : '';
$use_curves = $get('curved_edges', 'on') === 'on';
$top_curve = $get('top_curve', 'on') === 'on';
$bottom_curve = $get('bottom_curve', 'on') === 'on';
$curve_class = ' df-phs--curves';
if (!$use_curves) {
  $curve_class .= ' df-phs--curves-none';
} elseif ($top_curve && $bottom_curve) {
  $curve_class .= ' df-phs--curves-both';
} elseif ($top_curve) {
  $curve_class .= ' df-phs--curves-top';
} elseif ($bottom_curve) {
  $curve_class .= ' df-phs--curves-bottom';
} else {
  $curve_class .= ' df-phs--curves-none';
}
?>
<section id="<?php echo esc_attr($responsive_styles['id']); ?>" class="df-phs<?php echo esc_attr($curve_class); ?>" style="<?php echo esc_attr($style_attr); ?>" data-autoplay="<?php echo esc_attr($autoplay ? 'on' : 'off'); ?>" data-interval="<?php echo esc_attr((string) $interval); ?>">
  <?php if ($responsive_styles['css'] !== '') : ?><style><?php echo wp_strip_all_tags($responsive_styles['css']); ?></style><?php endif; ?>
  <div class="df-phs__viewport">
    <?php foreach ($slides as $index => $slide) : ?>
      <article class="df-phs__slide<?php echo $index === 0 ? ' is-active' : ''; ?>" data-slide="<?php echo esc_attr((string) $index); ?>" aria-hidden="<?php echo esc_attr($index === 0 ? 'false' : 'true'); ?>" style="<?php echo esc_attr($slide_style($slide)); ?>">
        <div class="df-phs__background" aria-hidden="true"></div>
        <div class="df-phs__inner">
          <div class="df-phs__copy">
            <?php if ($slide['eyebrow'] !== '') : ?>
              <p class="df-phs__eyebrow"><?php echo esc_html($slide['eyebrow']); ?></p>
            <?php endif; ?>

            <?php if ($slide['headline'] !== '') : ?>
              <h2 class="df-phs__headline"><?php echo nl2br(esc_html($slide['headline'])); ?></h2>
            <?php endif; ?>

            <?php if ($slide['script'] !== '') : ?>
              <p class="df-phs__script"><?php echo esc_html($slide['script']); ?></p>
              <?php if ($script_line_image !== '') : ?>
                <img class="df-phs__script-line" src="<?php echo esc_url($script_line_image); ?>" alt="" loading="lazy" aria-hidden="true" />
              <?php endif; ?>
            <?php endif; ?>

            <?php if ($slide['product_title'] !== '') : ?>
              <h3 class="df-phs__product-title"><?php echo nl2br(esc_html($slide['product_title'])); ?></h3>
            <?php endif; ?>

            <?php if ($slide['button_text'] !== '') : ?>
              <a class="df-phs__button" href="<?php echo esc_url($slide['button_url']); ?>">
                <span><?php echo esc_html($slide['button_text']); ?></span>
                <?php if ($button_icon_image !== '') : ?>
                  <span class="df-phs__button-icon-image" style="<?php echo esc_attr($button_icon_style); ?>" aria-hidden="true"></span>
                <?php elseif ((string) $get('button_icon', '→') !== '') : ?>
                  <span class="df-phs__button-icon" aria-hidden="true"><?php echo esc_html((string) $get('button_icon', '→')); ?></span>
                <?php endif; ?>
              </a>
            <?php endif; ?>
          </div>

          <?php if ($decor_arrow_image !== '') : ?>
            <img class="df-phs__decor-arrow" src="<?php echo esc_url($decor_arrow_image); ?>" alt="" loading="lazy" aria-hidden="true" />
          <?php endif; ?>

          <div class="df-phs__stage" aria-hidden="true">
            <?php $circle_image = $slide['circle_image'] !== '' ? $slide['circle_image'] : $orbit_image; ?>
            <?php if ($circle_image !== '') : ?>
              <img class="df-phs__orbit" src="<?php echo esc_url($circle_image); ?>" alt="" loading="lazy" />
            <?php else : ?>
              <div class="df-phs__orbit df-phs__orbit--fallback"></div>
            <?php endif; ?>

            <?php if ($slide['product_image'] !== '') : ?>
              <img class="df-phs__product" src="<?php echo esc_url($slide['product_image']); ?>" alt="<?php echo esc_attr(wp_strip_all_tags($slide['product_title'])); ?>" loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>" />
            <?php else : ?>
              <div class="df-phs__product df-phs__product--placeholder">
                <span><?php echo esc_html($slide['product_title'] !== '' ? $slide['product_title'] : 'Product'); ?></span>
              </div>
            <?php endif; ?>
          </div>
        </div>
      </article>
    <?php endforeach; ?>
  </div>

  <?php if ($use_curves && $top_curve) : ?>
    <div class="df-phs__edge df-phs__edge--top" aria-hidden="true"></div>
  <?php endif; ?>

  <?php if ($use_curves && $bottom_curve) : ?>
    <div class="df-phs__edge df-phs__edge--bottom" aria-hidden="true"></div>
  <?php endif; ?>

  <?php if ($show_arrows) : ?>
    <button class="df-phs__arrow df-phs__arrow--prev<?php echo esc_attr($arrow_button_class); ?>" type="button" data-direction="-1" aria-label="<?php echo esc_attr__('Previous slide', 'divi-forge'); ?>">
      <span class="df-phs__arrow-icon">
        <?php if ($arrow_normal_image !== '') : ?>
          <img class="df-phs__arrow-img df-phs__arrow-img--normal" src="<?php echo esc_url($arrow_normal_image); ?>" alt="" aria-hidden="true" loading="lazy" />
        <?php endif; ?>
        <?php if ($arrow_active_image !== '') : ?>
          <img class="df-phs__arrow-img df-phs__arrow-img--active" src="<?php echo esc_url($arrow_active_image); ?>" alt="" aria-hidden="true" loading="lazy" />
        <?php endif; ?>
        <?php if ($arrow_normal_image === '' && $arrow_active_image === '') : ?>
          <?php echo esc_html((string) $get('left_arrow_icon', '←')); ?>
        <?php endif; ?>
      </span>
    </button>
    <button class="df-phs__arrow df-phs__arrow--next<?php echo esc_attr($arrow_button_class); ?>" type="button" data-direction="1" aria-label="<?php echo esc_attr__('Next slide', 'divi-forge'); ?>">
      <span class="df-phs__arrow-icon">
        <?php if ($arrow_normal_image !== '') : ?>
          <img class="df-phs__arrow-img df-phs__arrow-img--normal" src="<?php echo esc_url($arrow_normal_image); ?>" alt="" aria-hidden="true" loading="lazy" />
        <?php endif; ?>
        <?php if ($arrow_active_image !== '') : ?>
          <img class="df-phs__arrow-img df-phs__arrow-img--active" src="<?php echo esc_url($arrow_active_image); ?>" alt="" aria-hidden="true" loading="lazy" />
        <?php endif; ?>
        <?php if ($arrow_normal_image === '' && $arrow_active_image === '') : ?>
          <?php echo esc_html((string) $get('right_arrow_icon', '→')); ?>
        <?php endif; ?>
      </span>
    </button>
  <?php endif; ?>

  <?php if ($show_dots) : ?>
    <div class="df-phs__dots" role="tablist" aria-label="<?php echo esc_attr__('Hero slides', 'divi-forge'); ?>">
      <?php foreach ($slides as $index => $slide) : ?>
        <button class="df-phs__dot<?php echo $index === 0 ? ' is-active' : ''; ?>" type="button" data-slide-to="<?php echo esc_attr((string) $index); ?>" aria-label="<?php echo esc_attr(sprintf(__('Go to slide %d', 'divi-forge'), $index + 1)); ?>"></button>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>
