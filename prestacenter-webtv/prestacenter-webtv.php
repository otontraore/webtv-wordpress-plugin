<?php
/**
 * Plugin Name: Prestacenter WebTV
 * Description: Mini-système WebTV avec playlists YouTube, catégories, recherche, programmation et lecteur intégré.
 * Version: 2.5.4
 * Author: Prestacenter
 * Author URI: https://prestacenter.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: prestacenter-webtv
 */
if (!defined('ABSPATH')) exit;

define('PRESTACENTER_WEBTV_VERSION', '2.5.4');
define('PRESTACENTER_WEBTV_PATH', plugin_dir_path(__FILE__));
define('PRESTACENTER_WEBTV_URL', plugin_dir_url(__FILE__));

require_once PRESTACENTER_WEBTV_PATH . 'includes/class-prestacenter-webtv.php';

add_action('plugins_loaded', function () {
    Prestacenter_WebTV::instance();
});
