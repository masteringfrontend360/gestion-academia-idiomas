<?php
/**
 * Horarios: listado con grupos asignados, edición y alta masiva de franjas.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

final class AIM_Horarios_List_Table extends WP_List_Table {

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'horario',
				'plural'   => 'horarios',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'cb'         => '<input type="checkbox" />',
			'dia_semana' => __( 'Día', 'academia-idiomas-manager' ),
			'franja'     => __( 'Franja', 'academia-idiomas-manager' ),
			'grupos'     => __( 'Grupos', 'academia-idiomas-manager' ),
		);
	}

	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="horario[]" value="%d" />', (int) $item['id'] );
	}

	protected function column_dia_semana( $item ) {
		$edit = add_query_arg(
			array( 'page' => 'academia-idiomas-horarios', 'action' => 'edit', 'id' => (int) $item['id'] ),
			admin_url( 'admin.php' )
		);
		$del = wp_nonce_url(
			add_query_arg(
				array( 'page' => 'academia-idiomas-horarios', 'action' => 'delete', 'id' => (int) $item['id'] ),
				admin_url( 'admin.php' )
			),
			'aim_delete_horario_' . (int) $item['id']
		);
		$actions = array(
			'edit' => sprintf( '<a href="%s">%s</a>', esc_url( $edit ), esc_html__( 'Editar', 'academia-idiomas-manager' ) ),
			'del'  => sprintf( '<a href="%s" class="aim-link-danger">%s</a>', esc_url( $del ), esc_html__( 'Eliminar', 'academia-idiomas-manager' ) ),
		);
		$dia = aim_weekday_label( (int) $item['dia_semana'] );
		return esc_html( $dia ) . $this->row_actions( $actions );
	}

	protected function column_franja( $item ) {
		return esc_html( $item['hora_inicio'] . ' – ' . $item['hora_fin'] );
	}

	protected function column_grupos( $item ) {
		$txt = isset( $item['grupos_txt'] ) ? trim( (string) $item['grupos_txt'] ) : '';
		if ( '' === $txt ) {
			return '<span class="description">—</span>';
		}
		return esc_html( $txt );
	}

	public function prepare_items() {
		global $wpdb;
		$p     = $wpdb->prefix;
		$table = aim_table( 'horarios' );
		$this->_column_headers = array( $this->get_columns(), array(), array() );
		$sql     = "
			SELECT h.*, (
				SELECT GROUP_CONCAT(DISTINCT g.codigo ORDER BY g.codigo SEPARATOR ', ')
				FROM {$p}aim_grupos_horarios gh
				INNER JOIN {$p}aim_grupos g ON g.id = gh.grupo_id
				WHERE gh.horario_id = h.id
			) AS grupos_txt
			FROM {$table} h
			ORDER BY h.dia_semana ASC, h.hora_inicio ASC
		";
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		$this->items = $wpdb->get_results( $sql, ARRAY_A );
	}

	public function no_items() {
		esc_html_e( 'No hay franjas horarias. Usa el formulario inferior para añadir una o varias a la vez.', 'academia-idiomas-manager' );
	}
}

global $wpdb;

if ( isset( $_GET['action'], $_GET['id'] ) && 'delete' === $_GET['action'] ) {
	$id = absint( $_GET['id'] );
	if ( $id && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'aim_delete_horario_' . $id ) ) {
		$wpdb->delete( aim_table( 'grupos_horarios' ), array( 'horario_id' => $id ), array( '%d' ) );
		$wpdb->delete( aim_table( 'horarios' ), array( 'id' => $id ), array( '%d' ) );
		aim_admin_redirect_list( 'academia-idiomas-horarios', 'deleted' );
	}
}

if ( isset( $_GET['action'] ) && 'delete_cal_cierre' === sanitize_key( wp_unslash( $_GET['action'] ) ) && ! empty( $_GET['cal_fecha'] ) && aim_current_user_can_manage() ) {
	$fecha = sanitize_text_field( wp_unslash( $_GET['cal_fecha'] ) );
	$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) );
	if ( aim_cal_is_valid_date( $fecha ) && wp_verify_nonce( $nonce, 'aim_del_cal_cierre_' . $fecha ) ) {
		$wpdb->delete( aim_table( 'calendario_cierre' ), array( 'fecha' => $fecha ), array( '%s' ) );
		aim_admin_redirect_list( 'academia-idiomas-horarios', 'deleted', aim_cal_month_nav_query_for_redirect() );
	}
}

if ( isset( $_GET['action'] ) && 'delete_cal_suspend' === sanitize_key( wp_unslash( $_GET['action'] ) ) && ! empty( $_GET['cal_fecha'] ) && ! empty( $_GET['grupo_id'] ) && aim_current_user_can_manage() ) {
	$fecha = sanitize_text_field( wp_unslash( $_GET['cal_fecha'] ) );
	$gid   = absint( $_GET['grupo_id'] );
	$nonce = sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) );
	if ( $gid && aim_cal_is_valid_date( $fecha ) && wp_verify_nonce( $nonce, 'aim_del_cal_susp_' . $fecha . '_' . $gid ) ) {
		$wpdb->delete(
			aim_table( 'calendario_grupo_suspendido' ),
			array(
				'grupo_id' => $gid,
				'fecha'    => $fecha,
			),
			array( '%d', '%s' )
		);
		aim_admin_redirect_list( 'academia-idiomas-horarios', 'deleted', aim_cal_month_nav_query_for_redirect() );
	}
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_cal_cierre_save'] ) ) {
	check_admin_referer( 'aim_cal_cierre_save', 'aim_nonce' );
	if ( ! aim_current_user_can_manage() ) {
		wp_die( esc_html__( 'No tienes permisos.', 'academia-idiomas-manager' ) );
	}
	$fecha = isset( $_POST['cal_fecha'] ) ? sanitize_text_field( wp_unslash( $_POST['cal_fecha'] ) ) : '';
	if ( ! aim_cal_is_valid_date( $fecha ) ) {
		aim_admin_redirect_list( 'academia-idiomas-horarios', 'error', aim_cal_month_nav_query_for_redirect() );
	}
	$tipos_keys = array_keys( aim_cal_tipos_cierre() );
	$tipo       = isset( $_POST['cal_tipo'] ) ? sanitize_key( wp_unslash( $_POST['cal_tipo'] ) ) : 'cierre';
	if ( ! in_array( $tipo, $tipos_keys, true ) ) {
		$tipo = 'cierre';
	}
	$titulo = isset( $_POST['cal_titulo'] ) ? sanitize_text_field( wp_unslash( $_POST['cal_titulo'] ) ) : '';
	$notas  = isset( $_POST['cal_notas'] ) ? sanitize_textarea_field( wp_unslash( $_POST['cal_notas'] ) ) : '';
	$wpdb->replace(
		aim_table( 'calendario_cierre' ),
		array(
			'fecha'  => $fecha,
			'tipo'   => $tipo,
			'titulo' => '' !== $titulo ? $titulo : null,
			'notas'  => '' !== $notas ? $notas : null,
		),
		array( '%s', '%s', '%s', '%s' )
	);
	$extra = aim_cal_month_nav_query_for_redirect();
	if ( empty( $extra ) ) {
		$parts = explode( '-', $fecha );
		if ( count( $parts ) === 3 ) {
			$extra = array(
				'aim_cal_y' => $parts[0],
				'aim_cal_m' => (string) (int) $parts[1],
			);
		}
	}
	aim_admin_redirect_list( 'academia-idiomas-horarios', 'saved', $extra );
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_cal_suspend_save'] ) ) {
	check_admin_referer( 'aim_cal_suspend_save', 'aim_nonce' );
	if ( ! aim_current_user_can_manage() ) {
		wp_die( esc_html__( 'No tienes permisos.', 'academia-idiomas-manager' ) );
	}
	$fecha = isset( $_POST['cal_suspend_fecha'] ) ? sanitize_text_field( wp_unslash( $_POST['cal_suspend_fecha'] ) ) : '';
	if ( ! aim_cal_is_valid_date( $fecha ) ) {
		aim_admin_redirect_list( 'academia-idiomas-horarios', 'error', aim_cal_month_nav_query_for_redirect() );
	}
	$ids = array();
	if ( isset( $_POST['cal_suspend_grupos'] ) && is_array( $_POST['cal_suspend_grupos'] ) ) {
		$ids = array_map( 'absint', wp_unslash( $_POST['cal_suspend_grupos'] ) );
		$ids = array_values( array_filter( array_unique( $ids ) ) );
	}
	$wpdb->delete( aim_table( 'calendario_grupo_suspendido' ), array( 'fecha' => $fecha ), array( '%s' ) );
	foreach ( $ids as $gid ) {
		if ( $gid > 0 ) {
			$wpdb->insert(
				aim_table( 'calendario_grupo_suspendido' ),
				array(
					'grupo_id' => $gid,
					'fecha'    => $fecha,
				),
				array( '%d', '%s' )
			);
		}
	}
	$extra = aim_cal_month_nav_query_for_redirect();
	if ( empty( $extra ) ) {
		$parts = explode( '-', $fecha );
		if ( count( $parts ) === 3 ) {
			$extra = array(
				'aim_cal_y' => $parts[0],
				'aim_cal_m' => (string) (int) $parts[1],
			);
		}
	}
	aim_admin_redirect_list( 'academia-idiomas-horarios', 'saved', $extra );
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_horario_bulk_save'] ) ) {
	check_admin_referer( 'aim_save_horarios_bulk', 'aim_nonce' );
	$dias = isset( $_POST['bulk_dia'] ) && is_array( $_POST['bulk_dia'] ) ? array_map( 'intval', wp_unslash( $_POST['bulk_dia'] ) ) : array();
	$inis = isset( $_POST['bulk_ini'] ) && is_array( $_POST['bulk_ini'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['bulk_ini'] ) ) : array();
	$fins = isset( $_POST['bulk_fin'] ) && is_array( $_POST['bulk_fin'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['bulk_fin'] ) ) : array();
	$n    = max( count( $dias ), count( $inis ), count( $fins ) );
	$ok   = 0;
	for ( $i = 0; $i < $n; $i++ ) {
		$dia = isset( $dias[ $i ] ) ? min( 7, max( 1, (int) $dias[ $i ] ) ) : 0;
		$ini = isset( $inis[ $i ] ) ? trim( (string) $inis[ $i ] ) : '';
		$fin = isset( $fins[ $i ] ) ? trim( (string) $fins[ $i ] ) : '';
		if ( ! $dia || '' === $ini || '' === $fin ) {
			continue;
		}
		$wpdb->insert(
			aim_table( 'horarios' ),
			array(
				'dia_semana'  => $dia,
				'hora_inicio' => $ini,
				'hora_fin'    => $fin,
			),
			array( '%d', '%s', '%s' )
		);
		++$ok;
	}
	if ( $ok > 0 ) {
		aim_admin_redirect_list(
			'academia-idiomas-horarios',
			'saved_bulk',
			array( 'aim_section' => 'bulk' )
		);
	}
	aim_admin_redirect_list( 'academia-idiomas-horarios', 'error', array( 'aim_section' => 'bulk' ) );
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_horario_save'] ) ) {
	check_admin_referer( 'aim_save_horario', 'aim_nonce' );
	$id  = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$dia = isset( $_POST['dia_semana'] ) ? min( 7, max( 1, (int) $_POST['dia_semana'] ) ) : 1;
	$ini = isset( $_POST['hora_inicio'] ) ? sanitize_text_field( wp_unslash( $_POST['hora_inicio'] ) ) : '';
	$fin = isset( $_POST['hora_fin'] ) ? sanitize_text_field( wp_unslash( $_POST['hora_fin'] ) ) : '';

	if ( $ini && $fin ) {
		$data = array(
			'dia_semana'  => $dia,
			'hora_inicio' => $ini,
			'hora_fin'    => $fin,
		);
		if ( $id ) {
			$wpdb->update( aim_table( 'horarios' ), $data, array( 'id' => $id ), array( '%d', '%s', '%s' ), array( '%d' ) );
			aim_admin_redirect_list( 'academia-idiomas-horarios', 'updated' );
		} else {
			$wpdb->insert( aim_table( 'horarios' ), $data, array( '%d', '%s', '%s' ) );
			aim_admin_redirect_list( 'academia-idiomas-horarios', 'added' );
		}
	}
	aim_admin_redirect_list( 'academia-idiomas-horarios', 'error' );
}

$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list';
$edit_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$row     = null;
if ( 'edit' === $action && $edit_id ) {
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . aim_table( 'horarios' ) . ' WHERE id = %d', $edit_id ), ARRAY_A );
}

$list = new AIM_Horarios_List_Table();
$list->prepare_items();

$bulk_rows = 6;
if ( isset( $_GET['aim_section'] ) && 'bulk' === sanitize_key( wp_unslash( $_GET['aim_section'] ) ) ) {
	$bulk_rows = 8;
}

try {
	$tz_h = wp_timezone();
} catch ( Exception $e ) {
	$tz_h = new DateTimeZone( 'UTC' );
}
$now_h = new DateTimeImmutable( 'now', $tz_h );
$cal_y = isset( $_GET['aim_cal_y'] ) ? absint( wp_unslash( $_GET['aim_cal_y'] ) ) : (int) $now_h->format( 'Y' );
$cal_m = isset( $_GET['aim_cal_m'] ) ? min( 12, max( 1, absint( wp_unslash( $_GET['aim_cal_m'] ) ) ) ) : (int) $now_h->format( 'n' );
if ( $cal_y < 1970 ) {
	$cal_y = (int) $now_h->format( 'Y' );
}

?>
<div class="wrap aim-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Horarios', 'academia-idiomas-manager' ); ?></h1>
	<hr class="wp-header-end" />
	<p class="description"><?php esc_html_e( 'Las franjas se enlazan a los grupos desde la pantalla Grupos. Aquí ves qué grupos usan cada franja.', 'academia-idiomas-manager' ); ?></p>

	<h2><?php esc_html_e( 'Calendario académico', 'academia-idiomas-manager' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Cierres del centro (todos los grupos), suspensiones puntuales por grupo y vista de sesiones previstas según el horario semanal.', 'academia-idiomas-manager' ); ?></p>
	<?php aim_cal_render_month_block( $cal_y, $cal_m, 'academia-idiomas-horarios', true ); ?>

	<?php if ( 'edit' === $action && $row ) : ?>
		<div class="aim-inline-form">
			<h2 class="aim-inline-form__title"><?php esc_html_e( 'Editar franja', 'academia-idiomas-manager' ); ?></h2>
			<form method="post" class="aim-form aim-form--compact">
				<?php wp_nonce_field( 'aim_save_horario', 'aim_nonce' ); ?>
				<input type="hidden" name="aim_horario_save" value="1" />
				<input type="hidden" name="id" value="<?php echo esc_attr( (string) $row['id'] ); ?>" />
				<table class="form-table" role="presentation">
					<tr>
						<th scope="row"><label for="aim_dia"><?php esc_html_e( 'Día (1=Lunes … 7=Domingo)', 'academia-idiomas-manager' ); ?></label></th>
						<td>
							<select name="dia_semana" id="aim_dia">
								<?php foreach ( aim_weekdays() as $n => $lab ) : ?>
									<option value="<?php echo esc_attr( (string) $n ); ?>" <?php selected( (int) $row['dia_semana'], $n ); ?>><?php echo esc_html( $lab ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
					</tr>
					<tr>
						<th scope="row"><label for="aim_hi"><?php esc_html_e( 'Hora inicio', 'academia-idiomas-manager' ); ?></label></th>
						<td><input name="hora_inicio" id="aim_hi" type="time" required value="<?php echo esc_attr( substr( $row['hora_inicio'], 0, 5 ) ); ?>" /></td>
					</tr>
					<tr>
						<th scope="row"><label for="aim_hf"><?php esc_html_e( 'Hora fin', 'academia-idiomas-manager' ); ?></label></th>
						<td><input name="hora_fin" id="aim_hf" type="time" required value="<?php echo esc_attr( substr( $row['hora_fin'], 0, 5 ) ); ?>" /></td>
					</tr>
				</table>
				<p>
					<?php submit_button( __( 'Guardar cambios', 'academia-idiomas-manager' ), 'primary', 'aim_horario_edit_go', false ); ?>
					<a class="button" href="<?php echo esc_url( add_query_arg( array( 'page' => 'academia-idiomas-horarios', 'aim_cal_y' => $cal_y, 'aim_cal_m' => $cal_m ), admin_url( 'admin.php' ) ) ); ?>"><?php esc_html_e( 'Cancelar', 'academia-idiomas-manager' ); ?></a>
				</p>
			</form>
		</div>
	<?php endif; ?>

	<h2><?php esc_html_e( 'Franjas existentes', 'academia-idiomas-manager' ); ?></h2>
	<?php $list->display(); ?>

	<hr />
	<h2 id="aim-bulk-franjas"><?php esc_html_e( 'Añadir varias franjas a la vez', 'academia-idiomas-manager' ); ?></h2>
	<p class="description"><?php esc_html_e( 'Completa solo las filas que necesites. Las vacías se ignoran.', 'academia-idiomas-manager' ); ?></p>
	<form method="post" class="aim-form aim-bulk-horarios-form">
		<?php wp_nonce_field( 'aim_save_horarios_bulk', 'aim_nonce' ); ?>
		<input type="hidden" name="aim_horario_bulk_save" value="1" />
		<table class="widefat striped" id="aim-bulk-horarios-table">
			<thead>
				<tr>
					<th><?php esc_html_e( 'Día', 'academia-idiomas-manager' ); ?></th>
					<th><?php esc_html_e( 'Hora inicio', 'academia-idiomas-manager' ); ?></th>
					<th><?php esc_html_e( 'Hora fin', 'academia-idiomas-manager' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<?php for ( $r = 0; $r < $bulk_rows; $r++ ) : ?>
					<tr class="aim-bulk-row">
						<td>
							<select name="bulk_dia[]">
								<?php foreach ( aim_weekdays() as $n => $lab ) : ?>
									<option value="<?php echo esc_attr( (string) $n ); ?>"><?php echo esc_html( $lab ); ?></option>
								<?php endforeach; ?>
							</select>
						</td>
						<td><input type="time" name="bulk_ini[]" value="" /></td>
						<td><input type="time" name="bulk_fin[]" value="" /></td>
					</tr>
				<?php endfor; ?>
			</tbody>
		</table>
		<p>
			<button type="button" class="button" id="aim-horarios-add-row"><?php esc_html_e( 'Añadir otra fila', 'academia-idiomas-manager' ); ?></button>
		</p>
		<?php submit_button( __( 'Guardar todas las franjas válidas', 'academia-idiomas-manager' ), 'primary', 'aim_horario_bulk_go', false ); ?>
	</form>
</div>
