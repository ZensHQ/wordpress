<?php
/**
 * Plugin Name: Zens AI Customer Support
 * Plugin URI: https://github.com/ZensHQ/wordpress
 * Description: Add the Zens AI customer support widget to WordPress with privacy-first controls and optional signed user identity.
 * Version: 1.0.0
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * Author: Zens AI
 * Author URI: https://zens.ai/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: zens-ai-customer-support
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ZENS_AI_CUSTOMER_SUPPORT_VERSION', '1.0.0' );
define( 'ZENS_AI_CUSTOMER_SUPPORT_FILE', __FILE__ );
define( 'ZENS_AI_CUSTOMER_SUPPORT_PATH', plugin_dir_path( __FILE__ ) );
define( 'ZENS_AI_CUSTOMER_SUPPORT_URL', plugin_dir_url( __FILE__ ) );

require_once ZENS_AI_CUSTOMER_SUPPORT_PATH . 'includes/class-zens-ai-customer-support.php';

Zens_AI_Customer_Support::init();
