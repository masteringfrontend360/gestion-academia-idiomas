<?php
/**
 * Marcador de posición: CRUD de grupos y horarios (Fase 3).
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Admin\Pages;

use GAI\Capabilities\Capability_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Groups_Stub_Page {

	public const SLUG = 'gai-grupos';

	public static function register(): void {
	}

	public static function render(): void {
		if ( ! current_user_can( Capability_Manager::CAP_MANAGE_GROUPS ) ) {
			wp_die( esc_html__( 'No tienes permisos para acceder a esta pantalla.', 'gestion-academia-idiomas' ) );
		}

		echo '<div class="wrap gai-admin-wrap">';
		echo '<h1>' . esc_html__( 'Grupos', 'gestion-academia-idiomas' ) . '</h1>';
		echo '<div class="notice notice-info"><p>';
		echo esc_html__( 'La gestión de grupos, horarios embebidos, validaciones de solapes y sugerencias se implementará en la Fase 3. Las tablas ya están creadas en la base de datos.', 'gestion-academia-idiomas' );
		echo '</p></div>';
		echo '</div>';
	}
}
