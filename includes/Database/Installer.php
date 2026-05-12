<?php
/**
 * Instalación y actualización de esquema con dbDelta.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Installer {

	public function install(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$schema = new Schema();
		foreach ( $schema->get_tables_sql() as $sql ) {
			dbDelta( $sql );
		}

		update_option( 'gai_db_version', \GAI_DB_VERSION, false );
	}
}
