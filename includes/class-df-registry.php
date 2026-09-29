<?php
if (!defined('ABSPATH')) exit;

final class DF_Registry {
  /** @var array<string,array> */
  private $defs = [];

  /** @var array<string,array> */
  private $indexed_defs = [];

  /** @var array<int,string> */
  private $errors = [];

  public function register_definition(array $def): void {
    $slug = isset($def['slug']) ? sanitize_key($def['slug']) : '';
    if (!$slug) return;

    $def['slug'] = $slug;
    $this->defs[$slug] = $def;
    $this->index_definition($def);
  }

  /** @return array<string,array> */
  public function all(): array {
    return $this->defs;
  }

  /**
   * Every custom definition, including recursively declared child modules.
   * Child definitions include parent_slug, parent_name, depth and inherited path.
   *
   * @return array<string,array>
   */
  public function flattened(): array {
    return $this->indexed_defs;
  }

  public function get(string $slug): ?array {
    $slug = sanitize_key($slug);
    return $this->indexed_defs[$slug] ?? null;
  }

  /** @return array<int,string> */
  public function validation_errors(): array {
    return array_values(array_unique($this->errors));
  }

  /**
   * Validate the declarative module graph after every module has been loaded.
   *
   * @return array{errors:array<int,string>,warnings:array<int,string>}
   */
  public function validate(): array {
    $errors = $this->validation_errors();
    $warnings = [];
    $graph = [];
    $public_names = [];

    foreach ($this->indexed_defs as $slug => $def) {
      $block_name = self::block_name_for_slug($slug);
      foreach (array_merge([$block_name], (array) ($def['aliases'] ?? [])) as $public_name) {
        $public_name = self::canonical_module_name((string) $public_name);
        if ($public_name === '') {
          $errors[] = sprintf('Module %s contains an invalid alias.', $slug);
          continue;
        }
        if (isset($public_names[$public_name]) && $public_names[$public_name] !== $slug) {
          $errors[] = sprintf('Public block name %s is used by both %s and %s.', $public_name, $public_names[$public_name], $slug);
        }
        $public_names[$public_name] = $slug;
      }

      $schema_version = max(1, absint($def['schema_version'] ?? 1));
      if ($schema_version > 1) {
        $migration_version = 1;
        $migrations = is_array($def['migrations'] ?? null) ? $def['migrations'] : [];
        while ($migration_version < $schema_version) {
          $migration = null;
          foreach ($migrations as $candidate) {
            if (is_array($candidate) && absint($candidate['from'] ?? 0) === $migration_version) {
              $migration = $candidate;
              break;
            }
          }
          if (!$migration) {
            $errors[] = sprintf('Module %s has no migration from schema version %d.', $slug, $migration_version);
            break;
          }
          $next_version = absint($migration['to'] ?? 0);
          if ($next_version <= $migration_version || $next_version > $schema_version) {
            $errors[] = sprintf('Module %s has an invalid migration from %d to %d.', $slug, $migration_version, $next_version);
            break;
          }
          $migration_version = $next_version;
        }
      }

      $graph[$block_name] = [];
      $allowed = $def['allowed_children'] ?? ($def['allowed_child_types'] ?? []);
      if (!is_array($allowed)) {
        $errors[] = sprintf('Module %s must declare allowed_children as an array.', $slug);
        $allowed = [];
      }

      foreach (($def['children'] ?? []) as $child_def) {
        if (!is_array($child_def)) continue;
        $child_slug = sanitize_key((string) ($child_def['slug'] ?? ''));
        if ($child_slug !== '') $allowed[] = $child_slug;
      }

      foreach ($allowed as $child) {
        $child_name = self::canonical_module_name((string) $child);
        if ($child_name === '') {
          $errors[] = sprintf('Module %s contains an invalid child name.', $slug);
          continue;
        }
        $graph[$block_name][] = $child_name;

        if (strpos($child_name, 'divi-forge/') === 0) {
          $child_slug = sanitize_key(str_replace('-', '_', substr($child_name, strlen('divi-forge/'))));
          if (!isset($this->indexed_defs[$child_slug])) {
            $errors[] = sprintf('Module %s references unknown custom child %s.', $slug, $child_name);
          }
        }
      }

      if (!empty($def['nested_elements'])) {
        $view = trailingslashit((string) ($def['__path'] ?? '')) . (string) ($def['view'] ?? 'view.php');
        $selector = (string) ($def['nested_selector'] ?? '[data-df-nested-slot]');
        if (!is_file($view)) {
          $errors[] = sprintf('Nested module %s is missing its view file.', $slug);
        } elseif ($selector === '[data-df-nested-slot]' && strpos((string) file_get_contents($view), 'data-df-nested-slot') === false) {
          $errors[] = sprintf('Nested module %s view must contain data-df-nested-slot.', $slug);
        }

        if (!$allowed && empty($def['allow_all_elements'])) {
          $warnings[] = sprintf('Nested module %s has no allowed children.', $slug);
        }
      }

      if (($def['depth'] ?? 0) === 0) {
        $metadata_file = trailingslashit((string) ($def['__path'] ?? '')) . 'module.json';
        if (!is_file($metadata_file)) {
          $warnings[] = sprintf('Module %s has no module.json metadata file.', $slug);
          continue;
        }

        $metadata = json_decode((string) file_get_contents($metadata_file), true);
        if (!is_array($metadata)) {
          $errors[] = sprintf('Module %s has invalid module.json JSON.', $slug);
        } else {
          $expected_metadata = self::metadata_for_definition($def, $metadata);
          foreach (['name', 'd4Shortcode', 'moduleClassName', 'moduleOrderClassName', 'childrenName', 'childModuleName', 'childModuleTitle', 'allowAllElements', 'nestable'] as $key) {
            if (array_key_exists($key, $expected_metadata) && ($metadata[$key] ?? null) !== $expected_metadata[$key]) {
              $errors[] = sprintf('Module %s module.json %s is out of sync.', $slug, $key);
            }
          }
        }
      }

      if (class_exists('WP_Block_Type_Registry') && function_exists('did_action') && did_action('init')) {
        $registered = WP_Block_Type_Registry::get_instance()->get_registered($block_name);
        if (!$registered) {
          $errors[] = sprintf('WordPress did not register block %s.', $block_name);
        } else {
          $expected_children = array_values(array_unique(array_map([self::class, 'canonical_module_name'], $allowed)));
          $registered_children = is_array($registered->allowed_blocks ?? null) ? $registered->allowed_blocks : [];
          foreach ($expected_children as $expected_child) {
            $child_exists = WP_Block_Type_Registry::get_instance()->is_registered($expected_child);
            if (
              !$child_exists
              && strpos($expected_child, 'divi/') === 0
              && class_exists('\ET\Builder\Packages\ModuleLibrary\ModuleRegistration')
            ) {
              $child_exists = !empty(
                \ET\Builder\Packages\ModuleLibrary\ModuleRegistration::get_core_module_metadata($expected_child)
              );
            }
            if (!$child_exists) {
              $errors[] = sprintf('Module %s references unregistered child block %s.', $slug, $expected_child);
            }
          }
          sort($expected_children);
          sort($registered_children);
          if ($expected_children !== $registered_children) {
            $errors[] = sprintf('Block %s allowed_blocks does not match its definition.', $block_name);
          }

          $expected_parent = isset($def['parent_name'])
            ? [self::canonical_module_name((string) $def['parent_name'])]
            : [];
          $registered_parent = is_array($registered->parent ?? null) ? $registered->parent : [];
          if ($expected_parent !== $registered_parent) {
            $errors[] = sprintf('Block %s parent registration does not match its definition.', $block_name);
          }
        }
      }
    }

    $visiting = [];
    $visited = [];
    $visit = static function (string $name) use (&$visit, &$visiting, &$visited, &$errors, $graph): void {
      if (!empty($visited[$name])) return;
      if (!empty($visiting[$name])) {
        $errors[] = sprintf('Nested module cycle detected at %s.', $name);
        return;
      }

      $visiting[$name] = true;
      foreach (($graph[$name] ?? []) as $child_name) {
        if (isset($graph[$child_name])) $visit($child_name);
      }
      unset($visiting[$name]);
      $visited[$name] = true;
    };

    foreach (array_keys($graph) as $name) $visit($name);

    return [
      'errors' => array_values(array_unique($errors)),
      'warnings' => array_values(array_unique($warnings)),
    ];
  }

  private function index_definition(array $def, ?array $parent = null, int $depth = 0): void {
    $slug = sanitize_key((string) ($def['slug'] ?? ''));
    if ($slug === '') {
      $this->errors[] = 'A module definition is missing a valid slug.';
      return;
    }

    if ($parent) {
      $parent_slug = sanitize_key((string) ($parent['slug'] ?? ''));
      $def = array_merge([
        'type' => 'child',
        'category' => (string) ($parent['category'] ?? 'Divi Forge'),
        'parent_slug' => $parent_slug,
        'parent_name' => self::block_name_for_slug($parent_slug),
        'nested_parent' => !empty($parent['nested_elements']),
        '__path' => $parent['__path'] ?? '',
      ], $def);
    }

    $def['slug'] = $slug;
    $def['depth'] = $depth;

    if (isset($this->indexed_defs[$slug])) {
      $this->errors[] = sprintf('Duplicate module slug: %s.', $slug);
    }
    $this->indexed_defs[$slug] = $def;

    $children = $def['children'] ?? [];
    if (!is_array($children)) {
      $this->errors[] = sprintf('Module %s has a non-array children definition.', $slug);
      return;
    }

    foreach ($children as $child_def) {
      if (!is_array($child_def)) {
        $this->errors[] = sprintf('Module %s contains an invalid child definition.', $slug);
        continue;
      }
      $this->index_definition($child_def, $def, $depth + 1);
    }
  }

  public static function block_name_for_slug(string $slug): string {
    return 'divi-forge/' . str_replace('_', '-', sanitize_key($slug));
  }

  public static function canonical_module_name(string $name): string {
    $name = strtolower(trim($name));
    if ($name === '') return '';
    if (preg_match('#^[a-z0-9-]+/[a-z0-9-]+$#', $name)) return $name;

    $slug = sanitize_key($name);
    return $slug !== '' ? self::block_name_for_slug($slug) : '';
  }

  /** @return array<int,string> */
  public static function allowed_child_names(array $def): array {
    $names = [];
    foreach (($def['children'] ?? []) as $child_def) {
      if (!is_array($child_def)) continue;
      $name = self::canonical_module_name((string) ($child_def['slug'] ?? ''));
      if ($name !== '') $names[] = $name;
    }
    $configured = $def['allowed_children'] ?? ($def['allowed_child_types'] ?? []);
    if (is_array($configured)) {
      foreach ($configured as $child) {
        $name = self::canonical_module_name((string) $child);
        if ($name !== '') $names[] = $name;
      }
    }
    return array_values(array_unique($names));
  }

  public static function metadata_for_definition(array $def, array $existing = []): array {
    $slug = sanitize_key((string) ($def['slug'] ?? ''));
    $name = (string) ($def['name'] ?? $slug);
    $children = self::allowed_child_names($def);
    $first_child = $children[0] ?? '';
    $first_child_title = '';
    foreach (($def['children'] ?? []) as $child_def) {
      if (!is_array($child_def)) continue;
      if (self::canonical_module_name((string) ($child_def['slug'] ?? '')) === $first_child) {
        $first_child_title = (string) ($child_def['name'] ?? ($child_def['child_item_text'] ?? ''));
        break;
      }
    }
    if ($first_child !== '' && $first_child_title === '') {
      $parts = explode('/', $first_child);
      $first_child_title = ucwords(str_replace('-', ' ', (string) end($parts)));
    }

    $existing_titles = (string) ($existing['titles'] ?? $name);
    $existing_attributes = isset($existing['attributes']) && is_array($existing['attributes']) && $existing['attributes']
      ? $existing['attributes']
      : new \stdClass();
    foreach (['name', 'd4Shortcode', 'moduleClassName', 'moduleOrderClassName', 'title', 'titles', 'category', 'childrenName', 'childModuleName', 'childModuleTitle', 'allowAllElements', 'nestable', 'attributes', 'version'] as $managed_key) {
      unset($existing[$managed_key]);
    }

    $generated = [
      'name' => self::block_name_for_slug($slug),
      'd4Shortcode' => $slug,
      'moduleClassName' => 'et_pb_' . $slug,
      'moduleOrderClassName' => 'et_pb_' . $slug,
      'title' => $name,
      'titles' => (string) ($def['titles'] ?? $existing_titles),
      'category' => (string) ($def['category'] ?? 'Divi Forge'),
      'childrenName' => $children,
      'attributes' => $existing_attributes,
      'version' => DF_VER,
    ];

    if ($first_child !== '') {
      $generated['childModuleName'] = $first_child;
      $generated['childModuleTitle'] = $first_child_title;
    }
    if (array_key_exists('allow_all_elements', $def)) $generated['allowAllElements'] = (bool) $def['allow_all_elements'];
    if (array_key_exists('nestable', $def) || !empty($def['nested_elements'])) {
      $generated['nestable'] = array_key_exists('nestable', $def) ? (bool) $def['nestable'] : true;
    }

    return array_merge($existing, $generated);
  }
}
