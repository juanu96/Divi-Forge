<?php
if (!defined('ABSPATH')) exit;

$allow_multiple = ($module->df_prop('allow_multiple', 'off') === 'on');
$open_first = ($module->df_prop('open_first', 'on') === 'on');

$render_item = static function (array $item): string {
  $title = trim((string) ($item['title'] ?? 'Tour title'));
  if ($title === '') $title = 'Tour title';

  $description = (string) ($item['description'] ?? '');
  $image = (string) ($item['image'] ?? '');

  $uid = function_exists('wp_unique_id') ? wp_unique_id('df_tour_acc_item_') : ('df_tour_acc_item_' . mt_rand());
  $panel_id = $uid . '_panel';
  $btn_id = $uid . '_btn';

  ob_start();
  ?>
  <div class="df-tour-acc__item">
    <button
      class="df-tour-acc__trigger"
      type="button"
      id="<?php echo esc_attr($btn_id); ?>"
      aria-controls="<?php echo esc_attr($panel_id); ?>"
      aria-expanded="false"
    >
      <span class="df-tour-acc__media">
        <?php if ($image !== ''): ?>
          <img class="df-tour-acc__img" src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy">
        <?php else: ?>
          <span class="df-tour-acc__img df-tour-acc__img--placeholder" aria-hidden="true"></span>
        <?php endif; ?>

        <span class="df-tour-acc__overlay">
          <span class="df-tour-acc__trigger-text"><?php echo esc_html($title); ?></span>
          <span class="df-tour-acc__chev" aria-hidden="true"></span>
        </span>
      </span>
    </button>

    <div
      class="df-tour-acc__panel"
      id="<?php echo esc_attr($panel_id); ?>"
      role="region"
      aria-labelledby="<?php echo esc_attr($btn_id); ?>"
      aria-hidden="true"
      hidden
    >
      <div class="df-tour-acc__panel-inner">
        <div class="df-tour-card">
          <h3 class="df-tour-card__title"><?php echo esc_html($title); ?></h3>
          <?php if ($description !== ''): ?>
            <div class="df-tour-card__desc">
              <?php echo wp_kses_post($description); ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
    </div>
  </div>
  <?php
  return (string) ob_get_clean();
};

$items_html = '';
$parsed_items = [];
$raw_content = is_string($content) ? $content : '';
$raw_content_lc = strtolower($raw_content);
$looks_like_object_markers = ($raw_content_lc !== '' && strpos($raw_content_lc, '[object object]') !== false);

if ($raw_content !== '' && function_exists('get_shortcode_regex')) {
  $pattern = get_shortcode_regex(['df_tour_accordion_item']);

  if ($pattern && preg_match_all('/' . $pattern . '/s', $raw_content, $matches, PREG_SET_ORDER)) {
    $charset = get_bloginfo('charset') ?: 'UTF-8';

    foreach ($matches as $match) {
      $atts = shortcode_parse_atts($match[3] ?? '');
      if (!is_array($atts)) $atts = [];

      $title = isset($atts['title']) ? html_entity_decode((string) $atts['title'], ENT_QUOTES, $charset) : 'Tour title';
      $image = isset($atts['image']) ? (string) $atts['image'] : '';

      $description = '';
      if (isset($atts['description'])) {
        $description = html_entity_decode((string) $atts['description'], ENT_QUOTES, $charset);
      } elseif (!empty($match[5])) {
        $description = html_entity_decode((string) $match[5], ENT_QUOTES, $charset);
      }

      $parsed_items[] = [
        'title' => $title,
        'image' => $image,
        'description' => $description,
      ];
    }
  }
}

if (!empty($parsed_items)) {
  foreach ($parsed_items as $item) {
    $items_html .= $render_item($item);
  }
} elseif ($raw_content !== '' && !$looks_like_object_markers) {
  // Fallback: intenta render normal de children si Divi sí está resolviendo bien.
  $items_html = do_shortcode(shortcode_unautop($raw_content));
}
?>
<div
  class="df-tour-acc"
  data-allow-multiple="<?php echo $allow_multiple ? '1' : '0'; ?>"
  data-open-first="<?php echo $open_first ? '1' : '0'; ?>"
>
  <?php echo $items_html; ?>
</div>
