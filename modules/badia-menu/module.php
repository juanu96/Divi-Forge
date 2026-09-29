<?php
if (!defined('ABSPATH')) exit;

$menu_options = ['' => 'Select a WordPress menu'];
if (function_exists('wp_get_nav_menus')) {
  foreach (wp_get_nav_menus() as $menu) {
    $menu_options[(string) $menu->term_id] = $menu->name;
  }
}

$fields = [
  'logo_image' => [
    'label' => 'Logo Image',
    'type' => 'upload',
    'default' => '',
  ],
  'wordpress_menu' => [
    'label' => 'WordPress Menu',
    'type' => 'select',
    'options' => $menu_options,
    'default' => '',
  ],
  'menu_label' => [
    'label' => 'Closed Label',
    'type' => 'text',
    'default' => 'MENU',
  ],
  'close_label' => [
    'label' => 'Open Label',
    'type' => 'text',
    'default' => 'CLOSE',
  ],
  'where_text' => [
    'label' => 'Where To Buy Text',
    'type' => 'text',
    'default' => 'WHERE TO BUY',
  ],
  'where_url' => [
    'label' => 'Where To Buy URL',
    'type' => 'text',
    'default' => '#',
  ],
  'where_new_tab' => [
    'label' => 'Open Where To Buy In New Tab',
    'type' => 'yes_no',
    'default' => 'off',
  ],
  'terms_text' => [
    'label' => 'Terms Link Text',
    'type' => 'text',
    'default' => 'Terms and Conditions',
  ],
  'terms_url' => [
    'label' => 'Terms Link URL',
    'type' => 'text',
    'default' => '#',
  ],
  'privacy_text' => [
    'label' => 'Privacy Link Text',
    'type' => 'text',
    'default' => 'Privacy Policy',
  ],
  'privacy_url' => [
    'label' => 'Privacy Link URL',
    'type' => 'text',
    'default' => '#',
  ],
  'reseller_text' => [
    'label' => 'Reseller Link Text',
    'type' => 'text',
    'default' => 'Reseller Policy',
  ],
  'reseller_url' => [
    'label' => 'Reseller Link URL',
    'type' => 'text',
    'default' => '#',
  ],
  'spice_image_1' => [
    'label' => 'Spice Image 1',
    'type' => 'upload',
    'default' => '',
  ],
  'spice_image_2' => [
    'label' => 'Spice Image 2',
    'type' => 'upload',
    'default' => '',
  ],
];

for ($i = 1; $i <= 4; $i += 1) {
  $defaults = [
    1 => ['Facebook', 'f'],
    2 => ['Instagram', 'ig'],
    3 => ['LinkedIn', 'in'],
    4 => ['TikTok', 'tt'],
  ];
  $fields['social_' . $i . '_label'] = [
    'label' => 'Social ' . $i . ' Label',
    'type' => 'text',
    'default' => $defaults[$i][0],
  ];
  $fields['social_' . $i . '_url'] = [
    'label' => 'Social ' . $i . ' URL',
    'type' => 'text',
    'default' => '',
  ];
  $fields['social_' . $i . '_icon'] = [
    'label' => 'Social ' . $i . ' Icon Image',
    'type' => 'upload',
    'default' => '',
  ];
  $fields['social_' . $i . '_fallback'] = [
    'label' => 'Social ' . $i . ' Fallback Text',
    'type' => 'text',
    'default' => $defaults[$i][1],
  ];
}

$design_fields = [
  'header_background' => ['Header Background', 'color', '#ffffff', 'colors'],
  'overlay_background' => ['Overlay Background', 'color', '#f7f7f4', 'colors'],
  'text_color' => ['Menu Text Color', 'color', '#090909', 'colors'],
  'active_color' => ['Active Green', 'color', '#408854', 'colors'],
  'social_background' => ['Social Icon Background', 'color', '#408854', 'social'],
  'social_color' => ['Social Icon Color', 'color', '#ffffff', 'social'],
  'header_height' => ['Header Height', 'range', '74px', 'layout', ['min' => '48', 'max' => '130', 'step' => '1'], ['px']],
  'logo_width' => ['Logo Width', 'range', '120px', 'logo', ['min' => '50', 'max' => '220', 'step' => '1'], ['px', 'vw']],
  'logo_height' => ['Logo Height', 'range', '114px', 'logo', ['min' => '40', 'max' => '220', 'step' => '1'], ['px', 'vh']],
  'logo_horizontal_position' => ['Logo Horizontal Position', 'range', '0px', 'logo', ['min' => '-150', 'max' => '150', 'step' => '1'], ['px', '%']],
  'logo_vertical_position' => ['Logo Vertical Position', 'range', '-5px', 'logo', ['min' => '-100', 'max' => '100', 'step' => '1'], ['px', '%']],
  'logo_bottom_margin' => ['Logo Bottom Margin', 'range', '-40px', 'logo', ['min' => '-100', 'max' => '40', 'step' => '1'], ['px', '%']],
  'menu_item_height' => ['Menu Item Height', 'range', '53px', 'menu_design', ['min' => '24', 'max' => '120', 'step' => '1'], ['px', '%']],
  'menu_gap' => ['Menu Gap', 'range', '34px', 'menu_design', ['min' => '4', 'max' => '80', 'step' => '1'], ['px', 'vw']],
  'active_bar_height' => ['Active Bar Height', 'range', '3px', 'menu_design', ['min' => '1', 'max' => '10', 'step' => '1'], ['px']],
  'spice_1_width' => ['Spice Image 1 Width', 'range', '175px', 'spices', ['min' => '70', 'max' => '340', 'step' => '1'], ['px', 'vw']],
  'spice_1_top' => ['Spice Image 1 Top', 'range', '34%', 'spices', ['min' => '0', 'max' => '100', 'step' => '1'], ['%']],
  'spice_1_right' => ['Spice Image 1 Right', 'range', '-52px', 'spices', ['min' => '-200', 'max' => '100', 'step' => '1'], ['px', '%']],
  'spice_1_rotation' => ['Spice Image 1 Rotation', 'range', '-8deg', 'spices', ['min' => '-90', 'max' => '90', 'step' => '1'], ['deg']],
  'spice_2_width' => ['Spice Image 2 Width', 'range', '150px', 'spices', ['min' => '70', 'max' => '340', 'step' => '1'], ['px', 'vw']],
  'spice_2_top' => ['Spice Image 2 Top', 'range', '48%', 'spices', ['min' => '0', 'max' => '100', 'step' => '1'], ['%']],
  'spice_2_right' => ['Spice Image 2 Right', 'range', '42px', 'spices', ['min' => '-200', 'max' => '160', 'step' => '1'], ['px', '%']],
  'spice_2_rotation' => ['Spice Image 2 Rotation', 'range', '42deg', 'spices', ['min' => '-90', 'max' => '90', 'step' => '1'], ['deg']],
  'animation_duration' => ['Spice Animation Duration', 'range', '1500ms', 'animation', ['min' => '1500', 'max' => '5000', 'step' => '50'], ['ms']],
];

foreach ($design_fields as $key => $data) {
  $field = [
    'label' => $data[0],
    'type' => $data[1],
    'default' => $data[2],
    'tab_slug' => 'design',
    'toggle_slug' => $data[3],
  ];
  if ($data[1] === 'range') {
    $field['range_settings'] = $data[4];
    $field['allowed_units'] = $data[5];
    $field['unitless'] = false;
  }
  $fields[$key] = $field;
}

return [
  'name' => 'Badia Menu',
  'slug' => 'df_badia_menu',
  'category' => 'Divi Forge',
  'schema_version' => 3,
  'migrations' => [
    [
      'from' => 1,
      'to' => 2,
      'rename' => [
        'desktop_menu' => 'wordpress_menu',
        'desktop_header_height' => 'header_height',
        'desktop_logo_width' => 'logo_width',
        'desktop_menu_gap' => 'menu_gap',
      ],
      'remove' => ['desktop_menu_size', 'mobile_menu_size'],
    ],
    [
      'from' => 2,
      'to' => 3,
      'remove' => ['logo_vertical_offset'],
    ],
  ],
  'fields' => $fields,
  'nested_elements' => true,
  'allow_all_elements' => true,
  'nestable' => true,
  'allowed_children' => [
    'divi/social-media-follow',
  ],
  'child_item_text' => 'Social Media Follow',
  'advanced' => [
    'fonts' => [
      'menu' => [
        'label' => 'Menu',
        'group_label' => 'Menu Text',
        'group_slug' => 'df_bm_menu_text',
        'group_priority' => 300,
        'css' => ['main' => '%%order_class%% .df-bm__menu-list a'],
      ],
      'toggle' => [
        'label' => 'Menu Toggle',
        'group_label' => 'Menu Toggle Text',
        'group_slug' => 'df_bm_toggle_text',
        'group_priority' => 320,
        'css' => ['main' => '%%order_class%% .df-bm__toggle-label'],
      ],
      'legal' => [
        'label' => 'Legal Links',
        'group_label' => 'Legal Links Text',
        'group_slug' => 'df_bm_legal_text',
        'group_priority' => 330,
        'css' => ['main' => '%%order_class%% .df-bm__legal a'],
      ],
    ],
    'background' => [
      'css' => ['main' => '%%order_class%% .df-bm'],
    ],
    'margin_padding' => [
      'css' => ['main' => '%%order_class%% .df-bm'],
    ],
    'button' => [
      'where' => [
        'label' => 'Where To Buy Button',
        'group_label' => 'Where To Buy Button',
        'group_slug' => 'df_bm_where_button',
        'group_priority' => 340,
        'css' => ['main' => '%%order_class%% .df-bm__where'],
        'use_alignment' => false,
      ],
    ],
  ],
  'assets' => [
    'css' => 'style.css',
    'js' => 'script.js',
  ],
  'view' => 'view.php',
];
