<?php
/**
 * Desinstalación: elimina tablas, opciones, rol y capacidades añadidas por el plugin.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

define( 'AIM_UNINSTALLING', true );

$plugin_dir = plugin_dir_path( __FILE__ );
require_once $plugin_dir . 'includes/functions.php';
require_once $plugin_dir . 'includes/class-database.php';
require_once $plugin_dir . 'includes/class-activator.php';

/**
 * Limpieza en un solo sitio.
 */
function aim_uninstall_single_site() {
	AIM_Database::drop_tables();

	delete_option( 'aim_plugin_version' );
	delete_option( 'aim_db_version' );

	$role = get_role( AIM_Activator::ROL_GESTOR );
	if ( $role ) {
		foreach ( array_keys( $role->capabilities ) as $cap ) {
			$role->remove_cap( $cap );
		}
		remove_role( AIM_Activator::ROL_GESTOR );
	}

	$jefe = get_role( AIM_Activator::ROL_JEFE );
	if ( $jefe ) {
		foreach ( array_keys( $jefe->capabilities ) as $cap ) {
			$jefe->remove_cap( $cap );
		}
		remove_role( AIM_Activator::ROL_JEFE );
	}

	$admin = get_role( 'administrator' );
	if ( $admin ) {
		$admin->remove_cap( AIM_Activator::CAP_MANAGE );
		$admin->remove_cap( AIM_Activator::CAP_VIEW_PRIVATE );
		$admin->remove_cap( AIM_Activator::CAP_MANAGE_LEGACY );
	}
}

if ( function_exists( 'is_multisite' ) && is_multisite() ) {
	global $wpdb;
	$blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
	foreach ( $blog_ids as $blog_id ) {
		switch_to_blog( (int) $blog_id );
		aim_uninstall_single_site();
		restore_current_blog();
	}
} else {
	aim_uninstall_single_site();
}
