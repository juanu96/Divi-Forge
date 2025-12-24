<?php
if (!defined('ABSPATH')) exit;

final class DF_Render {
  public static function view(array $def, string $view_file, array $context = []): string {
    $base = $def['__path'] ?? '';
    if (!$base) return '';

    $path = trailingslashit($base) . ltrim($view_file, '/');
    if (!file_exists($path)) return '';

    ob_start();
    extract($context, EXTR_SKIP);
    include $path;
    return (string) ob_get_clean();
  }
}
