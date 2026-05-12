<?php
/**
 * Ajustes generales (placeholder extensible).
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Admin\Pages;

use GAI\Capabilities\Capability_Manager;
use GAI\Helpers\Notice;
use GAI\Services\Settings_Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Settings_Page {

	public const SLUG = 'gai-ajustes';

	private const NONCE_ACTION = 'gai_settings_form';

	public static function register(): void {
		add_action( 'admin_init', array( self::class, 'handle_requests' ) );
	}

	public static function handle_requests(): void {
		if ( ! isset( $_GET['page'] ) || self::SLUG !== $_GET['page'] ) {
			return;
		}

		if ( ! current_user_can( Capability_Manager::CAP_MANAGE_SETTINGS ) ) {
			return;
		}

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}

		if ( empty( $_POST['gai_settings_submit'] ) ) {
			return;
		}

		if ( ! isset( $_POST['gai_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gai_nonce'] ) ), self::NONCE_ACTION ) ) {
			Notice::redirect( self::url(), 'error', 'invalid_nonce' );
		}

		$service = new Settings_Service();
		$service->save(
			array(
				'center_name' => $_POST['center_name'] ?? '',
			)
		);

		Notice::redirect( self::url(), 'success', 'settings_saved' );
	}

	public static function render(): void {
		if ( ! current_user_can( Capability_Manager::CAP_MANAGE_SETTINGS ) ) {
			wp_die( esc_html__( 'No tienes permisos para acceder a esta pantalla.', 'gestion-academia-idiomas' ) );
		}

		$service  = new Settings_Service();
		$settings = $service->get_settings();

		echo '<div class="wrap gai-admin-wrap">';
		echo '<h1>' . esc_html__( 'Ajustes', 'gestion-academia-idiomas' ) . '</h1>';
		echo '<p class="gai-muted">' . esc_html__( 'Opciones generales del plugin. Se ampliarán en fases posteriores.', 'gestion-academia-idiomas' ) . '</p>';

		echo '<form method="post" style="max-width:640px;">';
		wp_nonce_field( self::NONCE_ACTION, 'gai_nonce' );

		echo '<table class="form-table" role="presentation">';
		echo '<tr><th><label for="gai_center_name">' . esc_html__( 'Nombre del centro', 'gestion-academia-idiomas' ) . '</label></th><td>';
		echo '<input name="center_name" id="gai_center_name" type="text" class="regular-text" value="' . esc_attr( $settings['center_name'] ) . '" />';
		echo '<p class="description">' . esc_html__( 'Referencia interna para informes o la futura parte pública.', 'gestion-academia-idiomas' ) . '</p>';
		echo '</td></tr>';
		echo '</table>';

		submit_button( __( 'Guardar cambios', 'gestion-academia-idiomas' ), 'primary', 'gai_settings_submit', false );
		echo '</form>';
		echo '</div>';
	}

	private static function url(): string {
		return add_query_arg( array( 'page' => self::SLUG ), admin_url( 'admin.php' ) );
	}
}
