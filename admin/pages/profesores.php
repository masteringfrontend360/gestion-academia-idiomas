<?php
/**
 * CRUD Profesores e idiomas impartidos.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

final class AIM_Profesores_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'profesor',
				'plural'   => 'profesores',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'cb'        => '<input type="checkbox" />',
			'nombre'    => __( 'Nombre', 'academia-idiomas-manager' ),
			'email'     => __( 'Email', 'academia-idiomas-manager' ),
			'idiomas'   => __( 'Idiomas', 'academia-idiomas-manager' ),
			'activo'    => __( 'Activo', 'academia-idiomas-manager' ),
		);
	}

	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="profesor[]" value="%d" />', (int) $item['id'] );
	}

	protected function column_nombre( $item ) {
		$edit = add_query_arg(
			array( 'page' => 'academia-idiomas-profesores', 'action' => 'edit', 'id' => (int) $item['id'] ),
			admin_url( 'admin.php' )
		);
		$del = wp_nonce_url(
			add_query_arg(
				array( 'page' => 'academia-idiomas-profesores', 'action' => 'delete', 'id' => (int) $item['id'] ),
				admin_url( 'admin.php' )
			),
			'aim_delete_profesor_' . (int) $item['id']
		);
		$actions = array(
			'edit' => sprintf( '<a href="%s">%s</a>', esc_url( $edit ), esc_html__( 'Editar', 'academia-idiomas-manager' ) ),
			'del'  => sprintf( '<a href="%s" class="aim-link-danger">%s</a>', esc_url( $del ), esc_html__( 'Eliminar', 'academia-idiomas-manager' ) ),
		);
		return esc_html( $item['nombre'] . ' ' . $item['apellidos'] ) . $this->row_actions( $actions );
	}

	protected function column_email( $item ) {
		return $item['email'] ? '<a href="mailto:' . esc_attr( $item['email'] ) . '">' . esc_html( $item['email'] ) . '</a>' : '—';
	}

	protected function column_idiomas( $item ) {
		return esc_html( $item['idiomas_txt'] ?? '' );
	}

	protected function column_activo( $item ) {
		return (int) $item['activo'] ? '✓' : '—';
	}

	public function prepare_items() {
		global $wpdb;
		$p = $wpdb->prefix;
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$sql = "
			SELECT pr.*, GROUP_CONCAT(i.nombre ORDER BY i.nombre SEPARATOR ', ') AS idiomas_txt
			FROM {$p}aim_profesores pr
			LEFT JOIN {$p}aim_idiomas_profesores ip ON ip.profesor_id = pr.id
			LEFT JOIN {$p}aim_idiomas i ON i.id = ip.idioma_id
			GROUP BY pr.id
			ORDER BY pr.apellidos ASC, pr.nombre ASC
		";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$this->items = $wpdb->get_results( $sql, ARRAY_A );
	}

	public function no_items() {
		esc_html_e( 'No hay profesores.', 'academia-idiomas-manager' );
	}
}

global $wpdb;

if ( isset( $_GET['action'], $_GET['id'] ) && 'delete' === $_GET['action'] ) {
	$id = absint( $_GET['id'] );
	if ( $id && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'aim_delete_profesor_' . $id ) ) {
		$wpdb->delete( aim_table( 'idiomas_profesores' ), array( 'profesor_id' => $id ), array( '%d' ) );
		$wpdb->delete( aim_table( 'profesores' ), array( 'id' => $id ), array( '%d' ) );
		aim_admin_redirect_list( 'academia-idiomas-profesores', 'deleted' );
	}
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_profesor_save'] ) ) {
	check_admin_referer( 'aim_save_profesor', 'aim_nonce' );
	$id        = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$nombre    = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
	$apellidos = isset( $_POST['apellidos'] ) ? sanitize_text_field( wp_unslash( $_POST['apellidos'] ) ) : '';
	$email     = isset( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';
	$email     = $email ? $email : null;
	$telefono  = isset( $_POST['telefono'] ) ? sanitize_text_field( wp_unslash( $_POST['telefono'] ) ) : '';
	$activo    = ! empty( $_POST['activo'] ) ? 1 : 0;
	$idiomas   = isset( $_POST['idiomas'] ) && is_array( $_POST['idiomas'] ) ? array_map( 'absint', wp_unslash( $_POST['idiomas'] ) ) : array();

	if ( $nombre && $apellidos ) {
		$data = array(
			'nombre'    => $nombre,
			'apellidos' => $apellidos,
			'email'     => $email,
			'telefono'  => $telefono ? $telefono : null,
			'activo'    => $activo,
		);
		if ( $id ) {
			$data['updated_at'] = current_time( 'mysql' );
			$wpdb->update(
				aim_table( 'profesores' ),
				$data,
				array( 'id' => $id ),
				array( '%s', '%s', '%s', '%s', '%d', '%s' ),
				array( '%d' )
			);
			$pid = $id;
		} else {
			$data['created_at'] = current_time( 'mysql' );
			$data['updated_at'] = current_time( 'mysql' );
			$wpdb->insert(
				aim_table( 'profesores' ),
				$data,
				array( '%s', '%s', '%s', '%s', '%d', '%s', '%s' )
			);
			$pid = (int) $wpdb->insert_id;
		}

		$wpdb->delete( aim_table( 'idiomas_profesores' ), array( 'profesor_id' => $pid ), array( '%d' ) );
		foreach ( $idiomas as $iid ) {
			if ( $iid > 0 ) {
				$wpdb->insert(
					aim_table( 'idiomas_profesores' ),
					array(
						'profesor_id' => $pid,
						'idioma_id'   => $iid,
					),
					array( '%d', '%d' )
				);
			}
		}

		aim_admin_redirect_list( 'academia-idiomas-profesores', $id ? 'updated' : 'added' );
	}
	aim_admin_redirect_list( 'academia-idiomas-profesores', 'error' );
}

$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list';
$edit_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$row     = null;
if ( 'edit' === $action && $edit_id ) {
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . aim_table( 'profesores' ) . ' WHERE id = %d', $edit_id ), ARRAY_A );
}

$all_idiomas = $wpdb->get_results( 'SELECT * FROM ' . aim_table( 'idiomas' ) . ' ORDER BY nombre ASC', ARRAY_A );
$sel_idiomas = array();
if ( $row ) {
	$sel_idiomas = $wpdb->get_col( $wpdb->prepare( 'SELECT idioma_id FROM ' . aim_table( 'idiomas_profesores' ) . ' WHERE profesor_id = %d', (int) $row['id'] ) );
}

$list = new AIM_Profesores_List_Table();
$list->prepare_items();

?>
<div class="wrap aim-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Profesores', 'academia-idiomas-manager' ); ?></h1>
	<?php if ( 'edit' !== $action || ! $row ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-profesores&action=add' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Añadir', 'academia-idiomas-manager' ); ?></a>
	<?php endif; ?>
	<hr class="wp-header-end" />

	<?php if ( 'add' === $action || ( 'edit' === $action && $row ) ) : ?>
		<form method="post" class="aim-form">
			<?php wp_nonce_field( 'aim_save_profesor', 'aim_nonce' ); ?>
			<input type="hidden" name="aim_profesor_save" value="1" />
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
					<td><input name="telefono" id="aim_tel" type="text" class="regular-text" maxlength="20" value="<?php echo $row && $row['telefono'] ? esc_attr( $row['telefono'] ) : ''; ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Idiomas que imparte', 'academia-idiomas-manager' ); ?></th>
					<td>
						<?php if ( empty( $all_idiomas ) ) : ?>
							<p class="description"><?php esc_html_e( 'Primero crea idiomas en Idiomas y niveles.', 'academia-idiomas-manager' ); ?></p>
						<?php else : ?>
							<div class="aim-checkboxes">
								<?php foreach ( $all_idiomas as $idi ) : ?>
									<label style="display:block;margin-bottom:4px;">
										<input type="checkbox" name="idiomas[]" value="<?php echo esc_attr( (string) $idi['id'] ); ?>" <?php checked( in_array( (string) $idi['id'], array_map( 'strval', $sel_idiomas ), true ) ); ?> />
										<?php echo esc_html( $idi['nombre'] ); ?>
									</label>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Activo', 'academia-idiomas-manager' ); ?></th>
					<td><label><input type="checkbox" name="activo" value="1" <?php checked( ! $row || (int) $row['activo'] ); ?> /></label></td>
				</tr>
			</table>
			<?php submit_button( __( 'Guardar', 'academia-idiomas-manager' ) ); ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-profesores' ) ); ?>"><?php esc_html_e( 'Volver al listado', 'academia-idiomas-manager' ); ?></a>
		</form>
	<?php else : ?>
		<?php $list->display(); ?>
	<?php endif; ?>
</div>
