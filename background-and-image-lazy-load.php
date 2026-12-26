<?php
/**
 * Plugin Name: Lazy load images and background images
 * Plugin URI: https://wordpress.org/plugins/lazy-load-images-and-background-images/
 * Description: Lazy load images, CSS background images and iframes. Lightweight, no jQuery, works with Elementor and the block editor.
 * Version: 1.2.0
 * Requires at least: 6.2
 * Tested up to: 7.2
 * Requires PHP: 7.4
 * Text Domain: lazy-load-images-and-background-images
 * Author: jahidcse
 * Author URI: https://profiles.wordpress.org/jahidcse/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package BgImgLazy
 */

defined( 'ABSPATH' ) || exit;

define( 'BGIMGLAZY_VERSION', '1.2.0' );
define( 'BGIMGLAZY_FILE', __FILE__ );
define( 'BGIMGLAZY_PATH', plugin_dir_path( __FILE__ ) );
define( 'BGIMGLAZY_URL', plugin_dir_url( __FILE__ ) );

require_once BGIMGLAZY_PATH . 'includes/class-bgimglazy-settings.php';
require_once BGIMGLAZY_PATH . 'includes/class-bgimglazy-frontend.php';

BgImgLazy_Settings::init();
BgImgLazy_Frontend::init();
