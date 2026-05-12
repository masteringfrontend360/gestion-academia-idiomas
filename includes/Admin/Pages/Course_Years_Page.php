<?php
/**
 * Pantalla CRUD: cursos escolares.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Admin\Pages;

use GAI\Admin\List_Tables\Course_Years_List_Table;
use GAI\Capabilities\Capability_Manager;
use GAI\Helpers\Notice;
use GAI\Repositories\Course_Year_Repository;
use GAI\Services\Course_Year_Service;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Course_Years_Page {

	public const SLUG = 'gai-cursos';

	private const NONCE_ACTION = 'gai_course_year_form';

	public static function register(): void {
		add_action( 'admin_init', array( self::class, 'handle_requests' ) );
	}

	public static function handle_requests(): void {
		if ( ! isset( $_GET['page'] ) || self::SLUG !== $_GET['page'] ) {
			return;
		}

		if ( ! current_user_can( Capability_Manager::CAP_MANAGE_COURSES ) ) {
			return;
		}

		if ( isset( $_GET['gai_action'], $_GET['id'], $_GET['gai_nonce'] ) && 'toggle' === $_GET['gai_action'] ) {
			$id = (int) $_GET['id'];
			check_admin_referer( 'gai_toggle_course_' . $id, 'gai_nonce' );

			$repo = new Course_Year_Repository();
			$row  = $repo->find_by_id( $id );
			if ( null === $row ) {
				Notice::redirect( self::list_url(), 'error', 'toggle_error' );
			}

			$new_active = ( (int) $row['activo'] === 1 ) ? 0 : 1;
			$repo->set_active( $id, (bool) $new_active );
			if ( 1 === $new_active ) {
				$repo->deactivate_all_except( $id );
			}

			Notice::redirect( self::list_url(), 'success', 'toggle_ok' );
		}

		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return;
		}

		if ( empty( $_POST['gai_course_year_submit'] ) ) {
			return;
		}

		if ( ! isset( $_POST['gai_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['gai_nonce'] ) ), self::NONCE_ACTION ) ) {
			Notice::redirect( self::list_url(), 'error', 'invalid_nonce' );
		}

		$id = isset( $_POST['gai_id'] ) ? (int) $_POST['gai_id'] : 0;

		$service = new Course_Year_Service();
		$result  = $service->save(
			$id,
			array(
				'nombre'        => $_POST['nombre'] ?? '',
				'fecha_inicio'  => $_POST['fecha_inicio'] ?? '',
				'fecha_fin'     => $_POST['fecha_fin'] ?? '',
				'activo'        => ! empty( $_POST['activo'] ),
			)
		);

		if ( is_wp_error( $result ) ) {
			Notice::redirect_wp_error( self::edit_url( $id > 0 ? $id : 0 ), $result );
		}

		Notice::redirect( self::edit_url( (int) $result ), 'success', 'course_saved' );
	}

	public static function render(): void {
		if ( ! current_user_can( Capability_Manager::CAP_MANAGE_COURSES ) ) {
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
		$repo      = new Course_Year_Repository();
		$list_table = new Course_Years_List_Table( $repo );
		$list_table->prepare_items();

		echo '<div class="wrap gai-admin-wrap">';
		echo '<h1 class="wp-heading-inline">' . esc_html__( 'Cursos escolares', 'gestion-academia-idiomas' ) . '</h1>';
		echo ' <a href="' . esc_url( self::edit_url( 0 ) ) . '" class="page-title-action">' . esc_html__( 'Añadir nuevo', 'gestion-academia-idiomas' ) . '</a>';
		echo '<hr class="wp-header-end" />';

		echo '<form method="get">';
		echo '<input type="hidden" name="page" value="' . esc_attr( self::SLUG ) . '" />';
		$list_table->search_box( __( 'Buscar', 'gestion-academia-idiomas' ), 'course-year' );
		$list_table->display();
		echo '</form>';
		echo '</div>';
	}

	private static function render_form(): void {
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( (string) $_GET['action'] ) ) : 'add';
		$id     = isset( $_GET['id'] ) ? (int) $_GET['id'] : 0;
		$repo   = new Course_Year_Repository();

		if ( 'edit' === $action ) {
			if ( $id <= 0 ) {
				wp_die( esc_html__( 'Identificador no válido.', 'gestion-academia-idiomas' ) );
			}
			$row = $repo->find_by_id( $id );
			if ( null === $row ) {
				wp_die( esc_html__( 'Curso no encontrado.', 'gestion-academia-idiomas' ) );
			}
		} else {
			$row = array(
				'id'            => 0,
				'nombre'        => '',
				'fecha_inicio'  => '',
				'fecha_fin'     => '',
				'activo'        => 1,
			);
			$id  = 0;
		}

		$title = $id > 0 ? __( 'Editar curso escolar', 'gestion-academia-idiomas' ) : __( 'Nuevo curso escolar', 'gestion-academia-idiomas' );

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

		echo '<tr><th><label for="gai_fecha_inicio">' . esc_html__( 'Fecha inicio', 'gestion-academia-idiomas' ) . '</label></th><td>';
		echo '<input name="fecha_inicio" id="gai_fecha_inicio" type="date" value="' . esc_attr( (string) ( $row['fecha_inicio'] ?? '' ) ) . '" />';
		echo '</td></tr>';

		echo '<tr><th><label for="gai_fecha_fin">' . esc_html__( 'Fecha fin', 'gestion-academia-idiomas' ) . '</label></th><td>';
		echo '<input name="fecha_fin" id="gai_fecha_fin" type="date" value="' . esc_attr( (string) ( $row['fecha_fin'] ?? '' ) ) . '" />';
		echo '</td></tr>';

		echo '<tr><th>' . esc_html__( 'Activo', 'gestion-academia-idiomas' ) . '</th><td>';
		echo '<label><input name="activo" type="checkbox" value="1" ' . checked( (int) $row['activo'], 1, false ) . ' /> ';
		echo esc_html__( 'Marcar como curso escolar activo (solo uno a la vez; los demás se desactivarán).', 'gestion-academia-idiomas' ) . '</label>';
		echo '</td></tr>';
		echo '</table>';

		submit_button( __( 'Guardar', 'gestion-academia-idiomas' ), 'primary', 'gai_course_year_submit', false );
		echo '</form>';
		echo '</div>';
	}
}
