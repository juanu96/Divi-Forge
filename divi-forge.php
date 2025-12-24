<?php
/**
 * Plugin Name: Divi Forge (Dual Target)
 * Description: Framework para crear módulos Divi declarativos (Divi 4 Legacy + Divi 5 Native).
 * Version: 0.2.1
 * Author: You
 */

if (!defined('ABSPATH')) exit;

define('DF_PATH', plugin_dir_path(__FILE__));
define('DF_URL',  plugin_dir_url(__FILE__));
define('DF_VER',  '0.2.1');

require_once DF_PATH . 'includes/helpers.php';
require_once DF_PATH . 'includes/class-df-divi.php';
require_once DF_PATH . 'includes/class-df-registry.php';
require_once DF_PATH . 'includes/class-df-render.php';
require_once DF_PATH . 'includes/class-df-assets.php';
require_once DF_PATH . 'includes/class-df-d5-bridge.php';
require_once DF_PATH . 'includes/class-df-cli.php';
require_once DF_PATH . 'includes/class-df-plugin.php';


add_action('plugins_loaded', function () {
  DF_Plugin::instance()->boot();
});
