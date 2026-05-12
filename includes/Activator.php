<?php
/**
 * Activación: tablas, rol, capacidades y opciones iniciales.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI;

use GAI\Capabilities\Capability_Manager;
use GAI\Database\Installer;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Activator {

	public static function activate(): void {
		if ( version_compare( (string) PHP_VERSION, '8.1', '<' ) ) {
			deactivate_plugins( \GAI_PLUGIN_BASENAME );
			wp_die(
				esc_html__( 'Gestión Academia de Idiomas requiere PHP 8.1 o superior.', 'gestion-academia-idiomas' ),
				esc_html__( 'Error de activación', 'gestion-academia-idiomas' ),
				array( 'back_link' => true )
			);
		}

		$installer = new Installer();
		$installer->install();

		$capabilities = new Capability_Manager();
		$capabilities->install_roles_and_capabilities();

		$defaults = array(
			'center_name' => '',
		);

		if ( false === get_option( 'gai_settings' ) ) {
			add_option( 'gai_settings', $defaults, '', false );
		}

		update_option( 'gai_plugin_version', \GAI_VERSION, false );
	}
}
