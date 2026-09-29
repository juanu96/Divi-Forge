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

$normalize_video = static function (string $url): array {
  $url = trim($url);
  if ($url === '') {
    return ['type' => '', 'url' => ''];
  }

  $youtube_id = '';
  if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})~', $url, $match)) {
    $youtube_id = $match[1];
  }

  if ($youtube_id !== '') {
    return [
      'type' => 'youtube',
      'url' => 'https://www.youtube.com/embed/' . rawurlencode($youtube_id) . '?autoplay=1&mute=1&playsinline=1&loop=1&playlist=' . rawurlencode($youtube_id) . '&controls=0&rel=0',
    ];
  }

  return ['type' => 'video', 'url' => $url];
};

$make_item = static function (array $data) use ($normalize_video): array {
  $video = $normalize_video((string) ($data['video_url'] ?? ''));

  return [
    'title' => trim((string) ($data['title'] ?? '')),
    'circle_image' => (string) ($data['circle_image'] ?? ''),
    'product_image' => (string) ($data['product_image'] ?? ''),
    'video_type' => $video['type'],
    'video_url' => $video['url'],
  ];
};

$items = [];
$raw_content = is_string($content) ? $content : '';

if ($raw_content !== '' && function_exists('get_shortcode_regex')) {
  $pattern = get_shortcode_regex(['df_pick_your_flavor_item']);

  if ($pattern && preg_match_all('/' . $pattern . '/s', $raw_content, $matches, PREG_SET_ORDER)) {
    $charset = function_exists('get_bloginfo') ? (get_bloginfo('charset') ?: 'UTF-8') : 'UTF-8';

    foreach ($matches as $match) {
      $atts = shortcode_parse_atts($match[3] ?? '');
      if (!is_array($atts)) $atts = [];

      $item = [];
      foreach ($atts as $key => $value) {
        $item[sanitize_key((string) $key)] = html_entity_decode((string) $value, ENT_QUOTES, $charset);
      }

      if (!empty($match[5]) && empty($item['title'])) {
        $item['title'] = html_entity_decode((string) $match[5], ENT_QUOTES, $charset);
      }

      $flavor = $make_item($item);
      if ($flavor['title'] !== '' || $flavor['circle_image'] !== '' || $flavor['product_image'] !== '') {
        $items[] = $flavor;
      }
    }
  }
}

if (!$items) {
  $items[] = $make_item([
    'title' => 'Flavor Name',
    'circle_image' => '',
    'product_image' => '',
    'video_url' => '',
  ]);
}

$button_background_filter = static function ($value, $default = '#df030d') use ($css_value): string {
  $value = $css_value($value, (string) $default);
  return strtolower($value) === '#e30613' ? '#df030d' : $value;
};
$button_radius_filter = static function ($value, $default = '20px') use ($css_value): string {
  $value = $css_value($value, (string) $default);
  return $value === '999px' ? '20px' : $value;
};

$active_size_values = $module->df_prop_responsive('active_size', '470px');
$active_size_desktop = $css_value($active_size_values['desktop'] ?? '', '470px');
$active_size_phone = $module->df_prop_state('active_size', 'phone', 'value', '');
$active_size_phone = $css_value($active_size_phone, '165px');

$responsive_styles = DF_Helpers::responsive_style_data($module, [
  '--df-pyf-max-w' => ['field' => 'content_max_width', 'default' => '1180px', 'filter' => $css_value],
  '--df-pyf-header-bottom-spacing' => [
    'field' => 'header_bottom_spacing',
    'default' => '100px',
    'defaults' => ['tablet' => '30px', 'phone' => '22px'],
    'filter' => $css_value,
  ],
  '--df-pyf-text' => ['field' => 'text_color', 'default' => '#050505', 'filter' => $css_value],
  '--df-pyf-accent' => ['field' => 'accent_color', 'default' => '#e30613', 'filter' => $css_value],
  '--df-pyf-title-size' => ['field' => 'title_size', 'default' => '76px', 'filter' => $css_value],
  '--df-pyf-desc-size' => ['field' => 'description_size', 'default' => '18px', 'filter' => $css_value],
  '--df-pyf-btn-bg' => ['field' => 'button_background', 'default' => '#df030d', 'filter' => $button_background_filter],
  '--df-pyf-btn-text' => ['field' => 'button_text_color', 'default' => '#ffffff', 'filter' => $css_value],
  '--df-pyf-btn-radius' => ['field' => 'button_radius', 'default' => '20px', 'filter' => $button_radius_filter],
  '--df-pyf-slide-size' => ['field' => 'slide_size', 'default' => '170px', 'filter' => $css_value],
  '--df-pyf-active-scale' => ['field' => 'active_scale', 'default' => '2.82', 'filter' => $css_value],
  '--df-pyf-gap' => ['field' => 'slide_gap', 'default' => '42px', 'filter' => $css_value],
  '--df-pyf-product-w' => ['field' => 'product_width', 'default' => '70%', 'filter' => $css_value],
  '--df-pyf-arrow-bg' => ['field' => 'arrow_background', 'default' => '#ffffff', 'filter' => $css_value],
  '--df-pyf-arrow-color' => ['field' => 'arrow_color', 'default' => '#111111', 'filter' => $css_value],
], 'df-pyf');

$style_vars = [
  '--df-pyf-active-target' => $active_size_desktop,
  '--df-pyf-mobile-active-target' => $active_size_phone,
];

$style_attr = $responsive_styles['style'];
foreach ($style_vars as $name => $value) {
  $style_attr .= $name . ':' . $value . ';';
}

$eyebrow = trim((string) $get('eyebrow', ''));
$title = trim((string) $get('title', 'PICK YOUR FLAVOR'));
$title_words = $title !== '' ? preg_split('/\s+/u', $title, -1, PREG_SPLIT_NO_EMPTY) : [];
$title_last_word = $title_words ? (string) array_pop($title_words) : '';
$title_lead = implode(' ', $title_words);
$script_text = trim((string) $get('script_text', 'Go Big'));
$description = trim((string) $get('description', ''));
$button_text = trim((string) $get('button_text', 'DISCOVER OUR PRODUCTS'));
$button_url = trim((string) $get('button_url', '#'));
$show_button_arrow = $get('button_icon', 'on') !== 'off';
$underline_url = defined('DF_URL') ? DF_URL . 'modules/pick-your-flavor/go-big-underline.svg' : '';
$button_arrow_url = defined('DF_URL') ? DF_URL . 'modules/pick-your-flavor/button-arrow.svg' : '';
$show_arrows = $get('show_arrows', 'on') === 'on';
$center_mode = $get('center_mode', 'off') === 'on';
$slides_to_show = max(1, absint($get('slides_to_show', 5)));
$active_position = max(35, min(85, (float) $get('active_position', 73.5)));
$drag_speed = max(.25, min(2.5, (float) $get('drag_speed', 1)));
$drag_threshold = max(1, absint($get('drag_threshold', 6)));
$transition_speed = max(100, absint($get('transition_speed', 420)));
$loop = $get('loop', 'on') === 'on';
$autoplay = $get('autoplay', 'off') === 'on';
$autoplay_interval = max(1200, absint($get('autoplay_interval', 4200)));
$pause_on_hover = $get('pause_on_hover', 'on') === 'on';
$initial_active = max(0, absint($get('initial_active_item', 4)) - 1);
if ($initial_active >= count($items)) {
  $initial_active = 0;
}
$show_description = $description !== '' && strcasecmp($description, $script_text) !== 0;
?>
<section id="<?php echo esc_attr($responsive_styles['id']); ?>" class="df-pyf" style="<?php echo esc_attr($style_attr); ?>">
  <?php if ($responsive_styles['css'] !== '') : ?><style><?php echo wp_strip_all_tags($responsive_styles['css']); ?></style><?php endif; ?>
  <div class="df-pyf__inner">
    <div class="df-pyf__header">
      <div class="df-pyf__copy">
        <?php if ($eyebrow !== '') : ?>
          <p class="df-pyf__eyebrow"><?php echo esc_html($eyebrow); ?></p>
        <?php endif; ?>

        <?php if ($title !== '' || $script_text !== '') : ?>
          <div class="df-pyf__title">
            <h2 class="df-pyf__title-main">
              <?php if ($title_lead !== '') : ?>
                <span class="df-pyf__title-lead"><?php echo esc_html($title_lead); ?></span>
              <?php endif; ?>
              <span class="df-pyf__title-last-line">
                <?php if ($title_last_word !== '') : ?>
                  <span class="df-pyf__title-last-word"><?php echo esc_html($title_last_word); ?></span>
                <?php endif; ?>
                <?php if ($script_text !== '') : ?>
                  <span class="df-pyf__script">
                    <span class="df-pyf__script-text"><?php echo esc_html($script_text); ?></span>
                    <?php if ($underline_url !== '') : ?>
                      <img class="df-pyf__script-underline" src="<?php echo esc_url($underline_url); ?>" alt="" loading="eager" draggable="false" />
                    <?php endif; ?>
                  </span>
                <?php endif; ?>
              </span>
            </h2>

            <?php if ($button_text !== '') : ?>
              <a class="df-pyf__button df-pyf__button--desktop" href="<?php echo esc_url($button_url !== '' ? $button_url : '#'); ?>">
                <span><?php echo esc_html($button_text); ?></span>
                <?php if ($show_button_arrow && $button_arrow_url !== '') : ?>
                  <img class="df-pyf__button-icon" src="<?php echo esc_url($button_arrow_url); ?>" alt="" width="14" height="12" aria-hidden="true" draggable="false" />
                <?php endif; ?>
              </a>
            <?php endif; ?>
          </div>
        <?php endif; ?>

        <?php if ($show_description) : ?>
          <p class="df-pyf__description"><?php echo nl2br(esc_html($description)); ?></p>
        <?php endif; ?>
      </div>

    </div>

    <div class="df-pyf__carousel" data-active="<?php echo esc_attr((string) $initial_active); ?>" data-center-mode="<?php echo esc_attr($center_mode ? 'on' : 'off'); ?>" data-slides-to-show="<?php echo esc_attr((string) $slides_to_show); ?>" data-active-position="<?php echo esc_attr((string) $active_position); ?>" data-drag-speed="<?php echo esc_attr((string) $drag_speed); ?>" data-drag-threshold="<?php echo esc_attr((string) $drag_threshold); ?>" data-transition-speed="<?php echo esc_attr((string) $transition_speed); ?>" data-loop="<?php echo esc_attr($loop ? 'on' : 'off'); ?>" data-autoplay="<?php echo esc_attr($autoplay ? 'on' : 'off'); ?>" data-autoplay-interval="<?php echo esc_attr((string) $autoplay_interval); ?>" data-pause-on-hover="<?php echo esc_attr($pause_on_hover ? 'on' : 'off'); ?>">
      <div class="df-pyf__viewport">
        <div class="df-pyf__track">
          <?php foreach ($items as $index => $item) : ?>
            <article class="df-pyf__item<?php echo $index === $initial_active ? ' is-active' : ''; ?><?php echo $item['video_url'] !== '' ? ' has-video' : ''; ?>" data-index="<?php echo esc_attr((string) $index); ?>" aria-label="<?php echo esc_attr($item['title'] !== '' ? $item['title'] : sprintf(__('Flavor %d', 'divi-forge'), $index + 1)); ?>">
              <button class="df-pyf__item-button" type="button">
                <span class="df-pyf__circle">
                  <?php if ($item['circle_image'] !== '') : ?>
                    <img class="df-pyf__circle-image" src="<?php echo esc_url($item['circle_image']); ?>" alt="" loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>" />
                  <?php else : ?>
                    <span class="df-pyf__circle-image df-pyf__circle-image--fallback"></span>
                  <?php endif; ?>

                  <?php if ($item['video_url'] !== '') : ?>
                    <?php if ($item['video_type'] === 'youtube') : ?>
                      <iframe class="df-pyf__video df-pyf__video--youtube" data-src="<?php echo esc_url($item['video_url']); ?>" title="<?php echo esc_attr($item['title']); ?>" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
                    <?php else : ?>
                      <video class="df-pyf__video" data-src="<?php echo esc_url($item['video_url']); ?>" muted loop playsinline preload="none"></video>
                    <?php endif; ?>
                  <?php endif; ?>

                  <?php if ($item['product_image'] !== '') : ?>
                    <img class="df-pyf__product" src="<?php echo esc_url($item['product_image']); ?>" alt="<?php echo esc_attr($item['title']); ?>" loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>" />
                  <?php else : ?>
                    <span class="df-pyf__product df-pyf__product--placeholder"><?php echo esc_html($item['title'] !== '' ? $item['title'] : __('Flavor', 'divi-forge')); ?></span>
                  <?php endif; ?>
                </span>

                <?php if ($item['title'] !== '') : ?>
                  <span class="df-pyf__item-title"><?php echo esc_html($item['title']); ?></span>
                <?php endif; ?>
              </button>
            </article>
          <?php endforeach; ?>
        </div>
      </div>

      <?php if ($show_arrows && count($items) > 1) : ?>
        <button class="df-pyf__arrow df-pyf__arrow--prev" type="button" data-direction="-1" aria-label="<?php echo esc_attr__('Previous flavor', 'divi-forge'); ?>">&lt;</button>
        <button class="df-pyf__arrow df-pyf__arrow--next" type="button" data-direction="1" aria-label="<?php echo esc_attr__('Next flavor', 'divi-forge'); ?>">&gt;</button>
      <?php endif; ?>
    </div>

    <?php if ($button_text !== '') : ?>
      <a class="df-pyf__button df-pyf__button--mobile" href="<?php echo esc_url($button_url !== '' ? $button_url : '#'); ?>">
        <span><?php echo esc_html($button_text); ?></span>
        <?php if ($show_button_arrow && $button_arrow_url !== '') : ?>
          <img class="df-pyf__button-icon" src="<?php echo esc_url($button_arrow_url); ?>" alt="" width="14" height="12" aria-hidden="true" draggable="false" />
        <?php endif; ?>
      </a>
    <?php endif; ?>
  </div>
</section>
