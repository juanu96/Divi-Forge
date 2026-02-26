<?php
if (!defined('ABSPATH')) exit;

if (!class_exists('ET_Builder_Module')) {
  return;
}

abstract class DF_Base_Module extends ET_Builder_Module
{

  protected static $df_definition = [];
  protected $df_def = [];

  protected $module_credits = [
    'module_uri' => '',
    'author'     => 'Divi Forge',
    'author_uri' => '',
  ];

  public function init()
  {
    $this->df_def = is_array(static::$df_definition) ? static::$df_definition : [];

    $this->name = $this->df_def['name'] ?? 'Divi Forge Module';
    $this->slug = $this->df_def['slug'] ?? sanitize_key($this->name);
    $this->type = $this->df_def['type'] ?? 'regular';

    if (!empty($this->df_def['child_slug'])) {
      $this->child_slug = sanitize_key((string) $this->df_def['child_slug']);
    }

    if (!empty($this->df_def['allowed_child_types']) && is_array($this->df_def['allowed_child_types'])) {
      $this->allowed_child_types = array_values(array_filter(array_map('sanitize_key', $this->df_def['allowed_child_types'])));
    }

    if (!empty($this->df_def['child_item_text'])) {
      $this->child_item_text = (string) $this->df_def['child_item_text'];
    }

    /**
     * ✅ FIX: Divi 4 VB sin bundle React = muestra texto rawContentProcessor.
     * Forzamos "partial" en Divi 4 para que VB use render PHP.
     * En Divi 5 (o cuando tengas bundle real) podrías usar "on".
     */
    $this->vb_support = (class_exists('DF_Divi') && DF_Divi::is_v5()) ? 'on' : 'partial';

    $this->category = $this->df_def['category'] ?? 'Divi Forge';

    // Para estilos avanzados
    $this->main_css_element = '%%order_class%%';

    $this->advanced_fields = DF_Helpers::build_advanced_fields($this->df_def);

    if (!empty($this->df_def['advanced']) && is_array($this->df_def['advanced'])) {
      $this->advanced_fields = array_replace_recursive(
        is_array($this->advanced_fields) ? $this->advanced_fields : [],
        $this->df_def['advanced']
      );
    }

    if (!empty($this->df_def['custom_css']) && is_array($this->df_def['custom_css'])) {
      $this->custom_css_fields = $this->df_def['custom_css'];
    }
  }

  public function get_fields()
  {
    $fields = $this->df_def['fields'] ?? [];
    return DF_Helpers::normalize_divi_fields(is_array($fields) ? $fields : []);
  }

  public function render($attrs, $content = null, $render_slug = null)
  {
    $render_slug = $render_slug ?: $this->slug;

    DF_Assets::enqueue_for_module($this->df_def, $render_slug);

    // En VB, algunos parent/child llegan como "[Object Object]".
    // Preferimos $this->content cuando existe para recuperar el shortcode real.
    if (
      (!is_string($content) || stripos((string) $content, '[object object]') !== false) &&
      isset($this->content) &&
      is_string($this->content) &&
      $this->content !== ''
    ) {
      $content = $this->content;
    }

    $props = is_array($this->props) ? $this->props : [];

    if (isset($this->df_def['render']) && is_callable($this->df_def['render'])) {
      $html = (string) call_user_func($this->df_def['render'], $props, $content, $this);
      return $this->df_wrap_output($html, $render_slug);
    }

    if (class_exists('ET_Builder_Element')) {
      $img_max_w = $this->df_prop('image_max_width', '');
      if ($img_max_w !== '') {
        ET_Builder_Element::set_style($render_slug, [
          'selector'    => '%%order_class%% .df-feature-card__media img',
          'declaration' => sprintf('max-width:%s;', esc_attr($img_max_w)),
        ]);
      }

      $img_radius = $this->df_prop('image_border_radius', '');
      if ($img_radius !== '') {
        ET_Builder_Element::set_style($render_slug, [
          'selector'    => '%%order_class%% .df-feature-card__media img',
          'declaration' => sprintf('border-radius:%s;', esc_attr($img_radius)),
        ]);
      }
    }


    $view = $this->df_def['view'] ?? 'view.php';

    $html = DF_Render::view($this->df_def, $view, [
      'props'   => $props,
      'content' => $content,
      'module'  => $this,
    ]);

    return $this->df_wrap_output((string) $html, $render_slug);
  }

  private function df_wrap_output(string $html, string $render_slug): string
  {
    // ✅ En Divi 4 esto existe y es lo correcto
    if (method_exists($this, '_render_module_wrapper')) {
      return $this->_render_module_wrapper($html, $render_slug);
    }

    // Fallback si cambia algo
    $order_class = class_exists('ET_Builder_Element')
      ? ET_Builder_Element::get_module_order_class($render_slug)
      : '';

    $classes = trim($order_class . ' et_pb_module ' . $this->slug . ' df-module-root');

    return sprintf('<div class="%s">%s</div>', esc_attr($classes), $html);
  }

  public function df_prop(string $key, $default = '')
  {
    return $this->props[$key] ?? $default;
  }
}
