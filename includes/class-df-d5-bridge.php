<?php
if (!defined('ABSPATH')) exit;

final class DF_D5_Bridge {

  /** Evita doble boot si por alguna razón se llama 2 veces */
  private static $booted = false;

  public static function boot(DF_Registry $registry): void {
    if (self::$booted) return;
    self::$booted = true;

    $enqueue = static function () use ($registry) {
      self::enqueue_bridge($registry);
    };

    add_action('admin_enqueue_scripts', $enqueue, 99);
    add_action('wp_enqueue_scripts', $enqueue, 99);
    add_action('init', function () use ($registry) {
      self::register_blocks($registry);
    });

    // AJAX renderer (solo lo registramos una vez)
    add_action('wp_ajax_divi_forge_render', [self::class, 'ajax_render']);
  }

  private static function build_d5_payload(DF_Registry $registry): array {
    $modules = [];

    foreach ($registry->flattened() as $def) {
      $modules[] = self::format_module_payload($def);
    }

    return [
      'version' => DF_VER,
      'ajaxUrl' => admin_url('admin-ajax.php'),
      'renderNonce' => wp_create_nonce('divi_forge_render'),
      'i18n' => [
        'loading' => __('Loading...', 'divi-forge'),
        'elements' => __('Elements', 'divi-forge'),
        'item' => __('Item', 'divi-forge'),
        'previewHttpError' => __('Preview request failed with HTTP', 'divi-forge'),
        'previewRenderError' => __('Preview render failed', 'divi-forge'),
      ],
      'modules' => $modules,
    ];
  }

  private static function enqueue_bridge(DF_Registry $registry): void {
    if (!DF_Divi::is_v5()) return;
    if (!DF_Divi::is_visual_builder_request()) return;

    wp_register_script(
      'divi-forge-d5',
      DF_URL . 'assets/d5/divi-forge-d5.js',
      ['wp-element', 'wp-hooks'],
      DF_VER,
      true
    );

    wp_localize_script('divi-forge-d5', 'DiviForgeD5', self::build_d5_payload($registry));
    wp_enqueue_script('divi-forge-d5');
  }

  private static function register_blocks(DF_Registry $registry): void {
    foreach ($registry->flattened() as $def) {
      self::register_block_for_definition($def);
    }
  }

  private static function register_block_for_definition(array $def): void {
    $slug = sanitize_key($def['slug'] ?? '');
    if (!$slug || !function_exists('register_block_type')) return;

    $block_name = self::block_name_for_slug($slug);
    if (class_exists('WP_Block_Type_Registry')) {
      $registry = WP_Block_Type_Registry::get_instance();
      if ($registry->is_registered($block_name)) {
        _doing_it_wrong(
          __METHOD__,
          sprintf('Divi Forge skipped duplicate block registration for %s.', esc_html($block_name)),
          DF_VER
        );
        return;
      }
    }

    $allowed_blocks = self::allowed_child_names($def);
    $parent_name = self::canonical_module_name((string) ($def['parent_name'] ?? ''));
    $args = [
      'api_version' => 3,
      'render_callback' => static function (array $attributes, string $content, $block, $elements = null, $default_printed_style_attrs = []) use ($slug) {
        return self::render_block(
          $slug,
          $attributes,
          $content,
          $block,
          $elements,
          is_array($default_printed_style_attrs) ? $default_printed_style_attrs : []
        );
      },
    ];

    if ($allowed_blocks) {
      $args['allowedBlocks'] = $allowed_blocks;
      $args['allowed_blocks'] = $allowed_blocks;
    }
    if ($parent_name !== '') {
      $args['parent'] = [$parent_name];
    }

    $metadata_file = trailingslashit((string) ($def['__path'] ?? '')) . 'module.json';
    $metadata_name = '';
    if (file_exists($metadata_file)) {
      $metadata = json_decode((string) file_get_contents($metadata_file), true);
      $metadata_name = is_array($metadata) ? (string) ($metadata['name'] ?? '') : '';
    }

    if (
      class_exists('\ET\Builder\Packages\ModuleLibrary\ModuleRegistration') &&
      $metadata_name === $block_name
    ) {
      \ET\Builder\Packages\ModuleLibrary\ModuleRegistration::register_module(
        dirname($metadata_file),
        $args
      );
    } else {
      register_block_type($block_name, $args);
    }

    self::register_block_aliases($def, $args, $block_name);
  }

  private static function register_block_aliases(array $def, array $args, string $canonical_name): void {
    $aliases = is_array($def['aliases'] ?? null) ? $def['aliases'] : [];
    foreach ($aliases as $alias) {
      $alias_name = self::canonical_module_name((string) $alias);
      if ($alias_name === '' || $alias_name === $canonical_name) continue;
      if (class_exists('WP_Block_Type_Registry') && WP_Block_Type_Registry::get_instance()->is_registered($alias_name)) continue;

      $alias_args = $args;
      $alias_args['supports'] = array_merge(
        is_array($alias_args['supports'] ?? null) ? $alias_args['supports'] : [],
        ['inserter' => false]
      );
      register_block_type($alias_name, $alias_args);
    }
  }

  private static function block_name_for_slug(string $slug): string {
    return 'divi-forge/' . str_replace('_', '-', sanitize_key($slug));
  }

  private static function canonical_module_name(string $name): string {
    $name = strtolower(trim($name));
    if ($name === '') return '';

    if (preg_match('#^[a-z0-9-]+/[a-z0-9-]+$#', $name)) {
      return $name;
    }

    return self::block_name_for_slug($name);
  }

  /** @return array<int,string> */
  private static function allowed_child_names(array $def): array {
    $names = [];

    foreach (($def['children'] ?? []) as $child_def) {
      if (!is_array($child_def)) continue;
      $name = self::canonical_module_name((string) ($child_def['slug'] ?? ''));
      if ($name !== '') $names[] = $name;
    }

    $configured = $def['allowed_children'] ?? ($def['allowed_child_types'] ?? []);
    if (is_array($configured)) {
      foreach ($configured as $child_name) {
        $name = self::canonical_module_name((string) $child_name);
        if ($name !== '') $names[] = $name;
      }
    }

    return array_values(array_unique($names));
  }

  private static function format_module_payload(array $def): array {
    $slug = sanitize_key($def['slug'] ?? '');
    $fields = is_array($def['fields'] ?? null) ? $def['fields'] : [];
    $attrs = [];

    foreach ($fields as $key => $f) {
      if (!is_array($f)) continue;
      $attrs[$key] = [
        'type'    => (string) ($f['type'] ?? 'text'),
        'label'   => (string) ($f['label'] ?? $key),
        'default' => $f['default'] ?? '',
        'options' => is_array($f['options'] ?? null) ? $f['options'] : [],
      ];

      foreach ([
        'description',
        'tab_slug',
        'toggle_slug',
        'range_settings',
        'allowed_units',
        'unitless',
        'dynamic_content',
        'responsive',
        'hover',
        'sticky',
        'category',
      ] as $meta_key) {
        if (array_key_exists($meta_key, $f)) {
          $attrs[$key][$meta_key] = $f[$meta_key];
        }
      }
    }

    $payload = [
      'name'     => (string) ($def['name'] ?? $slug),
      'slug'     => $slug,
      'block_name' => self::block_name_for_slug($slug),
      'category' => (string) ($def['category'] ?? 'Divi Forge'),
      'type'     => (string) ($def['type'] ?? 'regular'),
      'attrs'    => $attrs,
      'fields'   => DF_Helpers::normalize_divi_fields($fields),
      'schema_version' => max(1, absint($def['schema_version'] ?? 1)),
      'migrations' => is_array($def['migrations'] ?? null) ? array_values($def['migrations']) : [],
    ];

    $parent_slug = sanitize_key((string) ($def['parent_slug'] ?? ''));
    if ($parent_slug !== '') {
      $payload['parent_slug'] = $parent_slug;
    }

    $parent_name = self::canonical_module_name((string) ($def['parent_name'] ?? ''));
    if ($parent_name === '' && $parent_slug !== '') {
      $parent_name = self::block_name_for_slug($parent_slug);
    }
    if ($parent_name !== '') {
      $payload['parent_name'] = $parent_name;
    }

    if (!empty($def['nested_parent'])) {
      $payload['nested_parent'] = true;
    }

    foreach (['nested_elements', 'allow_all_elements', 'nestable'] as $flag) {
      if (array_key_exists($flag, $def)) {
        $payload[$flag] = (bool) $def[$flag];
      }
    }

    $payload['responsive_fields'] = !array_key_exists('responsive_fields', $def) || (bool) $def['responsive_fields'];

    $payload['nested_selector'] = (string) ($def['nested_selector'] ?? '[data-df-nested-slot]');
    $payload['nested_tag_name'] = (string) ($def['nested_tag_name'] ?? 'div');

    if (isset($def['advanced']) && is_array($def['advanced'])) {
      $payload['advanced'] = $def['advanced'];
    }

    if (is_array($def['advanced'] ?? null)) {
      $payload['advanced'] = $def['advanced'];
    }

    $child_slugs = [];
    if (!empty($def['children']) && is_array($def['children'])) {
      foreach ($def['children'] as $child_def) {
        if (!is_array($child_def)) continue;
        $child_slug = sanitize_key($child_def['slug'] ?? '');
        if ($child_slug) $child_slugs[] = $child_slug;
      }

      if ($child_slugs) {
        $payload['child_slug'] = $child_slugs[0];
        $first_child = $def['children'][0] ?? [];
        if (is_array($first_child) && !empty($first_child['child_item_text'])) {
          $payload['child_item_text'] = (string) $first_child['child_item_text'];
        }
      }
    }

    $allowed_child_names = self::allowed_child_names($def);
    if ($allowed_child_names) {
      $payload['allowed_child_types'] = $allowed_child_names;
      $payload['allowed_child_names'] = $allowed_child_names;
    }

    return $payload;
  }

  private static function find_definition(string $slug): ?array {
    return DF_Plugin::instance()->registry->get($slug);
  }

  private static function normalize_attrs(array $attrs): array {
    $out = [];

    foreach ($attrs as $key => $value) {
      if (in_array((string) $key, ['builderVersion', 'metadata'], true)) continue;
      $out[$key] = self::normalize_attr_value($value);
    }

    return $out;
  }

  private static function migrate_attributes(array $def, array $attrs): array {
    $target = max(1, absint($def['schema_version'] ?? 1));
    $current = isset($attrs['dfSchemaVersion'])
      ? absint(self::normalize_attr_value($attrs['dfSchemaVersion']))
      : 1;
    if ($current < 1) $current = 1;

    $migrations = is_array($def['migrations'] ?? null) ? $def['migrations'] : [];
    while ($current < $target) {
      $migration = null;
      foreach ($migrations as $candidate) {
        if (is_array($candidate) && absint($candidate['from'] ?? 0) === $current) {
          $migration = $candidate;
          break;
        }
      }
      if (!$migration) break;

      foreach ((array) ($migration['rename'] ?? []) as $old_key => $new_key) {
        $old_key = (string) $old_key;
        $new_key = (string) $new_key;
        if ($old_key !== '' && $new_key !== '' && array_key_exists($old_key, $attrs) && !array_key_exists($new_key, $attrs)) {
          $attrs[$new_key] = $attrs[$old_key];
        }
        unset($attrs[$old_key]);
      }
      foreach ((array) ($migration['defaults'] ?? []) as $key => $value) {
        if (!array_key_exists((string) $key, $attrs)) $attrs[(string) $key] = $value;
      }
      foreach ((array) ($migration['responsive_merge'] ?? []) as $new_key => $breakpoints) {
        $new_key = (string) $new_key;
        if ($new_key === '' || !is_array($breakpoints)) continue;

        $existing = $attrs[$new_key] ?? null;
        $responsive = is_array($existing) && is_array($existing['innerContent'] ?? null)
          ? $existing
          : ['innerContent' => []];
        if ($existing !== null && !$responsive['innerContent']) {
          $responsive['innerContent']['desktop'] = ['value' => self::normalize_attr_value($existing)];
        }
        foreach (['desktop', 'tablet', 'phone'] as $breakpoint) {
          $old_key = (string) ($breakpoints[$breakpoint] ?? '');
          if ($old_key === '' || !array_key_exists($old_key, $attrs)) continue;
          if (isset($responsive['innerContent'][$breakpoint]['value'])) continue;
          $responsive['innerContent'][$breakpoint] = [
            'value' => self::normalize_attr_value($attrs[$old_key]),
          ];
        }
        if ($responsive['innerContent']) $attrs[$new_key] = $responsive;
      }
      foreach ((array) ($migration['responsive_merge'] ?? []) as $new_key => $breakpoints) {
        if (!is_array($breakpoints)) continue;
        foreach ($breakpoints as $old_key) {
          if ((string) $old_key !== (string) $new_key) unset($attrs[(string) $old_key]);
        }
      }
      foreach ((array) ($migration['remove'] ?? []) as $key) unset($attrs[(string) $key]);

      $next = absint($migration['to'] ?? ($current + 1));
      if ($next <= $current) break;
      $current = $next;
    }

    $attrs['dfSchemaVersion'] = $target;
    return $attrs;
  }

  private static function normalize_attr_value($value) {
    if (!is_array($value)) return $value;

    $paths = [
      ['innerContent', 'desktop', 'value'],
      ['url', 'desktop', 'value'],
      ['value', 'desktop', 'value'],
      ['desktop', 'value'],
      ['value'],
    ];

    foreach ($paths as $path) {
      $node = $value;
      foreach ($path as $part) {
        if (!is_array($node) || !array_key_exists($part, $node)) {
          $node = null;
          break;
        }
        $node = $node[$part];
      }

      if ($node !== null) {
        return self::normalize_attr_value($node);
      }
    }

    foreach (['src', 'url'] as $media_key) {
      if (isset($value[$media_key]) && is_scalar($value[$media_key])) {
        return (string) $value[$media_key];
      }
    }

    return '';
  }

  private static function shortcode_content_from_block($block): string {
    if (!is_object($block) || !isset($block->parsed_block) || !is_array($block->parsed_block)) {
      return '';
    }

    return self::shortcode_content_from_parsed_block($block->parsed_block);
  }

  private static function shortcode_content_from_parsed_block(array $block): string {
    $inner_blocks = $block['innerBlocks'] ?? [];
    if (!is_array($inner_blocks) || !$inner_blocks) return '';

    $content = '';
    foreach ($inner_blocks as $inner_block) {
      if (!is_array($inner_block)) continue;

      $block_name = (string) ($inner_block['blockName'] ?? '');
      if (strpos($block_name, 'divi-forge/') !== 0) continue;

      $slug = sanitize_key(str_replace('-', '_', substr($block_name, strlen('divi-forge/'))));
      if (!$slug) continue;

      $raw_attrs = is_array($inner_block['attrs'] ?? null) ? $inner_block['attrs'] : [];
      $attrs = array_merge(
        self::default_attrs_for_definition($slug),
        self::normalize_attrs($raw_attrs)
      );
      $native_background = self::native_background_attrs($raw_attrs);
      foreach ($native_background as $background_key => $background_value) {
        if ($background_value !== '') {
          $attrs[$background_key] = $background_value;
        }
      }

      $shortcode = '[' . $slug;
      foreach ($attrs as $key => $value) {
        if (!is_scalar($value)) continue;
        $shortcode .= ' ' . sanitize_key((string) $key) . '="' . esc_attr((string) $value) . '"';
      }
      $content .= $shortcode . '][/'. $slug . ']';
    }

    return $content;
  }

  private static function default_attrs_for_definition(string $slug): array {
    $def = self::find_definition($slug);
    $fields = is_array($def['fields'] ?? null) ? $def['fields'] : [];
    $defaults = [];

    foreach ($fields as $key => $field) {
      if (!is_array($field) || !array_key_exists('default', $field)) continue;
      if (!is_scalar($field['default']) && $field['default'] !== null) continue;
      $defaults[sanitize_key((string) $key)] = $field['default'] ?? '';
    }

    return $defaults;
  }

  private static function native_background_attrs(array $raw_attrs): array {
    $background = $raw_attrs['module']['decoration']['background'] ?? null;
    if (!is_array($background)) {
      $background = $raw_attrs['background'] ?? null;
    }
    if (!is_array($background)) return [];

    $attrs = [];
    $color = self::find_background_color($background);
    $image = self::find_background_image($background);

    if ($color !== '') {
      $attrs['background_color'] = $color;
    }

    if ($image !== '') {
      $attrs['background_image'] = $image;
    }

    return $attrs;
  }

  private static function find_background_color($value): string {
    if (!is_array($value)) return '';

    foreach ($value as $key => $child) {
      $key = strtolower((string) $key);
      if (strpos($key, 'color') !== false) {
        $candidate = self::first_scalar_value($child);
        if (is_string($candidate)) {
          $candidate = trim($candidate);
          if (preg_match('/^(#[0-9a-f]{3,8}|rgba?\([^)]+\)|hsla?\([^)]+\)|var\([^)]+\)|\$variable\(.+\)\$|[a-z]+)$/i', $candidate)) {
            return $candidate;
          }
        }
      }
    }

    foreach ($value as $child) {
      $found = self::find_background_color($child);
      if ($found !== '') return $found;
    }

    return '';
  }

  private static function find_background_image($value): string {
    if (!is_array($value)) return '';

    foreach ($value as $key => $child) {
      $key = strtolower((string) $key);
      if (in_array($key, ['url', 'src', 'image', 'backgroundimage', 'background_image'], true) || strpos($key, 'backgroundimage') !== false) {
        $candidate = self::first_scalar_value($child);
        if (is_string($candidate)) {
          $candidate = trim($candidate);
          if (preg_match('#^https?://#i', $candidate) || strpos($candidate, '/') === 0) {
            return $candidate;
          }
        }
      }
    }

    foreach ($value as $child) {
      $found = self::find_background_image($child);
      if ($found !== '') return $found;
    }

    return '';
  }

  private static function saved_block_content(string $slug, int $post_id): string {
    if ($post_id <= 0 || !function_exists('parse_blocks')) return '';

    $post = get_post($post_id);
    if (!$post || !isset($post->post_content)) return '';

    $target = self::block_name_for_slug($slug);
    $blocks = parse_blocks((string) $post->post_content);

    return self::find_saved_block_content($blocks, $target);
  }

  private static function find_saved_block_content(array $blocks, string $target): string {
    foreach ($blocks as $block) {
      if (!is_array($block)) continue;

      if (($block['blockName'] ?? '') === $target) {
        return self::shortcode_content_from_parsed_block($block);
      }

      $inner_blocks = $block['innerBlocks'] ?? [];
      if (!is_array($inner_blocks) || !$inner_blocks) continue;

      $content = self::find_saved_block_content($inner_blocks, $target);
      if ($content !== '') return $content;
    }

    return '';
  }

  public static function render_block(
    string $slug,
    array $attributes,
    string $content = '',
    $block = null,
    $elements = null,
    array $default_printed_style_attrs = []
  ): string {
    $slug = sanitize_key($slug);
    $def = self::find_definition($slug);
    if (!$def) return '';

    $attributes = self::migrate_attributes($def, $attributes);
    $attrs = self::normalize_attrs($attributes);
    DF_Assets::enqueue_for_module($def, $slug);

    if (empty($def['nested_elements'])) {
      $child_content = self::shortcode_content_from_block($block);
      if ($child_content !== '') {
        $content = $child_content;
      }
    }

    $html = self::render_definition($def, $attrs, $content, $attributes);

    return self::render_divi_module(
      $slug,
      $def,
      $attributes,
      $html,
      $block,
      $elements,
      $default_printed_style_attrs
    );
  }

  private static function render_divi_module(
    string $slug,
    array $def,
    array $attrs,
    string $html,
    $block = null,
    $elements = null,
    array $default_printed_style_attrs = []
  ): string {
    if (!class_exists('\ET\Builder\Packages\Module\Module') || !is_object($block) || !isset($block->parsed_block) || !is_array($block->parsed_block)) {
      return $html;
    }

    $parsed = $block->parsed_block;
    $order_selector = self::module_order_selector($slug, $parsed);
    $module_inner = '<div class="et_pb_module_inner">' . $html . '</div>';
    $native_sizing_style = self::native_sizing_inline_style($attrs);
    $responsive_sizing_styles = self::native_sizing_responsive_styles(
      $slug,
      $attrs,
      $parsed['orderIndex'] ?? 0,
      $order_selector
    );
    if ($responsive_sizing_styles !== '') {
      $module_inner = $responsive_sizing_styles . $module_inner;
    }
    $fallback_styles = self::font_fallback_styles(
      $slug,
      $def,
      $attrs,
      $parsed['orderIndex'] ?? 0,
      $default_printed_style_attrs,
      $order_selector
    );
    $button_fallback_styles = self::button_fallback_styles(
      $slug,
      $def,
      $attrs,
      $parsed['orderIndex'] ?? 0,
      $default_printed_style_attrs,
      $order_selector
    );
    if (is_object($elements) && method_exists($elements, 'style_components')) {
      $styles = '';
      // Advanced font/button attrs use the scoped fallbacks below. Asking Divi
      // to print them again can produce bare :hover rules in Theme Builder CSS.
      foreach (['module'] as $attr_name) {
        $styles .= (string) $elements->style_components(['attrName' => $attr_name]);
      }
      $module_inner = $styles . $fallback_styles . $button_fallback_styles . $module_inner;
    } elseif ($fallback_styles !== '' || $button_fallback_styles !== '') {
      $module_inner = $fallback_styles . $button_fallback_styles . $module_inner;
    }

    $module_args = [
      'orderIndex'      => $parsed['orderIndex'] ?? 0,
      'storeInstance'   => $parsed['storeInstance'] ?? null,
      'attrs'           => $attrs,
      'elements'        => $elements,
      'id'              => $parsed['id'] ?? '',
      'moduleClassName' => 'et_pb_' . $slug,
      'name'            => is_object($block->block_type ?? null) ? $block->block_type->name : self::block_name_for_slug($slug),
      'moduleCategory'  => (string) ($def['category'] ?? 'Divi Forge'),
      'defaultPrintedStyleAttrs' => $default_printed_style_attrs,
      'htmlAttrs'       => $native_sizing_style !== '' ? ['style' => $native_sizing_style] : [],
      'children'        => $module_inner,
    ];

    if (is_object($elements)) {
      $module_args['classnamesFunction'] = static function (array $args): void {
        self::module_classnames($args);
      };
      $module_args['stylesComponent'] = static function (array $args) use ($def): void {
        self::module_styles($def, $args);
      };
      $module_args['scriptDataComponent'] = static function (array $args): void {
        self::module_script_data($args);
      };
    }

    return (string) \ET\Builder\Packages\Module\Module::render($module_args);
  }

  private static function native_sizing_inline_style(array $attrs): string {
    $sizing = $attrs['module']['decoration']['sizing']['desktop']['value'] ?? null;
    if (!is_array($sizing)) return '';

    return implode(';', self::native_sizing_declarations($sizing));
  }

  private static function native_sizing_responsive_styles(
    string $slug,
    array $attrs,
    $order_index,
    string $order_selector = ''
  ): string {
    $sizing_by_device = $attrs['module']['decoration']['sizing'] ?? null;
    if (!is_array($sizing_by_device)) return '';

    $breakpoints = [
      'tabletWide' => '1280px',
      'tablet' => '980px',
      'phoneWide' => '767px',
      'phone' => '479px',
    ];
    $selector = $order_selector !== ''
      ? $order_selector
      : '.et_pb_' . sanitize_html_class($slug) . '_' . absint($order_index);
    $css = '';

    foreach ($breakpoints as $device => $max_width) {
      $sizing = $sizing_by_device[$device]['value'] ?? null;
      if (!is_array($sizing)) continue;
      $declarations = self::native_sizing_declarations($sizing);
      if (!$declarations) continue;
      $css .= '@media(max-width:' . $max_width . '){' . $selector . '{' . implode(';', $declarations) . '}}';
    }

    return $css !== ''
      ? '<style class="divi-forge-sizing-fallback">' . $css . '</style>'
      : '';
  }

  private static function native_sizing_declarations(array $sizing): array {

    $property_map = [
      'width' => 'width',
      'minWidth' => 'min-width',
      'maxWidth' => 'max-width',
      'height' => 'height',
      'minHeight' => 'min-height',
      'maxHeight' => 'max-height',
      'aspectRatio' => 'aspect-ratio',
      'flexBasis' => 'flex-basis',
      'flexGrow' => 'flex-grow',
      'flexShrink' => 'flex-shrink',
    ];

    $declarations = [];
    if (
      !isset($sizing['width']) &&
      isset($sizing['maxWidth']) &&
      is_scalar($sizing['maxWidth']) &&
      trim((string) $sizing['maxWidth']) !== ''
    ) {
      $declarations[] = 'width:100%';
    }
    foreach ($property_map as $attr_key => $property) {
      if (!isset($sizing[$attr_key]) || !is_scalar($sizing[$attr_key])) continue;
      $value = trim((string) $sizing[$attr_key]);
      if ($value === '' || !preg_match('/^[a-zA-Z0-9.%()\/\s-]+$/', $value)) continue;
      $declarations[] = $property . ':' . $value;
    }

    $alignment = isset($sizing['alignSelf']) && is_scalar($sizing['alignSelf'])
      ? trim((string) $sizing['alignSelf'])
      : '';
    $alignment_map = [
      'start' => 'flex-start',
      'center' => 'center',
      'end' => 'flex-end',
      'stretch' => 'stretch',
    ];
    if (isset($alignment_map[$alignment])) {
      $declarations[] = 'align-self:' . $alignment_map[$alignment];
      if ($alignment === 'center') {
        $declarations[] = 'margin-left:auto';
        $declarations[] = 'margin-right:auto';
      } elseif ($alignment === 'start') {
        $declarations[] = 'margin-right:auto';
      } elseif ($alignment === 'end') {
        $declarations[] = 'margin-left:auto';
      }
    }

    return $declarations;
  }

  private static function module_styles(array $def, array $args): void {
    if (!class_exists('\ET\Builder\FrontEnd\Module\Style')) return;

    $elements = $args['elements'] ?? null;
    if (!is_object($elements) || !method_exists($elements, 'style')) return;

    $styles = [];
    $default_printed_style_attrs = is_array($args['defaultPrintedStyleAttrs'] ?? null)
      ? $args['defaultPrintedStyleAttrs']
      : [];
    // Fonts and buttons are emitted by font_fallback_styles() and
    // button_fallback_styles() with their concrete module selectors.
    foreach (['module'] as $attr_name) {
      $style_args = [
        'attrName' => $attr_name,
        'styleProps' => [
          'defaultPrintedStyleAttrs' => $default_printed_style_attrs[$attr_name]['decoration'] ?? [],
        ],
      ];

      if ($attr_name === 'module') {
        $style_args['styleProps']['disabledOn'] = [
          'disabledModuleVisibility' => $args['settings']['disabledModuleVisibility'] ?? null,
        ];
      }

      $styles[] = $elements->style($style_args);
    }

    \ET\Builder\FrontEnd\Module\Style::add([
      'id'            => $args['id'] ?? '',
      'name'          => $args['name'] ?? '',
      'orderIndex'    => $args['orderIndex'] ?? 0,
      'storeInstance' => $args['storeInstance'] ?? null,
      'styles'        => $styles,
    ]);
  }

  private static function module_script_data(array $args): void {
    $elements = $args['elements'] ?? null;
    if (is_object($elements) && method_exists($elements, 'script_data')) {
      $elements->script_data(['attrName' => 'module']);
    }
  }

  private static function module_classnames(array $args): void {
    if (!class_exists('\ET\Builder\Packages\Module\Options\Element\ElementClassnames')) return;

    $classnames_instance = $args['classnamesInstance'] ?? null;
    if (!is_object($classnames_instance) || !method_exists($classnames_instance, 'add')) return;

    $attrs = $args['attrs'] ?? [];
    $classnames_instance->add(
      \ET\Builder\Packages\Module\Options\Element\ElementClassnames::classnames([
        'attrs' => $attrs['module']['decoration'] ?? [],
      ])
    );
  }

  private static function font_fallback_styles(
    string $slug,
    array $def,
    array $attrs,
    $order_index = null,
    array $default_printed_style_attrs = [],
    string $order_selector = ''
  ): string {
    $fonts = is_array($def['advanced']['fonts'] ?? null) ? $def['advanced']['fonts'] : [];
    if (!$fonts) return '';

    $css = '';
    $font_faces = [];
    foreach ($fonts as $key => $font_def) {
      if (!is_array($font_def) || empty($font_def['css'])) continue;

      $attr_name = self::camelize((string) $key);
      $default_font_attrs = $default_printed_style_attrs[$attr_name]['decoration']['font'] ?? [];
      $saved_font_attrs = $attrs[$attr_name]['decoration']['font'] ?? [];
      $font_attrs = array_replace_recursive(
        is_array($default_font_attrs) ? $default_font_attrs : [],
        is_array($saved_font_attrs) ? $saved_font_attrs : []
      );
      if (!is_array($font_attrs)) continue;

      $font_face = self::custom_font_face_declaration($font_attrs);
      if ($font_face !== '') {
        $font_faces[$font_face] = $font_face;
      }

      $selector = self::font_selector_for_definition($slug, $font_def, $order_index, $order_selector);
      if ($selector === '') continue;

      $font_style_class = '\\ET\\Builder\\Packages\\Module\\Options\\Font\\FontStyle';
      if (class_exists($font_style_class) && method_exists($font_style_class, 'style')) {
        $selectors = self::responsive_state_selectors($selector);
        $css .= (string) $font_style_class::style([
          'selector' => $selector,
          'selectors' => $selectors,
          'attr' => $font_attrs,
          'defaultPrintedStyleAttr' => is_array($default_font_attrs) ? $default_font_attrs : [],
          'important' => true,
          'orderClass' => $order_selector,
          'returnType' => 'string',
          'asStyle' => true,
        ]);
      } else {
        $declarations = self::font_declarations($font_attrs);
        if ($declarations !== '') $css .= $selector . '{' . $declarations . '}';
      }
    }

    $css = implode('', $font_faces) . $css;
    if ($css === '') return '';
    return '<style class="divi-forge-font-fallback">' . $css . '</style>';
  }

  private static function button_fallback_styles(
    string $slug,
    array $def,
    array $attrs,
    $order_index = null,
    array $default_printed_style_attrs = [],
    string $order_selector = ''
  ): string {
    $buttons = is_array($def['advanced']['button'] ?? null) ? $def['advanced']['button'] : [];
    if (!$buttons) return '';

    $style_class = '\\ET\\Builder\\Packages\\Module\\Options\\Element\\ElementStyle';
    if (!class_exists($style_class) || !method_exists($style_class, 'style')) return '';

    $styles = '';
    $font_faces = [];

    foreach ($buttons as $key => $button_def) {
      if (!is_array($button_def) || empty($button_def['css'])) continue;

      $attr_name = self::camelize((string) $key);
      $default_decoration = $default_printed_style_attrs[$attr_name]['decoration'] ?? [];
      $saved_decoration = $attrs[$attr_name]['decoration'] ?? [];
      $decoration = array_replace_recursive(
        is_array($default_decoration) ? $default_decoration : [],
        is_array($saved_decoration) ? $saved_decoration : []
      );
      if (!is_array($decoration) || !$decoration) continue;

      $selector = self::button_selector_for_definition($slug, $button_def, $order_index, $order_selector);
      if ($selector === '') continue;

      $font_attrs = $decoration['font'] ?? null;
      if (is_array($font_attrs)) {
        $font_face = self::custom_font_face_declaration($font_attrs);
        if ($font_face !== '') $font_faces[$font_face] = $font_face;
      }

      $styles .= (string) $style_class::style([
        'selector' => $selector,
        'attrs' => $decoration,
        'defaultPrintedStyleAttrs' => is_array($default_decoration) ? $default_decoration : [],
        'type' => 'button',
        'orderClass' => $order_selector,
        'font' => ['important' => true],
        'background' => ['important' => true],
        'border' => ['important' => true],
        'boxShadow' => ['important' => true],
        'spacing' => ['important' => true],
        'sizing' => ['important' => true],
        'button' => ['important' => true],
        'returnType' => 'string',
        'asStyle' => true,
      ]);
    }

    $css = implode('', $font_faces) . $styles;
    if ($css === '') return '';

    return '<style class="divi-forge-button-fallback">' . $css . '</style>';
  }

  private static function custom_font_face_declaration(array $font_attrs): string {
    $family = self::font_family_from_attrs($font_attrs);
    if ($family === '') return '';

    $font_file = self::find_uploaded_font_file($family);
    if (!$font_file) return '';

    $weight = self::find_nested_scalar($font_attrs, 'fontWeight');
    if ($weight === null || trim($weight) === '') {
      $weight = self::find_nested_scalar($font_attrs, 'font_weight');
    }
    $weight = $weight !== null && preg_match('/^[1-9]00$/', trim((string) $weight)) ? trim((string) $weight) : '400';

    $format = self::font_format_for_extension((string) pathinfo($font_file['path'], PATHINFO_EXTENSION));
    $source = 'url("' . esc_url_raw((string) $font_file['url']) . '")';
    if ($format !== '') {
      $source .= ' format("' . $format . '")';
    }

    return '@font-face{font-family:"' . esc_attr($family) . '";font-display:swap;src:' . $source . ';font-weight:' . $weight . ';font-style:normal;}';
  }

  private static function first_font_family(string $value): string {
    $value = trim($value);
    if ($value === '') return '';

    if (strpos($value, '|') !== false) {
      $value = (string) explode('|', $value, 2)[0];
    }

    $parts = explode(',', $value);
    $family = trim((string) ($parts[0] ?? ''));
    $family = trim($family, " \t\n\r\0\x0B\"'");

    if (preg_match('/^\d/', $family)) return '';

    return preg_match('/^[a-zA-Z0-9 _-]+$/', $family) ? $family : '';
  }

  private static function find_uploaded_font_file(string $family): ?array {
    if (!function_exists('wp_upload_dir')) return null;

    $uploads = wp_upload_dir();
    $base_dir = isset($uploads['basedir']) ? (string) $uploads['basedir'] : '';
    $base_url = isset($uploads['baseurl']) ? (string) $uploads['baseurl'] : '';
    if ($base_dir === '' || $base_url === '') return null;

    $target = self::normalize_font_key($family);
    if ($target === '') return null;

    $dirs = [
      'et-fonts',
      'fonts',
    ];
    $extensions = [
      'woff2',
      'woff',
      'ttf',
      'otf',
      'eot',
    ];

    foreach ($dirs as $dir) {
      foreach ($extensions as $extension) {
        $pattern = trailingslashit($base_dir) . $dir . '/*.' . $extension;
        $files = glob($pattern);
        if (!$files) continue;

        foreach ($files as $path) {
          if (!is_string($path) || !is_file($path)) continue;
          $name = (string) pathinfo($path, PATHINFO_FILENAME);
          if (self::normalize_font_key($name) !== $target) continue;

          return [
            'path' => $path,
            'url' => trailingslashit($base_url) . $dir . '/' . rawurlencode((string) basename($path)),
          ];
        }
      }
    }

    return null;
  }

  private static function normalize_font_key(string $value): string {
    $value = strtolower($value);
    return preg_replace('/[^a-z0-9]+/', '', $value) ?: '';
  }

  private static function font_format_for_extension(string $extension): string {
    $extension = strtolower($extension);
    if ($extension === 'ttf') return 'truetype';
    if ($extension === 'otf') return 'opentype';
    if ($extension === 'woff' || $extension === 'woff2' || $extension === 'eot') return $extension;
    return '';
  }

  private static function module_order_selector(string $slug, array $parsed): string {
    $utils_class = '\\ET\\Builder\\Packages\\ModuleUtils\\ModuleUtils';
    $module_id = isset($parsed['id']) ? (string) $parsed['id'] : '';

    if ($module_id !== '' && class_exists($utils_class) && method_exists($utils_class, 'get_module_order_class_name')) {
      $order_class = (string) $utils_class::get_module_order_class_name(
        $module_id,
        $parsed['storeInstance'] ?? null
      );
      $order_class = sanitize_html_class(ltrim($order_class, '.'));
      if ($order_class !== '') return '.' . $order_class;
    }

    return '.et_pb_' . sanitize_html_class($slug) . '_' . absint($parsed['orderIndex'] ?? 0);
  }

  private static function responsive_state_selectors(string $selector): array {
    $hover_selector = implode(', ', array_map(
      static function (string $item): string {
        return trim($item) . ':hover';
      },
      array_filter(array_map('trim', explode(',', $selector)))
    ));

    $states = ['value' => $selector];
    if ($hover_selector !== '') $states['hover'] = $hover_selector;

    return [
      'desktop' => $states,
      'tablet' => $states,
      'phone' => $states,
    ];
  }

  private static function font_selector_for_definition(
    string $slug,
    array $font_def,
    $order_index = null,
    string $order_selector = ''
  ): string {
    $selector = '';
    $css = $font_def['css'] ?? [];
    if (is_array($css) && is_string($css['main'] ?? null)) {
      $selector = $css['main'];
    } elseif (is_array($css) && is_array($css['main'] ?? null)) {
      $selector = (string) ($css['main']['font'] ?? ($css['main']['main'] ?? ''));
    }

    $order_class = $order_selector !== '' ? $order_selector : '.et_pb_' . sanitize_html_class($slug);
    if ($order_selector === '' && $order_index !== null && is_numeric($order_index)) {
      $order_class .= '_' . absint($order_index);
    }

    $selector = str_replace('%%order_class%%', $order_class, $selector);
    return trim($selector);
  }

  private static function button_selector_for_definition(
    string $slug,
    array $button_def,
    $order_index = null,
    string $order_selector = ''
  ): string {
    $selector = '';
    $css = $button_def['css'] ?? [];
    if (is_array($css) && is_string($css['main'] ?? null)) {
      $selector = $css['main'];
    } elseif (is_array($css) && is_array($css['main'] ?? null)) {
      $selector = (string) ($css['main']['button'] ?? ($css['main']['main'] ?? ''));
    }

    $order_class = $order_selector !== '' ? $order_selector : '.et_pb_' . sanitize_html_class($slug);
    if ($order_selector === '' && $order_index !== null && is_numeric($order_index)) {
      $order_class .= '_' . absint($order_index);
    }

    return trim(str_replace('%%order_class%%', $order_class, $selector));
  }

  private static function font_declarations(array $font_attrs): string {
    $map = [
      'fontWeight' => 'font-weight',
      'font_weight' => 'font-weight',
      'weight' => 'font-weight',
      'size' => 'font-size',
      'fontSize' => 'font-size',
      'font_size' => 'font-size',
      'color' => 'color',
      'lineHeight' => 'line-height',
      'line_height' => 'line-height',
      'letterSpacing' => 'letter-spacing',
      'letter_spacing' => 'letter-spacing',
      'textAlign' => 'text-align',
      'text_align' => 'text-align',
      'textTransform' => 'text-transform',
      'text_transform' => 'text-transform',
      'fontStyle' => 'font-style',
      'font_style' => 'font-style',
    ];

    $declarations = self::font_family_declaration($font_attrs);
    foreach ($map as $key => $property) {
      $value = self::find_nested_scalar($font_attrs, $key);
      if ($value === null || $value === '') continue;
      $value = self::normalize_css_value($property, (string) $value);
      if ($value === '') continue;
      $declarations .= $property . ':' . $value . '!important;';
    }

    return $declarations;
  }

  private static function font_family_declaration(array $font_attrs): string {
    $family = self::font_family_from_attrs($font_attrs);
    if ($family === '') return '';

    $value = preg_match('/\s/', $family)
      ? '"' . addcslashes($family, '"\\') . '", Helvetica, Arial, sans-serif'
      : $family;

    return 'font-family:' . $value . '!important;';
  }

  private static function font_family_from_attrs(array $font_attrs): string {
    foreach (['fontFamily', 'font_family', 'font-family', 'family'] as $key) {
      $value = self::find_nested_scalar($font_attrs, $key);
      if ($value === null || trim((string) $value) === '') continue;

      $family = self::first_font_family((string) $value);
      if ($family !== '') return $family;
    }

    $legacy = self::find_nested_scalar($font_attrs, 'font');
    if ($legacy !== null && strpos((string) $legacy, '|') !== false) {
      return self::first_font_family((string) $legacy);
    }

    return '';
  }

  private static function find_nested_scalar($value, string $target_key): ?string {
    if (!is_array($value)) return null;

    foreach ($value as $key => $child) {
      if ((string) $key === $target_key) {
        if (is_scalar($child)) return (string) $child;
        $nested = self::first_scalar_value($child);
        if ($nested !== null) return $nested;
      }

      if (is_array($child)) {
        $found = self::find_nested_scalar($child, $target_key);
        if ($found !== null) return $found;
      }
    }

    return null;
  }

  private static function first_scalar_value($value): ?string {
    if (is_scalar($value)) return (string) $value;
    if (!is_array($value)) return null;

    foreach ($value as $child) {
      $found = self::first_scalar_value($child);
      if ($found !== null) return $found;
    }

    return null;
  }

  private static function normalize_css_value(string $property, string $value): string {
    $value = trim($value);
    if ($value === '') return '';

    if ($property === 'font-family') {
      if (strpos($value, '|') !== false) {
        $family = self::first_font_family($value);
        return $family !== '' ? '"' . addcslashes($family, '"\\') . '", Helvetica, Arial, sans-serif' : '';
      }

      if (preg_match('/^[a-zA-Z0-9 ,"\'_-]+$/', $value)) {
        return $value;
      }

      $family = self::first_font_family($value);
      return $family !== '' ? '"' . addcslashes($family, '"\\') . '", Helvetica, Arial, sans-serif' : '';
    }

    if (in_array($property, ['font-size', 'line-height', 'letter-spacing'], true) && is_numeric($value)) {
      return $property === 'line-height' ? $value : $value . 'px';
    }

    return preg_match('/^[#a-zA-Z0-9.,%()\/\s-]+$/', $value) ? $value : '';
  }

  private static function style_attr_names_for_definition(array $def): array {
    $names = ['module'];
    $fonts = is_array($def['advanced']['fonts'] ?? null) ? $def['advanced']['fonts'] : [];
    $buttons = is_array($def['advanced']['button'] ?? null) ? $def['advanced']['button'] : [];

    foreach ($fonts as $key => $font_def) {
      if (!is_array($font_def) || empty($font_def['css'])) continue;

      $attr_name = self::camelize((string) $key);
      if ($attr_name !== '' && !in_array($attr_name, $names, true)) {
        $names[] = $attr_name;
      }
    }

    foreach ($buttons as $key => $button_def) {
      if (!is_array($button_def) || empty($button_def['css'])) continue;

      $attr_name = self::camelize((string) $key);
      if ($attr_name !== '' && !in_array($attr_name, $names, true)) {
        $names[] = $attr_name;
      }
    }

    return $names;
  }

  private static function camelize(string $value): string {
    $value = preg_replace_callback('/[^a-zA-Z0-9]+(.)/', static function (array $matches): string {
      return strtoupper((string) $matches[1]);
    }, $value);

    $value = (string) $value;
    return lcfirst($value);
  }

  private static function render_definition(array $def, array $attrs, ?string $content, array $raw_attrs = []): string {
    if (isset($def['render']) && is_callable($def['render'])) {
      return (string) call_user_func($def['render'], $attrs, $content, null);
    }

    $view = $def['view'] ?? 'view.php';
    $field_states = [];
    foreach (($def['fields'] ?? []) as $field_key => $field_def) {
      if (!is_array($field_def)) continue;
      $field_states[(string) $field_key] = self::field_state_values(
        $raw_attrs[(string) $field_key] ?? null,
        $field_def['default'] ?? ''
      );
    }

    $module = new class($attrs, $field_states) {
      public $props = [];
      private $field_states = [];
      public function __construct($props, $field_states){
        $this->props = is_array($props) ? $props : [];
        $this->field_states = is_array($field_states) ? $field_states : [];
      }
      public function df_prop(string $key, $default=''){ return $this->props[$key] ?? $default; }
      public function df_prop_responsive(string $key, $default=''): array {
        $states = $this->field_states[$key] ?? [];
        return [
          'desktop' => $states['desktop']['value'] ?? $default,
          'tablet' => $states['tablet']['value'] ?? ($states['desktop']['value'] ?? $default),
          'phone' => $states['phone']['value'] ?? ($states['tablet']['value'] ?? ($states['desktop']['value'] ?? $default)),
        ];
      }
      public function df_prop_state(string $key, string $breakpoint='desktop', string $state='value', $default='') {
        return $this->field_states[$key][$breakpoint][$state] ?? $default;
      }
    };

    return (string) DF_Render::view($def, $view, [
      'props'   => $attrs,
      'content' => $content,
      'module'  => $module,
    ]);
  }

  private static function field_state_values($raw_value, $default): array {
    $source = is_array($raw_value) && is_array($raw_value['innerContent'] ?? null)
      ? $raw_value['innerContent']
      : (is_array($raw_value) ? $raw_value : []);
    $states = [];

    foreach (['desktop', 'tablet', 'phone'] as $breakpoint) {
      $breakpoint_value = $source[$breakpoint] ?? null;
      if (!is_array($breakpoint_value)) continue;

      foreach (['value', 'hover', 'sticky'] as $state) {
        if (!array_key_exists($state, $breakpoint_value)) continue;
        $states[$breakpoint][$state] = self::normalize_attr_value($breakpoint_value[$state]);
      }
    }

    if (!isset($states['desktop']['value'])) {
      $states['desktop']['value'] = self::normalize_attr_value($raw_value);
      if ($states['desktop']['value'] === '') $states['desktop']['value'] = $default;
    }

    return $states;
  }

  /**
   * AJAX endpoint: devuelve HTML renderizado usando view.php (shared renderer)
   */
  public static function ajax_render(): void {
    if (!current_user_can('edit_posts')) {
      wp_send_json_error(['message' => __('Insufficient permissions', 'divi-forge')], 403);
    }
    check_ajax_referer('divi_forge_render', 'nonce');

    $slug = isset($_POST['slug']) ? sanitize_key(wp_unslash($_POST['slug'])) : '';
    if (!$slug) wp_send_json_error(['message' => __('Missing slug', 'divi-forge')], 400);

    // attrs puede venir como array (FormData attrs[key]) o como JSON string
    $attrs = $_POST['attrs'] ?? [];
    if (is_string($attrs)) {
      $decoded = json_decode(wp_unslash($attrs), true);
      if (is_array($decoded)) $attrs = $decoded;
    }
    if (!is_array($attrs)) $attrs = [];
    $raw_attrs = isset($_POST['raw_attrs']) ? json_decode(wp_unslash((string) $_POST['raw_attrs']), true) : [];
    if (!is_array($raw_attrs)) $raw_attrs = [];

    $content = isset($_POST['content']) ? wp_unslash((string) $_POST['content']) : null;

    $def = self::find_definition($slug);
    if (!$def) wp_send_json_error(['message' => __('Unknown module', 'divi-forge')], 404);

    $raw_attrs = self::migrate_attributes($def, $raw_attrs ?: $attrs);
    $attrs = array_merge(self::normalize_attrs($raw_attrs), self::normalize_attrs($attrs));

    if (
      ($content === null || $content === '')
      && empty($def['nested_elements'])
      && !empty($def['children'])
    ) {
      $post_id = isset($_POST['post_id']) ? absint($_POST['post_id']) : 0;
      $saved_content = self::saved_block_content($slug, $post_id);
      if ($saved_content !== '') {
        $content = $saved_content;
      }
    }

    // Encolar assets del módulo (FE) si existen
    DF_Assets::enqueue_for_module($def, $slug);

    $html = self::render_definition($def, $attrs, $content, $raw_attrs ?: $attrs);

    wp_send_json_success(['html' => (string) $html]);
  }
}
