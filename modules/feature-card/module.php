<?php
if (!defined('ABSPATH')) exit;

return [
  'name'     => 'Feature Card',
  'slug'     => 'df_feature_card',
  'category' => 'Divi Forge',

  'fields' => [
    'title' => [
      'label'   => 'Title',
      'type'    => 'text',
      'default' => 'Feature title',
    ],
    'description' => [
      'label'   => 'Description',
      'type'    => 'textarea',
      'default' => 'Short description here',
    ],

    'image' => [
      'label'   => 'Image',
      'type'    => 'upload',
      'default' => '',
    ],

    // ✅ Image size controls (General tab)
    'image_max_width' => [
      'label'          => 'Image Max Width',
      'type'           => 'range',
      'default'        => '180px',
      'range_settings' => [
        'min'  => '50',
        'max'  => '800',
        'step' => '1',
      ],
      'unitless'      => false,
      'allowed_units' => ['px', '%', 'vw'],
      'toggle_slug'   => 'main_content',
      'tab_slug'      => 'general',
    ],
    'image_border_radius' => [
      'label'          => 'Image Border Radius',
      'type'           => 'range',
      'default'        => '0px',
      'range_settings' => [
        'min'  => '0',
        'max'  => '120',
        'step' => '1',
      ],
      'unitless'      => false,
      'allowed_units' => ['px', '%'],
      'toggle_slug'   => 'main_content',
      'tab_slug'      => 'general',
    ],

    'button_text' => [
      'label'   => 'Button Text',
      'type'    => 'text',
      'default' => 'Learn more',
    ],
    'button_url' => [
      'label'   => 'Button URL',
      'type'    => 'text',
      'default' => '#',
    ],
  ],

  /**
   * ✅ Esto es lo que habilita el Design Tab de Divi
   * y aplica estilos directamente a tus elementos internos.
   */
  'advanced' => [
    // Tipografías (Design -> Text / Heading / etc.)
    'fonts' => [
      'title' => [
        'label' => 'Title',
        'css'   => [
          'main' => '%%order_class%% .df-feature-card__title',
        ],
        'font_size' => [
          'default' => '24px',
        ],
      ],
      'body' => [
        'label' => 'Description',
        'css'   => [
          'main' => '%%order_class%% .df-feature-card__desc',
        ],
      ],
      'button' => [
        'label' => 'Button Text',
        'css'   => [
          'main' => '%%order_class%% .df-button',
        ],
      ],
    ],

    // Botón (Design -> Button)
    'button' => [
      'button' => [
        'label' => 'Button',
        'css'   => [
          'main' => '%%order_class%% .df-button',
        ],
        'use_alignment' => true,
      ],
    ],

    // Fondo/spacing/border/shadow del contenedor
    'background' => [
      'css' => [
        'main' => '%%order_class%% .df-feature-card',
      ],
    ],
    'margin_padding' => [
      'css' => [
        'main' => '%%order_class%% .df-feature-card',
      ],
    ],

    // Borders (card + image)
    'borders' => [
      'default' => [
        'css' => [
          'main' => [
            'border_radii'  => '%%order_class%% .df-feature-card',
            'border_styles' => '%%order_class%% .df-feature-card',
          ],
        ],
      ],
      'image' => [
        'label_prefix' => 'Image',
        'css' => [
          'main' => [
            'border_radii'  => '%%order_class%% .df-feature-card__media img',
            'border_styles' => '%%order_class%% .df-feature-card__media img',
          ],
        ],
      ],
    ],

    // Box shadow (card + image)
    'box_shadow' => [
      'default' => [
        'css' => [
          'main' => '%%order_class%% .df-feature-card',
        ],
      ],
      'image' => [
        'label' => 'Image Shadow',
        'css'   => [
          'main' => '%%order_class%% .df-feature-card__media img',
        ],
      ],
    ],

    // ✅ Filters para la imagen (Design -> Filters)
    'filters' => [
      'child_filters_target' => [
        'tab_slug'    => 'advanced',
        'toggle_slug' => 'filters',
        'css' => [
          'main' => '%%order_class%% .df-feature-card__media img',
        ],
      ],
    ],
  ],

  'assets' => [
    'css' => 'style.css',
    'js'  => 'script.js',
  ],

  'view' => 'view.php',
];
