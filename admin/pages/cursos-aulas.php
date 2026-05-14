<?php
/**
 * Cursos escolares y aulas en una sola pantalla (activo independiente por entidad).
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

const AIM_PAGE_CURSOS_AULAS = 'academia-idiomas-cursos-aulas';

final class AIM_CA_Cursos_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'curso',
				'plural'   => 'cursos',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'cb'     => '<input type="checkbox" />',
			'nombre' => __( 'Nombre', 'academia-idiomas-manager' ),
			'fechas' => __( 'Fechas', 'academia-idiomas-manager' ),
			'activo' => __( 'Activo', 'academia-idiomas-manager' ),
		);
	}

	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="curso[]" value="%d" />', (int) $item['id'] );
	}

	protected function column_nombre( $item ) {
		$edit = add_query_arg(
			array(
				'page'       => AIM_PAGE_CURSOS_AULAS,
				'action'     => 'edit',
				'aim_entity' => 'curso',
				'id'         => (int) $item['id'],
			),
			admin_url( 'admin.php' )
		);
		$del = wp_nonce_url(
			add_query_arg(
				array(
					'page'       => AIM_PAGE_CURSOS_AULAS,
					'action'     => 'delete',
					'aim_entity' => 'curso',
					'id'         => (int) $item['id'],
				),
				admin_url( 'admin.php' )
			),
			'aim_delete_curso_' . (int) $item['id']
		);
		$actions = array(
			'edit' => sprintf( '<a href="%s">%s</a>', esc_url( $edit ), esc_html__( 'Editar', 'academia-idiomas-manager' ) ),
			'del'  => sprintf( '<a href="%s" class="aim-link-danger">%s</a>', esc_url( $del ), esc_html__( 'Eliminar', 'academia-idiomas-manager' ) ),
		);
		return esc_html( $item['nombre'] ) . $this->row_actions( $actions );
	}

	protected function column_fechas( $item ) {
		$ini = $item['fecha_inicio'] ? esc_html( $item['fecha_inicio'] ) : '—';
		$fin = $item['fecha_fin'] ? esc_html( $item['fecha_fin'] ) : '—';
		return $ini . ' → ' . $fin;
	}

	protected function column_activo( $item ) {
		return (int) $item['activo'] ? '✓' : '—';
	}

	public function prepare_items() {
		global $wpdb;
		$table = aim_table( 'cursos_escolares' );
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$this->items = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY nombre DESC", ARRAY_A );
	}

	public function no_items() {
		esc_html_e( 'No hay cursos escolares.', 'academia-idiomas-manager' );
	}
}

final class AIM_CA_Aulas_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'aula',
				'plural'   => 'aulas',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'cb'        => '<input type="checkbox" />',
			'nombre'    => __( 'Nombre', 'academia-idiomas-manager' ),
			'capacidad' => __( 'Capacidad', 'academia-idiomas-manager' ),
			'activo'    => __( 'Activo', 'academia-idiomas-manager' ),
		);
	}

	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="aula[]" value="%d" />', (int) $item['id'] );
	}

	protected function column_nombre( $item ) {
		$edit = add_query_arg(
			array(
				'page'       => AIM_PAGE_CURSOS_AULAS,
				'action'     => 'edit',
				'aim_entity' => 'aula',
				'id'         => (int) $item['id'],
			),
			admin_url( 'admin.php' )
		);
		$del = wp_nonce_url(
			add_query_arg(
				array(
					'page'       => AIM_PAGE_CURSOS_AULAS,
					'action'     => 'delete',
					'aim_entity' => 'aula',
					'id'         => (int) $item['id'],
				),
				admin_url( 'admin.php' )
			),
			'aim_delete_aula_' . (int) $item['id']
		);
		$actions = array(
			'edit' => sprintf( '<a href="%s">%s</a>', esc_url( $edit ), esc_html__( 'Editar', 'academia-idiomas-manager' ) ),
			'del'  => sprintf( '<a href="%s" class="aim-link-danger">%s</a>', esc_url( $del ), esc_html__( 'Eliminar', 'academia-idiomas-manager' ) ),
		);
		return esc_html( $item['nombre'] ) . $this->row_actions( $actions );
	}

	protected function column_capacidad( $item ) {
		return null !== $item['capacidad'] && '' !== $item['capacidad'] ? esc_html( (string) (int) $item['capacidad'] ) : '—';
	}

	protected function column_activo( $item ) {
		return (int) $item['activo'] ? '✓' : '—';
	}

	public function prepare_items() {
		global $wpdb;
		$table = aim_table( 'aulas' );
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$this->items = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY nombre ASC", ARRAY_A );
	}

	public function no_items() {
		esc_html_e( 'No hay aulas.', 'academia-idiomas-manager' );
	}
}

global $wpdb;

if ( isset( $_GET['action'], $_GET['id'], $_GET['aim_entity'] ) && 'delete' === $_GET['action'] ) {
	$id     = absint( $_GET['id'] );
	$entity = sanitize_key( wp_unslash( $_GET['aim_entity'] ) );
	if ( $id && 'curso' === $entity && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'aim_delete_curso_' . $id ) ) {
		$wpdb->delete( aim_table( 'cursos_escolares' ), array( 'id' => $id ), array( '%d' ) );
		aim_admin_redirect_list( AIM_PAGE_CURSOS_AULAS, 'deleted' );
	}
	if ( $id && 'aula' === $entity && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'aim_delete_aula_' . $id ) ) {
		$wpdb->delete( aim_table( 'aulas' ), array( 'id' => $id ), array( '%d' ) );
		aim_admin_redirect_list( AIM_PAGE_CURSOS_AULAS, 'deleted' );
	}
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_curso_save'] ) ) {
	check_admin_referer( 'aim_save_curso', 'aim_nonce' );
	$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$nombre = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
	$ini    = isset( $_POST['fecha_inicio'] ) ? sanitize_text_field( wp_unslash( $_POST['fecha_inicio'] ) ) : '';
	$fin    = isset( $_POST['fecha_fin'] ) ? sanitize_text_field( wp_unslash( $_POST['fecha_fin'] ) ) : '';
	$activo = ! empty( $_POST['activo'] ) ? 1 : 0;

	if ( $nombre ) {
		$data = array(
			'nombre'       => $nombre,
			'fecha_inicio' => $ini ? $ini : null,
			'fecha_fin'    => $fin ? $fin : null,
			'activo'       => $activo,
		);
		$format = array( '%s', '%s', '%s', '%d' );
		if ( $id ) {
			$wpdb->update( aim_table( 'cursos_escolares' ), $data, array( 'id' => $id ), $format, array( '%d' ) );
			aim_admin_redirect_list( AIM_PAGE_CURSOS_AULAS, 'updated' );
		} else {
			$wpdb->insert( aim_table( 'cursos_escolares' ), $data, $format );
			aim_admin_redirect_list( AIM_PAGE_CURSOS_AULAS, 'added' );
		}
	}
	aim_admin_redirect_list( AIM_PAGE_CURSOS_AULAS, 'error' );
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_aula_save'] ) ) {
	check_admin_referer( 'aim_save_aula', 'aim_nonce' );
	$id       = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$nombre   = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
	$cap      = isset( $_POST['capacidad'] ) && $_POST['capacidad'] !== '' ? (int) $_POST['capacidad'] : null;
	$activo   = ! empty( $_POST['activo_aula'] ) ? 1 : 0;

	if ( $nombre ) {
		$data = array(
			'nombre'    => $nombre,
			'capacidad' => $cap,
			'activo'    => $activo,
		);
		if ( $id ) {
			$wpdb->update( aim_table( 'aulas' ), $data, array( 'id' => $id ), array( '%s', '%d', '%d' ), array( '%d' ) );
			aim_admin_redirect_list( AIM_PAGE_CURSOS_AULAS, 'updated' );
		} else {
			$wpdb->insert( aim_table( 'aulas' ), $data, array( '%s', '%d', '%d' ) );
			aim_admin_redirect_list( AIM_PAGE_CURSOS_AULAS, 'added' );
		}
	}
	aim_admin_redirect_list( AIM_PAGE_CURSOS_AULAS, 'error' );
}

$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list';
$entity  = isset( $_GET['aim_entity'] ) ? sanitize_key( wp_unslash( $_GET['aim_entity'] ) ) : '';
$edit_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$row_cur = null;
$row_aul = null;
if ( 'edit' === $action && 'curso' === $entity && $edit_id ) {
	$row_cur = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . aim_table( 'cursos_escolares' ) . ' WHERE id = %d', $edit_id ), ARRAY_A );
}
if ( 'edit' === $action && 'aula' === $entity && $edit_id ) {
	$row_aul = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . aim_table( 'aulas' ) . ' WHERE id = %d', $edit_id ), ARRAY_A );
}

$list_cur = new AIM_CA_Cursos_List_Table();
$list_cur->prepare_items();
$list_aul = new AIM_CA_Aulas_List_Table();
$list_aul->prepare_items();

$show_curso_form = ( 'add' === $action && 'curso' === $entity ) || ( 'edit' === $action && 'curso' === $entity && $row_cur );
$show_aula_form  = ( 'add' === $action && 'aula' === $entity ) || ( 'edit' === $action && 'aula' === $entity && $row_aul );

?>
<div class="wrap aim-wrap">
	<h1><?php esc_html_e( 'Cursos escolares y aulas', 'academia-idiomas-manager' ); ?></h1>
	<p class="description"><?php esc_html_e( 'Listados y formularios en la misma página. El estado «activo» del curso y del aula son independientes.', 'academia-idiomas-manager' ); ?></p>

	<div class="aim-two-col aim-two-col--unified">
		<div class="aim-col">
			<h2><?php esc_html_e( 'Cursos escolares', 'academia-idiomas-manager' ); ?></h2>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIM_PAGE_CURSOS_AULAS . '&action=add&aim_entity=curso' ) ); ?>"><?php esc_html_e( 'Añadir curso', 'academia-idiomas-manager' ); ?></a>
			<?php if ( $show_curso_form ) : ?>
				<div class="aim-inline-form">
					<h3 class="aim-inline-form__title"><?php echo 'edit' === $action ? esc_html__( 'Editar curso escolar', 'academia-idiomas-manager' ) : esc_html__( 'Nuevo curso escolar', 'academia-idiomas-manager' ); ?></h3>
					<form method="post" class="aim-form aim-form--compact">
						<?php wp_nonce_field( 'aim_save_curso', 'aim_nonce' ); ?>
						<input type="hidden" name="aim_curso_save" value="1" />
						<?php if ( $row_cur ) : ?>
							<input type="hidden" name="id" value="<?php echo esc_attr( (string) $row_cur['id'] ); ?>" />
						<?php endif; ?>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="aim_nombre_c"><?php esc_html_e( 'Nombre (ej. 2025-2026)', 'academia-idiomas-manager' ); ?></label></th>
								<td><input name="nombre" id="aim_nombre_c" type="text" class="regular-text" required maxlength="50" value="<?php echo $row_cur ? esc_attr( $row_cur['nombre'] ) : ''; ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="aim_ini"><?php esc_html_e( 'Fecha inicio', 'academia-idiomas-manager' ); ?></label></th>
								<td><input name="fecha_inicio" id="aim_ini" type="date" value="<?php echo $row_cur && $row_cur['fecha_inicio'] ? esc_attr( $row_cur['fecha_inicio'] ) : ''; ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="aim_fin"><?php esc_html_e( 'Fecha fin', 'academia-idiomas-manager' ); ?></label></th>
								<td><input name="fecha_fin" id="aim_fin" type="date" value="<?php echo $row_cur && $row_cur['fecha_fin'] ? esc_attr( $row_cur['fecha_fin'] ) : ''; ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Curso activo', 'academia-idiomas-manager' ); ?></th>
								<td><label><input type="checkbox" name="activo" value="1" <?php checked( ! $row_cur || (int) $row_cur['activo'] ); ?> /> <?php esc_html_e( 'Visible para nuevos grupos', 'academia-idiomas-manager' ); ?></label></td>
							</tr>
						</table>
						<p>
							<?php submit_button( __( 'Guardar curso', 'academia-idiomas-manager' ), 'primary', 'submit', false ); ?>
							<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIM_PAGE_CURSOS_AULAS ) ); ?>"><?php esc_html_e( 'Cancelar', 'academia-idiomas-manager' ); ?></a>
						</p>
					</form>
				</div>
			<?php endif; ?>
			<?php $list_cur->display(); ?>
		</div>
		<div class="aim-col">
			<h2><?php esc_html_e( 'Aulas', 'academia-idiomas-manager' ); ?></h2>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIM_PAGE_CURSOS_AULAS . '&action=add&aim_entity=aula' ) ); ?>"><?php esc_html_e( 'Añadir aula', 'academia-idiomas-manager' ); ?></a>
			<?php if ( $show_aula_form ) : ?>
				<div class="aim-inline-form">
					<h3 class="aim-inline-form__title"><?php echo 'edit' === $action ? esc_html__( 'Editar aula', 'academia-idiomas-manager' ) : esc_html__( 'Nueva aula', 'academia-idiomas-manager' ); ?></h3>
					<form method="post" class="aim-form aim-form--compact">
						<?php wp_nonce_field( 'aim_save_aula', 'aim_nonce' ); ?>
						<input type="hidden" name="aim_aula_save" value="1" />
						<?php if ( $row_aul ) : ?>
							<input type="hidden" name="id" value="<?php echo esc_attr( (string) $row_aul['id'] ); ?>" />
						<?php endif; ?>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="aim_nombre_a"><?php esc_html_e( 'Nombre del aula', 'academia-idiomas-manager' ); ?></label></th>
								<td><input name="nombre" id="aim_nombre_a" type="text" class="regular-text" required maxlength="100" value="<?php echo $row_aul ? esc_attr( $row_aul['nombre'] ) : ''; ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="aim_cap"><?php esc_html_e( 'Capacidad', 'academia-idiomas-manager' ); ?></label></th>
								<td><input name="capacidad" id="aim_cap" type="number" class="small-text" value="<?php echo ( $row_aul && null !== $row_aul['capacidad'] && '' !== $row_aul['capacidad'] ) ? esc_attr( (string) (int) $row_aul['capacidad'] ) : ''; ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><?php esc_html_e( 'Aula activa', 'academia-idiomas-manager' ); ?></th>
								<td><label><input type="checkbox" name="activo_aula" value="1" <?php checked( ! $row_aul || (int) $row_aul['activo'] ); ?> /> <?php esc_html_e( 'Disponible para asignar a grupos', 'academia-idiomas-manager' ); ?></label></td>
							</tr>
						</table>
						<p>
							<?php submit_button( __( 'Guardar aula', 'academia-idiomas-manager' ), 'primary', 'submit', false ); ?>
							<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIM_PAGE_CURSOS_AULAS ) ); ?>"><?php esc_html_e( 'Cancelar', 'academia-idiomas-manager' ); ?></a>
						</p>
					</form>
				</div>
			<?php endif; ?>
			<?php $list_aul->display(); ?>
		</div>
	</div>
</div>
