<?php
if (!defined('ABSPATH')) exit;

final class DF_Registry {
  /** @var array<string,array> */
  private $defs = [];

  public function register_definition(array $def): void {
    $slug = isset($def['slug']) ? sanitize_key($def['slug']) : '';
    if (!$slug) return;
    $this->defs[$slug] = $def;
  }

  /** @return array<string,array> */
  public function all(): array {
    return $this->defs;
  }

  public function get(string $slug): ?array {
    $slug = sanitize_key($slug);
    return $this->defs[$slug] ?? null;
  }
}
