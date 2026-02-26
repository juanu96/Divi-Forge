<?php
if (!defined('ABSPATH')) exit;

return [
  'name'     => 'Tour Accordion',
  'slug'     => 'df_tour_accordion',
  'category' => 'Divi Forge',

  'fields' => [
    'allow_multiple' => [
      'label'   => 'Allow multiple open',
      'type'    => 'yes_no',
      'default' => 'off',
      'options' => [
        'off' => 'No',
        'on' => 'Yes',
      ],
      'description' => 'If ON, more than one item can stay open.',
    ],
    'open_first' => [
      'label'   => 'Open first item by default',
      'type'    => 'yes_no',
      'default' => 'on',
      'options' => [
        'off' => 'No',
        'on' => 'Yes',
      ],
    ],
  ],

  'children' => [
    [
      'name' => 'Tour Accordion Item',
      'slug' => 'df_tour_accordion_item',
      'child_item_text' => 'Tour Item',
      'fields' => [
        'image' => [
          'label'   => 'Imagen',
          'type'    => 'upload',
          'default' => '',
        ],
        'title' => [
          'label'   => 'Titulo',
          'type'    => 'text',
          'default' => 'Tour title',
        ],
        'description' => [
          'label'   => 'Descripcion',
          'type'    => 'richtext',
          'default' => '',
        ],
      ],
      'view' => 'item.php',
    ],
  ],

  'advanced' => [
    'fonts' => [
      'title' => [
        'label' => 'Title',
        'css'   => [ 'main' => '%%order_class%% .df-tour-card__title' ],
      ],
      'body' => [
        'label' => 'Description',
        'css'   => [ 'main' => '%%order_class%% .df-tour-card__desc' ],
      ],
    ],
    'background' => [
      'css' => [ 'main' => '%%order_class%% .df-tour-card' ],
    ],
    'margin_padding' => [
      'css' => [ 'main' => '%%order_class%% .df-tour-card' ],
    ],
    'borders' => [
      'card' => [
        'label_prefix' => 'Card',
        'css' => [
          'main' => [
            'border_radii'  => '%%order_class%% .df-tour-card',
            'border_styles' => '%%order_class%% .df-tour-card',
          ],
        ],
      ],
      'images' => [
        'label_prefix' => 'Images',
        'css' => [
          'main' => [
            'border_radii'  => '%%order_class%% .df-tour-acc__img',
            'border_styles' => '%%order_class%% .df-tour-acc__img',
          ],
        ],
      ],
    ],
    'box_shadow' => [
      'card' => [
        'label' => 'Card Shadow',
        'css'   => [ 'main' => '%%order_class%% .df-tour-card' ],
      ],
      'images' => [
        'label' => 'Images Shadow',
        'css'   => [ 'main' => '%%order_class%% .df-tour-acc__img' ],
      ],
    ],
  ],

  'assets' => [
    'css' => 'style.css',
    'js'  => 'script.js',
  ],

  'view' => 'view.php',
];
