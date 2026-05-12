<?php
/**
 * Pantalla CRUD: aulas.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Admin\Pages;

use GAI\Admin\List_Tables\Classrooms_List_Table;
use GAI\Capabilities\Capability_Manager;
use GAI\Helpers\Notice;
use GAI\Repositories\Classroom_Repository;
use GAI\Services\Classroom_Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Classrooms_Page {

	public const SLUG = 'gai-aulas';

	private const NONCE_ACTION = 'gai_classroom_form';

	public static function register(): void {
		add_action( 'admin_init', array( self::class, 'handle_requests' ) );
	}

	public static function handle_requests(): void {
		if ( ! isset( $_GET['page'] ) || self::SLUG !== $_GET['page'] ) {
			return;
		}

		if ( ! current_user_can( Capability_Manager::CAP_MANAGE_CLASSROOMS ) ) {
			return;
		}

		if ( isset( $_GET['gai_action'], $_GET['id'], $_GET['gai_nonce'] ) && 'toggle' === $_GET['gai_action'] ) {
			$id = (int) $_GET['id'];
			check_admin_referer( 'gai_toggle_classroom_' . $id, 'gai_nonce' );

			$repo = new Classroom_Repository();
			$row  = $repo->find_by_id( $id );
			if ( null === $row ) {
				Notice::redirect( self::list_url(), 'error', 'toggle_error' );
			}

			$new_active = ( (int) $row['activo'] === 1 ) ? 0 : 1;
			$repo->set_active( $id, (bool) $new_active );

			Notice::redirect( self::list_url(), 'success', 'toggle_ok' );
		}

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}

		if ( empty( $_POST['gai_classroom_submit'] ) ) {
			return;
		}

		if ( ! isset( $_POST['gai_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gai_nonce'] ) ), self::NONCE_ACTION ) ) {
			Notice::redirect( self::list_url(), 'error', 'invalid_nonce' );
		}

		$id = isset( $_POST['gai_id'] ) ? (int) $_POST['gai_id'] : 0;

		$service = new Classroom_Service();
		$result  = $service->save(
			$id,
			array(
				'nombre'    => $_POST['nombre'] ?? '',
				'capacidad' => $_POST['capacidad'] ?? 0,
				'activo'    => ! empty( $_POST['activo'] ),
			)
		);

		if ( is_wp_error( $result ) ) {
			Notice::redirect_wp_error( self::edit_url( $id > 0 ? $id : 0 ), $result );
		}

		Notice::redirect( self::edit_url( (int) $result ), 'success', 'classroom_saved' );
	}

	public static function render(): void {
		if ( ! current_user_can( Capability_Manager::CAP_MANAGE_CLASSROOMS ) ) {
			wp_die( esc_html__( 'No tienes permisos para acceder a esta pantalla.', 'gestion-academia-idiomas' ) );
		}

		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( (string) $_GET['action'] ) ) : 'list';
		if ( 'add' === $action || 'edit' === $action ) {
			self::render_form();
			return;
		}

		self::render_list();
	}

	private static function list_url(): string {
		return add_query_arg( array( 'page' => self::SLUG ), admin_url( 'admin.php' ) );
	}

	private static function edit_url( int $id ): string {
		if ( $id <= 0 ) {
			return add_query_arg(
				array(
					'page'   => self::SLUG,
					'action' => 'add',
				),
				admin_url( 'admin.php' )
			);
		}
		return add_query_arg(
			array(
				'page'   => self::SLUG,
				'action' => 'edit',
				'id'     => $id,
			),
			admin_url( 'admin.php' )
		);
	}

	private static function render_list(): void {
		$repo       = new Classroom_Repository();
		$list_table = new Classrooms_List_Table( $repo );
		$list_table->prepare_items();

		echo '<div class="wrap gai-admin-wrap">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Aulas', 'gestion-academia-idiomas' ) . '</h1>';
		echo ' <a href="' . esc_url( self::edit_url( 0 ) ) . '" class="page-title-action">' . esc_html__( 'Añadir nuevo', 'gestion-academia-idiomas' ) . '</a>';
		echo '<hr class="wp-header-end" />';

		echo '<form method="get">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '" />';
		$list_table->search_box( __( 'Buscar', 'gestion-academia-idiomas' ), 'classroom' );
		$list_table->display();
		echo '</form>';
		echo '</div>';
	}

	private static function render_form(): void {
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( (string) $_GET['action'] ) ) : 'add';
		$id     = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		$repo   = new Classroom_Repository();

		if ( 'edit' === $action ) {
			if ( $id <= 0 ) {
				wp_die( esc_html__( 'Identificador no válido.', 'gestion-academia-idiomas' ) );
			}
			$row = $repo->find_by_id( $id );
			if ( null === $row ) {
				wp_die( esc_html__( 'Aula no encontrada.', 'gestion-academia-idiomas' ) );
			}
		} else {
			$row = array(
				'id'        => 0,
				'nombre'    => '',
				'capacidad' => 0,
				'activo'    => 1,
			);
			$id = 0;
		}

		$title = $id > 0 ? __( 'Editar aula', 'gestion-academia-idiomas' ) : __( 'Nueva aula', 'gestion-academia-idiomas' );

		echo '<div class="wrap gai-admin-wrap">';
		echo '<h1>' . esc_html( $title ) . '</h1>';
		echo '<a href="' . esc_url( self::list_url() ) . '">' . esc_html__( '← Volver al listado', 'gestion-academia-idiomas' ) . '</a>';
		echo '<form method="post" style="margin-top:16px;max-width:640px;">';
		wp_nonce_field( self::NONCE_ACTION, 'gai_nonce' );
		echo '<input type="hidden" name="gai_id" value="' . esc_attr( (string) $id ) . '" />';

		echo '<table class="form-table" role="presentation">';
		echo '<tr><th><label for="gai_nombre">' . esc_html__( 'Nombre', 'gestion-academia-idiomas' ) . '</label></th><td>';
		echo '<input name="nombre" id="gai_nombre" type="text" class="regular-text" value="' . esc_attr( (string) $row['nombre'] ) . '" required />';
		echo '</td></tr>';

		echo '<tr><th><label for="gai_capacidad">' . esc_html__( 'Capacidad', 'gestion-academia-idiomas' ) . '</label></th><td>';
		echo '<input name="capacidad" id="gai_capacidad" type="number" min="0" step="1" class="small-text" value="' . esc_attr( (string) (int) $row['capacidad'] ) . '" />';
		echo '</td></tr>';

		echo '<tr><th>' . esc_html__( 'Activo', 'gestion-academia-idiomas' ) . '</th><td>';
		echo '<label><input name="activo" type="checkbox" value="1" ' . checked( (int) $row['activo'], 1, false ) . ' /> ';
		echo esc_html__( 'El aula está activa.', 'gestion-academia-idiomas' ) . '</label>';
		echo '</td></tr>';
		echo '</table>';

		submit_button( __( 'Guardar', 'gestion-academia-idiomas' ), 'primary', 'gai_classroom_submit', false );
		echo '</form>';
		echo '</div>';
	}
}
