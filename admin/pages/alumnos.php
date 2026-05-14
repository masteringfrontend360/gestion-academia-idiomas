<?php
/**
 * CRUD Alumnos y datos privados (capability dedicada).
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

final class AIM_Alumnos_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'alumno',
				'plural'   => 'alumnos',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'cb'         => '<input type="checkbox" />',
			'nombre'     => __( 'Alumno/a', 'academia-idiomas-manager' ),
			'email'      => __( 'Email', 'academia-idiomas-manager' ),
			'telefono'   => __( 'Teléfono', 'academia-idiomas-manager' ),
			'fecha_alta' => __( 'Alta', 'academia-idiomas-manager' ),
			'activo'     => __( 'Activo', 'academia-idiomas-manager' ),
		);
	}

	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="alumno[]" value="%d" />', (int) $item['id'] );
	}

	protected function column_nombre( $item ) {
		$edit = add_query_arg(
			array( 'page' => 'academia-idiomas-alumnos', 'action' => 'edit', 'id' => (int) $item['id'] ),
			admin_url( 'admin.php' )
		);
		$actions = array(
			'edit' => sprintf( '<a href="%s">%s</a>', esc_url( $edit ), esc_html__( 'Editar', 'academia-idiomas-manager' ) ),
		);
		$del = wp_nonce_url(
			add_query_arg(
				array( 'page' => 'academia-idiomas-alumnos', 'action' => 'delete', 'id' => (int) $item['id'] ),
				admin_url( 'admin.php' )
			),
			'aim_delete_alumno_' . (int) $item['id']
		);
		$actions['del'] = sprintf( '<a href="%s" class="aim-link-danger">%s</a>', esc_url( $del ), esc_html__( 'Eliminar', 'academia-idiomas-manager' ) );

		return esc_html( $item['nombre'] . ' ' . $item['apellidos'] ) . $this->row_actions( $actions );
	}

	protected function column_email( $item ) {
		return $item['email'] ? esc_html( $item['email'] ) : '—';
	}

	protected function column_telefono( $item ) {
		return $item['telefono'] ? esc_html( $item['telefono'] ) : '—';
	}

	protected function column_fecha_alta( $item ) {
		return esc_html( $item['fecha_alta'] );
	}

	protected function column_activo( $item ) {
		return (int) $item['activo'] ? '✓' : '—';
	}

	public function prepare_items() {
		global $wpdb;
		$table = aim_table( 'alumnos' );
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$this->items = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY apellidos ASC, nombre ASC", ARRAY_A );
	}

	public function no_items() {
		esc_html_e( 'No hay alumnos.', 'academia-idiomas-manager' );
	}
}

global $wpdb;

if ( isset( $_GET['action'], $_GET['id'] ) && 'delete' === $_GET['action'] ) {
	$id = absint( $_GET['id'] );
	if ( $id && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'aim_delete_alumno_' . $id ) ) {
		$wpdb->delete( aim_table( 'matriculas' ), array( 'alumno_id' => $id ), array( '%d' ) );
		$wpdb->delete( aim_table( 'alumnos_private' ), array( 'alumno_id' => $id ), array( '%d' ) );
		$wpdb->delete( aim_table( 'alumnos' ), array( 'id' => $id ), array( '%d' ) );
		aim_admin_redirect_list( 'academia-idiomas-alumnos', 'deleted' );
	}
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_alumno_save'] ) ) {
	check_admin_referer( 'aim_save_alumno', 'aim_nonce' );
	$id        = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$nombre    = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
	$apellidos = isset( $_POST['apellidos'] ) ? sanitize_text_field( wp_unslash( $_POST['apellidos'] ) ) : '';
	$email     = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$email     = $email ? $email : null;
	$telefono  = isset( $_POST['telefono'] ) ? sanitize_text_field( wp_unslash( $_POST['telefono'] ) ) : '';
	$fn        = isset( $_POST['fecha_nacimiento'] ) ? sanitize_text_field( wp_unslash( $_POST['fecha_nacimiento'] ) ) : '';
	$fn        = $fn ? $fn : null;
	$activo    = ! empty( $_POST['activo'] ) ? 1 : 0;

	if ( $nombre && $apellidos ) {
		$data = array(
			'nombre'             => $nombre,
			'apellidos'          => $apellidos,
			'email'              => $email,
			'telefono'           => $telefono ? $telefono : null,
			'fecha_nacimiento'   => $fn,
			'activo'             => $activo,
		);
		if ( $id ) {
			$wpdb->update( aim_table( 'alumnos' ), $data, array( 'id' => $id ), array( '%s', '%s', '%s', '%s', '%s', '%d' ), array( '%d' ) );
			$aid = $id;
			$msg = 'updated';
		} else {
			$wpdb->insert( aim_table( 'alumnos' ), $data, array( '%s', '%s', '%s', '%s', '%s', '%d' ) );
			$aid = (int) $wpdb->insert_id;
			$msg = 'added';
		}
		aim_sync_alumno_private_from_request( $aid );
		aim_admin_redirect_list( 'academia-idiomas-alumnos', $msg );
	}
	aim_admin_redirect_list( 'academia-idiomas-alumnos', 'error' );
}

$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list';
$edit_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$row     = null;
if ( 'edit' === $action && $edit_id ) {
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . aim_table( 'alumnos' ) . ' WHERE id = %d', $edit_id ), ARRAY_A );
}

$private_row = null;
if ( $row && aim_current_user_can_view_private() ) {
	$private_row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . aim_table( 'alumnos_private' ) . ' WHERE alumno_id = %d', (int) $row['id'] ), ARRAY_A );
}

$list = new AIM_Alumnos_List_Table();
$list->prepare_items();

?>
<div class="wrap aim-wrap">
		<h1 class="wp-heading-inline"><?php esc_html_e( 'Alumnos', 'academia-idiomas-manager' ); ?></h1>
		<?php if ( 'edit' !== $action || ! $row ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-alumnos&action=add' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Añadir', 'academia-idiomas-manager' ); ?></a>
		<?php endif; ?>
		<hr class="wp-header-end" />

		<?php if ( 'add' === $action || ( 'edit' === $action && $row ) ) : ?>
			<form method="post" class="aim-form">
				<?php wp_nonce_field( 'aim_save_alumno', 'aim_nonce' ); ?>
				<input type="hidden" name="aim_alumno_save" value="1" />
				<?php if ( $row ) : ?>
					<input type="hidden" name="id" value="<?php echo esc_attr( (string) $row['id'] ); ?>" />
				<?php endif; ?>
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="aim_nombre"><?php esc_html_e( 'Nombre', 'academia-idiomas-manager' ); ?></label></th>
						<td><input name="nombre" id="aim_nombre" type="text" class="regular-text" required value="<?php echo $row ? esc_attr( $row['nombre'] ) : ''; ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="aim_apellidos"><?php esc_html_e( 'Apellidos', 'academia-idiomas-manager' ); ?></label></th>
						<td><input name="apellidos" id="aim_apellidos" type="text" class="regular-text" required value="<?php echo $row ? esc_attr( $row['apellidos'] ) : ''; ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="aim_email"><?php esc_html_e( 'Email', 'academia-idiomas-manager' ); ?></label></th>
						<td><input name="email" id="aim_email" type="email" class="regular-text" value="<?php echo $row && $row['email'] ? esc_attr( $row['email'] ) : ''; ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="aim_tel"><?php esc_html_e( 'Teléfono', 'academia-idiomas-manager' ); ?></label></th>
						<td><input name="telefono" id="aim_tel" type="text" maxlength="20" class="regular-text" value="<?php echo $row && $row['telefono'] ? esc_attr( $row['telefono'] ) : ''; ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="aim_fn"><?php esc_html_e( 'Fecha de nacimiento', 'academia-idiomas-manager' ); ?></label></th>
						<td><input name="fecha_nacimiento" id="aim_fn" type="date" value="<?php echo $row && $row['fecha_nacimiento'] ? esc_attr( $row['fecha_nacimiento'] ) : ''; ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><?php esc_html_e( 'Activo', 'academia-idiomas-manager' ); ?></th>
						<td><label><input type="checkbox" name="activo" value="1" <?php checked( ! $row || (int) $row['activo'] ); ?> /></label></td>
					</tr>
					<?php if ( aim_current_user_can_view_private() ) : ?>
						<tr><td colspan="2"><h2 class="title"><?php esc_html_e( 'Datos privados', 'academia-idiomas-manager' ); ?></h2></td></tr>
						<tr>
							<th scope="row"><label for="aim_doc"><?php esc_html_e( 'Documento de identidad', 'academia-idiomas-manager' ); ?></label></th>
							<td><input name="documento_identidad" id="aim_doc" type="text" class="regular-text" maxlength="20" value="<?php echo $private_row && isset( $private_row['documento_identidad'] ) ? esc_attr( $private_row['documento_identidad'] ) : ''; ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aim_tdoc"><?php esc_html_e( 'Tipo de documento', 'academia-idiomas-manager' ); ?></label></th>
							<td>
								<select name="tipo_documento" id="aim_tdoc">
									<?php foreach ( aim_tipo_documento_options() as $k => $lab ) : ?>
										<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $private_row['tipo_documento'] ?? 'DNI', $k ); ?>><?php echo esc_html( $lab ); ?></option>
									<?php endforeach; ?>
								</select>
							</td>
						</tr>
						<tr>
							<th scope="row"><label for="aim_dir"><?php esc_html_e( 'Dirección', 'academia-idiomas-manager' ); ?></label></th>
							<td><textarea name="direccion" id="aim_dir" class="large-text" rows="2"><?php echo $private_row && $private_row['direccion'] ? esc_textarea( $private_row['direccion'] ) : ''; ?></textarea></td>
						</tr>
						<tr>
							<th scope="row"><label for="aim_cp"><?php esc_html_e( 'Código postal', 'academia-idiomas-manager' ); ?></label></th>
							<td><input name="codigo_postal" id="aim_cp" type="text" maxlength="10" class="regular-text" value="<?php echo $private_row && $private_row['codigo_postal'] ? esc_attr( $private_row['codigo_postal'] ) : ''; ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aim_pob"><?php esc_html_e( 'Población', 'academia-idiomas-manager' ); ?></label></th>
							<td><input name="poblacion" id="aim_pob" type="text" maxlength="100" class="regular-text" value="<?php echo $private_row && $private_row['poblacion'] ? esc_attr( $private_row['poblacion'] ) : ''; ?>" /></td>
						</tr>
						<tr>
							<th scope="row"><label for="aim_med"><?php esc_html_e( 'Datos médicos', 'academia-idiomas-manager' ); ?></label></th>
							<td><textarea name="datos_medicos" id="aim_med" class="large-text" rows="2"><?php echo $private_row && $private_row['datos_medicos'] ? esc_textarea( $private_row['datos_medicos'] ) : ''; ?></textarea></td>
						</tr>
						<tr>
							<th scope="row"><label for="aim_obs"><?php esc_html_e( 'Observaciones', 'academia-idiomas-manager' ); ?></label></th>
							<td><textarea name="observaciones" id="aim_obs" class="large-text" rows="2"><?php echo $private_row && $private_row['observaciones'] ? esc_textarea( $private_row['observaciones'] ) : ''; ?></textarea></td>
						</tr>
					<?php endif; ?>
				</table>
				<?php submit_button( __( 'Guardar', 'academia-idiomas-manager' ) ); ?>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-alumnos' ) ); ?>"><?php esc_html_e( 'Volver al listado', 'academia-idiomas-manager' ); ?></a>
			</form>
		<?php else : ?>
			<?php $list->display(); ?>
		<?php endif; ?>
</div>
