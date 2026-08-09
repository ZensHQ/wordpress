<?php
/**
 * Removes plugin settings on uninstall.
 *
 * @package Zens_AI_Customer_Support
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'zens_ai_customer_support_settings' );
