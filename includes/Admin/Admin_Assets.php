<?php
/**
 * Estilos y scripts mínimos en el escritorio del plugin.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Admin_Assets {

	public function register(): void {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
	}

	public function enqueue( string $hook_suffix ): void {
		if ( strpos( $hook_suffix, Admin_Menu::PARENT_SLUG ) === false ) {
			return;
		}

		wp_enqueue_style(
			'gai-admin',
			\GAI_PLUGIN_URL . 'assets/css/admin.css',
			array(),
			\GAI_VERSION
		);
	}
}
