<?php
/**
 * Orquestador principal del plugin.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI;

use GAI\Admin\Admin_Assets;
use GAI\Admin\Admin_Menu;
use GAI\Capabilities\Capability_Manager;
use GAI\Database\Installer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Plugin {

	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function init(): void {
		load_plugin_textdomain(
			'gestion-academia-idiomas',
			false,
			dirname( \GAI_PLUGIN_BASENAME ) . '/languages'
		);

		$db_version = get_option( 'gai_db_version', '' );
		if ( $db_version !== \GAI_DB_VERSION ) {
			( new Installer() )->install();
		}

		$capability_manager = new Capability_Manager();
		$capability_manager->maybe_upgrade_capabilities();

		if ( is_admin() ) {
			$admin_menu = new Admin_Menu();
			$admin_menu->register();

			$assets = new Admin_Assets();
			$assets->register();
		}
	}
}
