<?php
/**
 * Plugin Name: Divi Forge
 * Description: Framework para crear módulos declarativos compatibles con Divi 5.
 * Version: 0.6.19
 * Author: You
 * Requires at least: 6.4
 * Requires PHP: 7.4
 * Text Domain: divi-forge
 * Domain Path: /languages
 */

if (!defined('ABSPATH')) exit;

define('DF_PATH', plugin_dir_path(__FILE__));
define('DF_URL',  plugin_dir_url(__FILE__));
define('DF_VER',  '0.6.19');

require_once DF_PATH . 'includes/helpers.php';
require_once DF_PATH . 'includes/class-df-divi.php';
require_once DF_PATH . 'includes/class-df-registry.php';
require_once DF_PATH . 'includes/class-df-render.php';
require_once DF_PATH . 'includes/class-df-assets.php';
require_once DF_PATH . 'includes/class-df-d5-bridge.php';
require_once DF_PATH . 'includes/class-df-cli.php';
require_once DF_PATH . 'includes/class-df-plugin.php';


add_action('plugins_loaded', function () {
  load_plugin_textdomain('divi-forge', false, dirname(plugin_basename(__FILE__)) . '/languages');
  DF_Plugin::instance()->boot();
});

add_action('wp_loaded', function () {
  $cache_version = (string) get_option('divi_forge_cache_version', '');
  if ($cache_version === DF_VER) return;

  if (class_exists('ET_Core_PageResource')) {
    ET_Core_PageResource::remove_static_resources('all', 'all', true);
  }

  update_option('divi_forge_cache_version', DF_VER, false);
}, 20);
