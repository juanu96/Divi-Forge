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

$duration_value = static function ($value, string $default = '1500ms'): string {
  $value = is_scalar($value) ? trim((string) $value) : '';
  if ($value === '') $value = $default;
  $milliseconds = (float) preg_replace('/[^0-9.\-]/', '', $value);
  return max(1500, min(5000, $milliseconds)) . 'ms';
};

$text = static function ($value, string $default = ''): string {
  $value = trim((string) $value);
  return $value !== '' ? $value : $default;
};

$render_menu = static function ($menu_id, string $class): string {
  $menu_id = absint($menu_id);
  if (!$menu_id || !function_exists('wp_nav_menu')) return '';

  $output = wp_nav_menu([
    'menu' => $menu_id,
    'container' => false,
    'menu_class' => $class,
    'menu_id' => '',
    'fallback_cb' => false,
    'depth' => 2,
    'echo' => false,
  ]);

  return is_string($output) ? $output : '';
};

$responsive_styles = DF_Helpers::responsive_style_data($module, [
  '--df-bm-header-bg' => ['field' => 'header_background', 'default' => '#ffffff', 'filter' => $css_value],
  '--df-bm-overlay-bg' => ['field' => 'overlay_background', 'default' => '#f7f7f4', 'filter' => $css_value],
  '--df-bm-text' => ['field' => 'text_color', 'default' => '#090909', 'filter' => $css_value],
  '--df-bm-active' => ['field' => 'active_color', 'default' => '#408854', 'filter' => $css_value],
  '--df-bm-social-bg' => ['field' => 'social_background', 'default' => '#408854', 'filter' => $css_value],
  '--df-bm-social-color' => ['field' => 'social_color', 'default' => '#ffffff', 'filter' => $css_value],
  '--df-bm-header-h' => [
    'field' => 'header_height',
    'default' => '74px',
    'defaults' => ['tablet' => '74px', 'phone' => '68px'],
    'filter' => $css_value,
  ],
  '--df-bm-logo-w' => [
    'field' => 'logo_width',
    'default' => '120px',
    'defaults' => ['tablet' => '110px', 'phone' => '100px'],
    'filter' => $css_value,
  ],
  '--df-bm-logo-h' => [
    'field' => 'logo_height',
    'default' => '114px',
    'defaults' => ['tablet' => '106px', 'phone' => '100px'],
    'filter' => $css_value,
  ],
  '--df-bm-logo-x' => [
    'field' => 'logo_horizontal_position',
    'default' => '0px',
    'filter' => $css_value,
  ],
  '--df-bm-logo-y' => [
    'field' => 'logo_vertical_position',
    'default' => '-5px',
    'filter' => $css_value,
  ],
  '--df-bm-logo-bottom-margin' => [
    'field' => 'logo_bottom_margin',
    'default' => '-40px',
    'defaults' => ['tablet' => '-32px', 'phone' => '-28px'],
    'filter' => $css_value,
  ],
  '--df-bm-menu-gap' => [
    'field' => 'menu_gap',
    'default' => '34px',
    'defaults' => ['tablet' => '0px', 'phone' => '0px'],
    'filter' => $css_value,
  ],
  '--df-bm-menu-item-h' => [
    'field' => 'menu_item_height',
    'default' => '53px',
    'defaults' => ['tablet' => '35px', 'phone' => '35px'],
    'filter' => $css_value,
  ],
  '--df-bm-active-bar-h' => ['field' => 'active_bar_height', 'default' => '3px', 'filter' => $css_value],
  '--df-bm-spice-1-w' => ['field' => 'spice_1_width', 'default' => '175px', 'filter' => $css_value],
  '--df-bm-spice-1-top' => ['field' => 'spice_1_top', 'default' => '34%', 'filter' => $css_value],
  '--df-bm-spice-1-right' => ['field' => 'spice_1_right', 'default' => '-52px', 'filter' => $css_value],
  '--df-bm-spice-1-rotation' => ['field' => 'spice_1_rotation', 'default' => '-8deg', 'filter' => $css_value],
  '--df-bm-spice-2-w' => ['field' => 'spice_2_width', 'default' => '150px', 'filter' => $css_value],
  '--df-bm-spice-2-top' => ['field' => 'spice_2_top', 'default' => '48%', 'filter' => $css_value],
  '--df-bm-spice-2-right' => ['field' => 'spice_2_right', 'default' => '42px', 'filter' => $css_value],
  '--df-bm-spice-2-rotation' => ['field' => 'spice_2_rotation', 'default' => '42deg', 'filter' => $css_value],
  '--df-bm-duration' => ['field' => 'animation_duration', 'default' => '1500ms', 'filter' => $duration_value],
], 'df-bm');

$style_attr = $responsive_styles['style'];

$logo = trim((string) $get('logo_image', ''));
$menu_values = $module->df_prop_responsive('wordpress_menu', '');
$desktop_menu_id = $menu_values['desktop'] ?? '';
$tablet_menu_id = $module->df_prop_state('wordpress_menu', 'tablet', 'value', '');
$phone_menu_id = $module->df_prop_state('wordpress_menu', 'phone', 'value', '');
$legacy_mobile_menu_id = $get('mobile_menu', '');

if ($desktop_menu_id === '') $desktop_menu_id = $get('desktop_menu', '');
if ($tablet_menu_id === '') $tablet_menu_id = $legacy_mobile_menu_id !== '' ? $legacy_mobile_menu_id : $desktop_menu_id;
if ($phone_menu_id === '') $phone_menu_id = $legacy_mobile_menu_id !== '' ? $legacy_mobile_menu_id : $tablet_menu_id;

$desktop_menu = $render_menu($desktop_menu_id, 'df-bm__menu-list df-bm__desktop-menu');
$tablet_menu = $render_menu($tablet_menu_id, 'df-bm__menu-list df-bm__mobile-menu df-bm__mobile-menu--tablet');
$phone_menu = $render_menu($phone_menu_id, 'df-bm__menu-list df-bm__mobile-menu df-bm__mobile-menu--phone');

$where_text = $text($get('where_text'), 'WHERE TO BUY');
$where_url = $text($get('where_url'), '#');
$where_target = $get('where_new_tab', 'off') === 'on' ? '_blank' : '_self';
$map_icon = defined('DF_URL') ? DF_URL . 'modules/badia-menu/icon-map.svg' : '';
$instance_id = function_exists('wp_unique_id') ? wp_unique_id('df-bm-overlay-') : 'df-bm-overlay-' . uniqid();
$nested_content = is_string($content) ? $content : '';

$legal_links = [
  [$text($get('terms_text'), 'Terms and Conditions'), $text($get('terms_url'), '#')],
  [$text($get('privacy_text'), 'Privacy Policy'), $text($get('privacy_url'), '#')],
  [$text($get('reseller_text'), 'Reseller Policy'), $text($get('reseller_url'), '#')],
];

$socials = [];
for ($i = 1; $i <= 4; $i += 1) {
  $url = trim((string) $get('social_' . $i . '_url', ''));
  if ($url === '') continue;
  $socials[] = [
    'label' => $text($get('social_' . $i . '_label'), 'Social link'),
    'url' => $url,
    'icon' => trim((string) $get('social_' . $i . '_icon', '')),
    'fallback' => $text($get('social_' . $i . '_fallback'), 's'),
  ];
}
?>
<nav id="<?php echo esc_attr($responsive_styles['id']); ?>" class="df-bm" style="<?php echo esc_attr($style_attr); ?>" aria-label="<?php echo esc_attr__('Main navigation', 'divi-forge'); ?>">
  <?php if ($responsive_styles['css'] !== '') : ?><style><?php echo wp_strip_all_tags($responsive_styles['css']); ?></style><?php endif; ?>
  <div class="df-bm__header">
    <a class="df-bm__brand" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
      <?php if ($logo !== '') : ?>
        <img class="df-bm__logo" src="<?php echo esc_url($logo); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" />
      <?php else : ?>
        <span class="df-bm__brand-fallback"><?php echo esc_html(get_bloginfo('name')); ?></span>
      <?php endif; ?>
    </a>

    <div class="df-bm__desktop-navigation">
      <?php echo $desktop_menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
    </div>

    <a class="df-bm__where df-bm__where--desktop" href="<?php echo esc_url($where_url); ?>" target="<?php echo esc_attr($where_target); ?>"<?php echo $where_target === '_blank' ? ' rel="noopener"' : ''; ?>>
      <?php if ($map_icon !== '') : ?><img src="<?php echo esc_url($map_icon); ?>" alt="" aria-hidden="true" /><?php endif; ?>
      <span><?php echo esc_html($where_text); ?></span>
    </a>

    <button class="df-bm__toggle" type="button" aria-expanded="false" aria-controls="<?php echo esc_attr($instance_id); ?>">
      <span class="df-bm__toggle-label df-bm__toggle-label--menu"><?php echo esc_html($text($get('menu_label'), 'MENU')); ?></span>
      <span class="df-bm__toggle-label df-bm__toggle-label--close"><?php echo esc_html($text($get('close_label'), 'CLOSE')); ?></span>
      <span class="df-bm__burger" aria-hidden="true"><i></i><i></i><i></i></span>
    </button>
  </div>

  <div class="df-bm__overlay" id="<?php echo esc_attr($instance_id); ?>" aria-hidden="true">
    <div class="df-bm__panel">
      <div class="df-bm__mobile-navigation">
        <?php echo $tablet_menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
        <?php echo $phone_menu; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
      </div>

      <div class="df-bm__where-mobile-wrap">
        <a class="df-bm__where df-bm__where--mobile" href="<?php echo esc_url($where_url); ?>" target="<?php echo esc_attr($where_target); ?>"<?php echo $where_target === '_blank' ? ' rel="noopener"' : ''; ?>>
          <?php if ($map_icon !== '') : ?><img src="<?php echo esc_url($map_icon); ?>" alt="" aria-hidden="true" /><?php endif; ?>
          <span><?php echo esc_html($where_text); ?></span>
        </a>
      </div>

      <ul class="df-bm__legal">
        <?php foreach ($legal_links as $legal) : ?>
          <?php if ($legal[0] !== '') : ?><li><a href="<?php echo esc_url($legal[1]); ?>"><?php echo esc_html($legal[0]); ?></a></li><?php endif; ?>
        <?php endforeach; ?>
      </ul>

      <div class="df-bm__social-slot" data-df-nested-slot>
        <?php echo $nested_content; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Rendered Divi child modules. ?>
      </div>

      <?php if ($nested_content === '' && $socials) : ?>
        <ul class="df-bm__socials" aria-label="<?php echo esc_attr__('Social media', 'divi-forge'); ?>">
          <?php foreach ($socials as $social) : ?>
            <li><a href="<?php echo esc_url($social['url']); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr($social['label']); ?>">
              <?php if ($social['icon'] !== '') : ?>
                <img src="<?php echo esc_url($social['icon']); ?>" alt="" aria-hidden="true" />
              <?php else : ?>
                <span aria-hidden="true"><?php echo esc_html($social['fallback']); ?></span>
              <?php endif; ?>
            </a></li>
          <?php endforeach; ?>
        </ul>
      <?php endif; ?>
    </div>

    <div class="df-bm__spices" aria-hidden="true">
      <?php if (trim((string) $get('spice_image_1', '')) !== '') : ?>
        <img class="df-bm__spice df-bm__spice--1" src="<?php echo esc_url($get('spice_image_1')); ?>" alt="" />
      <?php endif; ?>
      <?php if (trim((string) $get('spice_image_2', '')) !== '') : ?>
        <img class="df-bm__spice df-bm__spice--2" src="<?php echo esc_url($get('spice_image_2')); ?>" alt="" />
      <?php endif; ?>
    </div>
  </div>
</nav>
