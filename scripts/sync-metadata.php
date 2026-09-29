<?php
if (PHP_SAPI !== 'cli') {
  http_response_code(404);
  exit;
}

$wp_load = dirname(__DIR__, 4) . '/wp-load.php';
if (!is_file($wp_load)) {
  fwrite(STDERR, "Unable to locate wp-load.php.\n");
  exit(2);
}

require $wp_load;

if (!class_exists('DF_Plugin')) {
  fwrite(STDERR, "Divi Forge is not active.\n");
  exit(2);
}

$dry_run = in_array('--dry-run', $argv, true);
$changed = 0;

foreach (DF_Plugin::instance()->registry->all() as $def) {
  $path = trailingslashit((string) ($def['__path'] ?? '')) . 'module.json';
  $existing = [];
  if (is_file($path)) {
    $decoded = json_decode((string) file_get_contents($path), true);
    if (is_array($decoded)) $existing = $decoded;
  }

  $json = wp_json_encode(
    DF_Registry::metadata_for_definition($def, $existing),
    JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
  ) . "\n";
  if ((is_file($path) ? (string) file_get_contents($path) : '') === $json) continue;

  $changed++;
  fwrite(STDOUT, ($dry_run ? 'Would update: ' : 'Updated: ') . $path . PHP_EOL);
  if (!$dry_run && file_put_contents($path, $json) === false) {
    fwrite(STDERR, 'Unable to write metadata: ' . $path . PHP_EOL);
    exit(1);
  }
}

fwrite(STDOUT, sprintf("%d module metadata file(s) %s.\n", $changed, $dry_run ? 'would change' : 'synchronized'));
