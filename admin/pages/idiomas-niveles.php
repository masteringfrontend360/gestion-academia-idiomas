<?php
/**
 * Idiomas y niveles en una sola pantalla (misma base de datos).
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

const AIM_PAGE_IDIOMAS_NIVELES = 'academia-idiomas-idiomas-niveles';

/**
 * Tabla idiomas.
 */
final class AIM_IN_Idiomas_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'idioma',
				'plural'   => 'idiomas',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'cb'     => '<input type="checkbox" />',
			'nombre' => __( 'Nombre', 'academia-idiomas-manager' ),
			'codigo' => __( 'Código', 'academia-idiomas-manager' ),
		);
	}

	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="idioma[]" value="%d" />', (int) $item['id'] );
	}

	protected function column_nombre( $item ) {
		$edit = add_query_arg(
			array(
				'page'       => AIM_PAGE_IDIOMAS_NIVELES,
				'action'     => 'edit',
				'aim_entity' => 'idioma',
				'id'         => (int) $item['id'],
			),
			admin_url( 'admin.php' )
		);
		$del = wp_nonce_url(
			add_query_arg(
				array(
					'page'       => AIM_PAGE_IDIOMAS_NIVELES,
					'action'     => 'delete',
					'aim_entity' => 'idioma',
					'id'         => (int) $item['id'],
				),
				admin_url( 'admin.php' )
			),
			'aim_delete_idioma_' . (int) $item['id']
		);
		$actions = array(
			'edit' => sprintf( '<a href="%s">%s</a>', esc_url( $edit ), esc_html__( 'Editar', 'academia-idiomas-manager' ) ),
			'del'  => sprintf( '<a href="%s" class="aim-link-danger">%s</a>', esc_url( $del ), esc_html__( 'Eliminar', 'academia-idiomas-manager' ) ),
		);
		return esc_html( $item['nombre'] ) . $this->row_actions( $actions );
	}

	protected function column_codigo( $item ) {
		return $item['codigo'] ? esc_html( $item['codigo'] ) : '—';
	}

	public function prepare_items() {
		global $wpdb;
		$table = aim_table( 'idiomas' );
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$this->items = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY nombre ASC", ARRAY_A );
	}

	public function no_items() {
		esc_html_e( 'No hay idiomas registrados.', 'academia-idiomas-manager' );
	}
}

/**
 * Tabla niveles.
 */
final class AIM_IN_Niveles_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'nivel',
				'plural'   => 'niveles',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'cb'     => '<input type="checkbox" />',
			'nombre' => __( 'Nombre', 'academia-idiomas-manager' ),
			'orden'  => __( 'Orden', 'academia-idiomas-manager' ),
		);
	}

	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="nivel[]" value="%d" />', (int) $item['id'] );
	}

	protected function column_nombre( $item ) {
		$edit = add_query_arg(
			array(
				'page'       => AIM_PAGE_IDIOMAS_NIVELES,
				'action'     => 'edit',
				'aim_entity' => 'nivel',
				'id'         => (int) $item['id'],
			),
			admin_url( 'admin.php' )
		);
		$del = wp_nonce_url(
			add_query_arg(
				array(
					'page'       => AIM_PAGE_IDIOMAS_NIVELES,
					'action'     => 'delete',
					'aim_entity' => 'nivel',
					'id'         => (int) $item['id'],
				),
				admin_url( 'admin.php' )
			),
			'aim_delete_nivel_' . (int) $item['id']
		);
		$actions = array(
			'edit' => sprintf( '<a href="%s">%s</a>', esc_url( $edit ), esc_html__( 'Editar', 'academia-idiomas-manager' ) ),
			'del'  => sprintf( '<a href="%s" class="aim-link-danger">%s</a>', esc_url( $del ), esc_html__( 'Eliminar', 'academia-idiomas-manager' ) ),
		);
		return esc_html( $item['nombre'] ) . $this->row_actions( $actions );
	}

	protected function column_orden( $item ) {
		return esc_html( (string) (int) $item['orden'] );
	}

	public function prepare_items() {
		global $wpdb;
		$table = aim_table( 'niveles' );
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$this->items = $wpdb->get_results( "SELECT * FROM {$table} ORDER BY orden ASC, nombre ASC", ARRAY_A );
	}

	public function no_items() {
		esc_html_e( 'No hay niveles registrados.', 'academia-idiomas-manager' );
	}
}

global $wpdb;

if ( isset( $_GET['action'], $_GET['id'], $_GET['aim_entity'] ) && 'delete' === $_GET['action'] ) {
	$id     = absint( $_GET['id'] );
	$entity = sanitize_key( wp_unslash( $_GET['aim_entity'] ) );
	if ( $id && 'idioma' === $entity && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'aim_delete_idioma_' . $id ) ) {
		$wpdb->delete( aim_table( 'idiomas' ), array( 'id' => $id ), array( '%d' ) );
		aim_admin_redirect_list( AIM_PAGE_IDIOMAS_NIVELES, 'deleted' );
	}
	if ( $id && 'nivel' === $entity && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'aim_delete_nivel_' . $id ) ) {
		$wpdb->delete( aim_table( 'niveles' ), array( 'id' => $id ), array( '%d' ) );
		aim_admin_redirect_list( AIM_PAGE_IDIOMAS_NIVELES, 'deleted' );
	}
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_idioma_save'] ) ) {
	check_admin_referer( 'aim_save_idioma', 'aim_nonce' );
	$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$nombre = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
	$codigo = isset( $_POST['codigo'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_POST['codigo'] ) ) ) : '';
	$codigo = strlen( $codigo ) > 5 ? substr( $codigo, 0, 5 ) : $codigo;
	$codigo = '' === $codigo ? null : $codigo;

	if ( $nombre ) {
		$data = array(
			'nombre' => $nombre,
			'codigo' => $codigo,
		);
		if ( $id ) {
			$wpdb->update( aim_table( 'idiomas' ), $data, array( 'id' => $id ), array( '%s', '%s' ), array( '%d' ) );
			aim_admin_redirect_list( AIM_PAGE_IDIOMAS_NIVELES, 'updated' );
		} else {
			$wpdb->insert( aim_table( 'idiomas' ), $data, array( '%s', '%s' ) );
			aim_admin_redirect_list( AIM_PAGE_IDIOMAS_NIVELES, 'added' );
		}
	}
	aim_admin_redirect_list( AIM_PAGE_IDIOMAS_NIVELES, 'error' );
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_nivel_save'] ) ) {
	check_admin_referer( 'aim_save_nivel', 'aim_nonce' );
	$id     = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$nombre = isset( $_POST['nombre'] ) ? sanitize_text_field( wp_unslash( $_POST['nombre'] ) ) : '';
	$orden  = isset( $_POST['orden'] ) ? (int) $_POST['orden'] : 0;

	if ( $nombre ) {
		$data = array(
			'nombre' => $nombre,
			'orden'  => $orden,
		);
		if ( $id ) {
			$wpdb->update( aim_table( 'niveles' ), $data, array( 'id' => $id ), array( '%s', '%d' ), array( '%d' ) );
			aim_admin_redirect_list( AIM_PAGE_IDIOMAS_NIVELES, 'updated' );
		} else {
			$wpdb->insert( aim_table( 'niveles' ), $data, array( '%s', '%d' ) );
			aim_admin_redirect_list( AIM_PAGE_IDIOMAS_NIVELES, 'added' );
		}
	}
	aim_admin_redirect_list( AIM_PAGE_IDIOMAS_NIVELES, 'error' );
}

$action   = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list';
$entity   = isset( $_GET['aim_entity'] ) ? sanitize_key( wp_unslash( $_GET['aim_entity'] ) ) : '';
$edit_id  = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$row_idi  = null;
$row_niv  = null;
if ( 'edit' === $action && 'idioma' === $entity && $edit_id ) {
	$row_idi = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . aim_table( 'idiomas' ) . ' WHERE id = %d', $edit_id ), ARRAY_A );
}
if ( 'edit' === $action && 'nivel' === $entity && $edit_id ) {
	$row_niv = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . aim_table( 'niveles' ) . ' WHERE id = %d', $edit_id ), ARRAY_A );
}

$list_idi = new AIM_IN_Idiomas_List_Table();
$list_idi->prepare_items();
$list_niv = new AIM_IN_Niveles_List_Table();
$list_niv->prepare_items();

$show_idioma_form = ( 'add' === $action && 'idioma' === $entity ) || ( 'edit' === $action && 'idioma' === $entity && $row_idi );
$show_nivel_form  = ( 'add' === $action && 'nivel' === $entity ) || ( 'edit' === $action && 'nivel' === $entity && $row_niv );

?>
<div class="wrap aim-wrap">
	<h1><?php esc_html_e( 'Idiomas y niveles', 'academia-idiomas-manager' ); ?></h1>
	<p class="description"><?php esc_html_e( 'Listados y formularios en la misma página. Los datos se guardan en tablas independientes.', 'academia-idiomas-manager' ); ?></p>

	<div class="aim-two-col aim-two-col--unified">
		<div class="aim-col">
			<h2><?php esc_html_e( 'Idiomas', 'academia-idiomas-manager' ); ?></h2>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIM_PAGE_IDIOMAS_NIVELES . '&action=add&aim_entity=idioma' ) ); ?>"><?php esc_html_e( 'Añadir idioma', 'academia-idiomas-manager' ); ?></a>
			<?php if ( $show_idioma_form ) : ?>
				<div class="aim-inline-form">
					<h3 class="aim-inline-form__title"><?php echo 'edit' === $action ? esc_html__( 'Editar idioma', 'academia-idiomas-manager' ) : esc_html__( 'Nuevo idioma', 'academia-idiomas-manager' ); ?></h3>
					<form method="post" class="aim-form aim-form--compact">
						<?php wp_nonce_field( 'aim_save_idioma', 'aim_nonce' ); ?>
						<input type="hidden" name="aim_idioma_save" value="1" />
						<?php if ( $row_idi ) : ?>
							<input type="hidden" name="id" value="<?php echo esc_attr( (string) $row_idi['id'] ); ?>" />
						<?php endif; ?>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="aim_nombre"><?php esc_html_e( 'Nombre', 'academia-idiomas-manager' ); ?></label></th>
								<td><input name="nombre" id="aim_nombre" type="text" class="regular-text" required value="<?php echo $row_idi ? esc_attr( $row_idi['nombre'] ) : ''; ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="aim_codigo"><?php esc_html_e( 'Código (EN, FR…)', 'academia-idiomas-manager' ); ?></label></th>
								<td><input name="codigo" id="aim_codigo" type="text" maxlength="5" class="small-text" value="<?php echo $row_idi && $row_idi['codigo'] ? esc_attr( $row_idi['codigo'] ) : ''; ?>" /></td>
							</tr>
						</table>
						<p>
							<?php submit_button( __( 'Guardar idioma', 'academia-idiomas-manager' ), 'primary', 'submit', false ); ?>
							<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIM_PAGE_IDIOMAS_NIVELES ) ); ?>"><?php esc_html_e( 'Cancelar', 'academia-idiomas-manager' ); ?></a>
						</p>
					</form>
				</div>
			<?php endif; ?>
			<?php $list_idi->display(); ?>
		</div>
		<div class="aim-col">
			<h2><?php esc_html_e( 'Niveles', 'academia-idiomas-manager' ); ?></h2>
			<a class="page-title-action" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIM_PAGE_IDIOMAS_NIVELES . '&action=add&aim_entity=nivel' ) ); ?>"><?php esc_html_e( 'Añadir nivel', 'academia-idiomas-manager' ); ?></a>
			<?php if ( $show_nivel_form ) : ?>
				<div class="aim-inline-form">
					<h3 class="aim-inline-form__title"><?php echo 'edit' === $action ? esc_html__( 'Editar nivel', 'academia-idiomas-manager' ) : esc_html__( 'Nuevo nivel', 'academia-idiomas-manager' ); ?></h3>
					<form method="post" class="aim-form aim-form--compact">
						<?php wp_nonce_field( 'aim_save_nivel', 'aim_nonce' ); ?>
						<input type="hidden" name="aim_nivel_save" value="1" />
						<?php if ( $row_niv ) : ?>
							<input type="hidden" name="id" value="<?php echo esc_attr( (string) $row_niv['id'] ); ?>" />
						<?php endif; ?>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><label for="aim_nombre_n"><?php esc_html_e( 'Nombre (A1, B2…)', 'academia-idiomas-manager' ); ?></label></th>
								<td><input name="nombre" id="aim_nombre_n" type="text" class="regular-text" required value="<?php echo $row_niv ? esc_attr( $row_niv['nombre'] ) : ''; ?>" /></td>
							</tr>
							<tr>
								<th scope="row"><label for="aim_orden"><?php esc_html_e( 'Orden', 'academia-idiomas-manager' ); ?></label></th>
								<td><input name="orden" id="aim_orden" type="number" class="small-text" value="<?php echo $row_niv ? esc_attr( (string) (int) $row_niv['orden'] ) : '0'; ?>" /></td>
							</tr>
						</table>
						<p>
							<?php submit_button( __( 'Guardar nivel', 'academia-idiomas-manager' ), 'primary', 'submit', false ); ?>
							<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=' . AIM_PAGE_IDIOMAS_NIVELES ) ); ?>"><?php esc_html_e( 'Cancelar', 'academia-idiomas-manager' ); ?></a>
						</p>
					</form>
				</div>
			<?php endif; ?>
			<?php $list_niv->display(); ?>
		</div>
	</div>
</div>
