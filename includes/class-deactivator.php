<?php
/**
 * Desactivación del plugin.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Desactivador: no elimina datos ni roles.
 */
final class AIM_Deactivator {

	public static function deactivate( $network_wide = false ) {
		if ( function_exists( 'is_multisite' ) && is_multisite() && $network_wide ) {
			global $wpdb;
			$blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
			foreach ( $blog_ids as $blog_id ) {
				switch_to_blog( (int) $blog_id );
				flush_rewrite_rules( false );
				restore_current_blog();
			}
		} else {
			flush_rewrite_rules( false );
		}
	}
}
