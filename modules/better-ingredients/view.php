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

$text = static function ($value): string {
  return trim((string) $value);
};

$steps = [
  [
    'key' => 'source',
    'nav' => $text($get('source_nav_label', 'SOURCE')),
    'number' => $text($get('source_number', '1')),
    'title' => $text($get('source_title', 'CLOSER TO THE SOURCE:')),
    'description' => $text($get('source_description', 'Trusted partners connect us to the farmers, regions and expertise behind every harvest')),
    'image' => $text($get('source_image', '')),
  ],
  [
    'key' => 'process',
    'nav' => $text($get('process_nav_label', 'PROCESS')),
    'number' => $text($get('process_number', '2')),
    'title' => $text($get('process_title', 'FLAVOR IS IN THE PROCESS:')),
    'description' => $text($get('process_description', 'We carefully process, test and blend for consistent quality until every flavor is just right')),
    'image' => $text($get('process_image', '')),
  ],
  [
    'key' => 'quality',
    'nav' => $text($get('quality_nav_label', 'QUALITY')),
    'number' => $text($get('quality_number', '3')),
    'title' => $text($get('quality_title', 'QUALITY YOU CAN TASTE:')),
    'description' => $text($get('quality_description', 'Craftsmanship, consistency and care go into every Badia blend')),
    'image' => $text($get('quality_image', '')),
  ],
];

$certs = [];
for ($i = 1; $i <= 4; $i += 1) {
  $image = $text($get('cert_' . $i . '_image', ''));
  $label = $text($get('cert_' . $i . '_label', ''));
  if ($image !== '' || $label !== '') {
    $certs[] = [
      'image' => $image,
      'label' => $label,
    ];
  }
}

$scroll_length = max(50, min(300, (int) $get('scroll_length', 140)));
$scroll_start_viewport = max(0, min(100, (float) $get('scroll_start_viewport', 10)));
$scroll_start_offset = max(-200, min(200, (float) $get('scroll_start_offset', 20)));
$process_activation = max(1, min(98, (float) $get('process_activation', 34)));
$quality_activation = max($process_activation + 1, min(99, (float) $get('quality_activation', 67)));
$animation_end_progress = max(20, min(100, (float) $get('animation_end_progress', 100)));
$active_key = $text($get('active_step', 'source'));
$active_map = [
  'source' => 0,
  'process' => 1,
  'quality' => 2,
];
$active_step = $active_map[$active_key] ?? 0;

$responsive_styles = DF_Helpers::responsive_style_data($module, [
  '--df-bi-max-w' => ['field' => 'content_max_width', 'default' => '1180px', 'filter' => $css_value],
  '--df-bi-sticky-top' => ['field' => 'sticky_top', 'default' => '0px', 'filter' => $css_value],
  '--df-bi-active' => ['field' => 'active_color', 'default' => '#357746', 'filter' => $css_value],
  '--df-bi-inactive' => ['field' => 'inactive_color', 'default' => '#b9b9b9', 'filter' => $css_value],
  '--df-bi-body' => ['field' => 'body_color', 'default' => '#171717', 'filter' => $css_value],
  '--df-bi-muted-opacity' => ['field' => 'inactive_opacity', 'default' => '0.6', 'filter' => $css_value],
  '--df-bi-image-max-h' => ['field' => 'image_max_height', 'default' => '325px', 'filter' => $css_value],
  '--df-bi-product-w' => ['field' => 'product_image_width', 'default' => '195px', 'filter' => $css_value],
  '--df-bi-nav-size' => ['field' => 'nav_size', 'default' => '30px', 'filter' => $css_value],
  '--df-bi-title-size' => ['field' => 'title_size', 'default' => '18px', 'filter' => $css_value],
  '--df-bi-desc-size' => ['field' => 'description_size', 'default' => '13px', 'filter' => $css_value],
], 'df-bi');

$style_vars = [
  '--df-bi-scroll-extra' => $scroll_length . 'vh',
];

$style_attr = $responsive_styles['style'];
foreach ($style_vars as $name => $value) {
  $style_attr .= $name . ':' . $value . ';';
}
?>
<section
  id="<?php echo esc_attr($responsive_styles['id']); ?>"
  class="df-bi"
  style="<?php echo esc_attr($style_attr); ?>"
  data-initial-step="<?php echo esc_attr((string) $active_step); ?>"
  data-scroll-start="<?php echo esc_attr((string) $scroll_start_viewport); ?>"
  data-scroll-start-offset="<?php echo esc_attr((string) $scroll_start_offset); ?>"
  data-process-at="<?php echo esc_attr((string) $process_activation); ?>"
  data-quality-at="<?php echo esc_attr((string) $quality_activation); ?>"
  data-animation-end="<?php echo esc_attr((string) $animation_end_progress); ?>"
  data-scroll-length="<?php echo esc_attr((string) $scroll_length); ?>"
  data-release-on-quality="<?php echo esc_attr($get('release_on_quality', 'on') !== 'off' ? 'on' : 'off'); ?>"
  data-pin-previous-heading="<?php echo esc_attr($get('pin_previous_heading', 'on') !== 'off' ? 'on' : 'off'); ?>"
>
  <?php if ($responsive_styles['css'] !== '') : ?><style><?php echo wp_strip_all_tags($responsive_styles['css']); ?></style><?php endif; ?>
  <div class="df-bi__sticky">
    <div class="df-bi__inner">
      <div class="df-bi__rail" aria-label="<?php echo esc_attr__('Better ingredients steps', 'divi-forge'); ?>">
        <ol class="df-bi__nav" data-active="<?php echo esc_attr((string) $active_step); ?>">
          <svg class="df-bi__stepper-svg" width="24" height="204" viewBox="0 0 24 204" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true" focusable="false">
            <line class="df-bi__stepper-line df-bi__stepper-line--0" x1="12" y1="26" x2="12" y2="88" />
            <line class="df-bi__stepper-line df-bi__stepper-line--1" x1="12" y1="116" x2="12" y2="178" />
            <circle class="df-bi__stepper-dot df-bi__stepper-dot--0" cx="12" cy="12" r="12" />
            <circle class="df-bi__stepper-dot df-bi__stepper-dot--1" cx="12" cy="102" r="11.5" />
            <circle class="df-bi__stepper-dot df-bi__stepper-dot--2" cx="12" cy="192" r="11.5" />
          </svg>
          <?php foreach ($steps as $index => $step) : ?>
            <li class="df-bi__nav-item<?php echo $index === $active_step ? ' is-active' : ''; ?>" data-step="<?php echo esc_attr((string) $index); ?>">
              <button class="df-bi__nav-button" type="button">
                <span class="df-bi__nav-label"><?php echo esc_html($step['nav']); ?></span>
              </button>
            </li>
          <?php endforeach; ?>
        </ol>

        <?php if ($certs) : ?>
          <ul class="df-bi__certs" aria-label="<?php echo esc_attr__('Certifications', 'divi-forge'); ?>">
            <?php foreach ($certs as $cert) : ?>
              <li class="df-bi__cert">
                <?php if ($cert['image'] !== '') : ?>
                  <img class="df-bi__cert-image" src="<?php echo esc_url($cert['image']); ?>" alt="<?php echo esc_attr($cert['label']); ?>" loading="lazy" />
                <?php else : ?>
                  <span class="df-bi__cert-fallback"><?php echo esc_html($cert['label']); ?></span>
                <?php endif; ?>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>

      <div class="df-bi__content">
        <div class="df-bi__media-row">
          <?php foreach ($steps as $index => $step) : ?>
            <figure class="df-bi__media df-bi__media--<?php echo esc_attr($step['key']); ?><?php echo $index === $active_step ? ' is-active' : ''; ?>" data-step="<?php echo esc_attr((string) $index); ?>">
              <?php if ($step['image'] !== '') : ?>
                <img class="df-bi__image" src="<?php echo esc_url($step['image']); ?>" alt="<?php echo esc_attr(wp_strip_all_tags($step['title'])); ?>" loading="<?php echo $index === 0 ? 'eager' : 'lazy'; ?>" />
              <?php else : ?>
                <span class="df-bi__image-placeholder" aria-hidden="true">
                  <span><?php echo esc_html($step['nav']); ?></span>
                </span>
              <?php endif; ?>
            </figure>
          <?php endforeach; ?>
        </div>

        <div class="df-bi__text-row">
          <?php foreach ($steps as $index => $step) : ?>
            <article class="df-bi__step<?php echo $index === $active_step ? ' is-active' : ''; ?>" data-step="<?php echo esc_attr((string) $index); ?>">
              <div class="df-bi__step-heading">
                <span class="df-bi__number"><?php echo esc_html($step['number']); ?></span>
                <h3 class="df-bi__step-title"><?php echo nl2br(esc_html($step['title'])); ?></h3>
              </div>
              <?php if ($step['description'] !== '') : ?>
                <p class="df-bi__step-description"><?php echo nl2br(esc_html($step['description'])); ?></p>
              <?php endif; ?>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </div>
  </div>
</section>
