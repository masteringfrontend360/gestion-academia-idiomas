<?php
/**
 * Matrículas: alta, baja y filtros.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

final class AIM_Matriculas_List_Table extends WP_List_Table {

	/**
	 * @var array<string, mixed>
	 */
	private $filters = array();

	/**
	 * @param array<string, mixed> $filters Filtros.
	 */
	public function set_filters( array $filters ) {
		$this->filters = $filters;
	}

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'matricula',
				'plural'   => 'matriculas',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'cb'       => '<input type="checkbox" />',
			'alumno'   => __( 'Alumno/a', 'academia-idiomas-manager' ),
			'grupo'    => __( 'Grupo', 'academia-idiomas-manager' ),
			'fecha'    => __( 'Fecha matrícula', 'academia-idiomas-manager' ),
			'estado'   => __( 'Estado', 'academia-idiomas-manager' ),
		);
	}

	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="matricula[]" value="%d" />', (int) $item['id'] );
	}

	protected function column_alumno( $item ) {
		$del = wp_nonce_url(
			add_query_arg(
				array( 'page' => 'academia-idiomas-matriculas', 'action' => 'delete', 'id' => (int) $item['id'] ),
				admin_url( 'admin.php' )
			),
			'aim_delete_matricula_' . (int) $item['id']
		);
		$actions = array(
			'del' => sprintf( '<a href="%s" class="aim-link-danger">%s</a>', esc_url( $del ), esc_html__( 'Eliminar', 'academia-idiomas-manager' ) ),
		);
		if ( 'activo' === $item['estado'] ) {
			$baja = wp_nonce_url(
				add_query_arg(
					array( 'page' => 'academia-idiomas-matriculas', 'action' => 'baja', 'id' => (int) $item['id'] ),
					admin_url( 'admin.php' )
				),
				'aim_baja_matricula_' . (int) $item['id']
			);
			$actions['baja'] = sprintf( '<a href="%s">%s</a>', esc_url( $baja ), esc_html__( 'Dar de baja', 'academia-idiomas-manager' ) );
		}
		return esc_html( $item['alumno'] ) . $this->row_actions( $actions );
	}

	protected function column_grupo( $item ) {
		return esc_html( $item['grupo'] );
	}

	protected function column_fecha( $item ) {
		return esc_html( $item['fecha_matricula'] );
	}

	protected function column_estado( $item ) {
		$labels = aim_matricula_estados();
		$lab    = $labels[ $item['estado'] ] ?? $item['estado'];
		return esc_html( $lab );
	}

	public function prepare_items() {
		global $wpdb;
		$p = $wpdb->prefix;

		$where  = array( '1=1' );
		$params = array();

		if ( ! empty( $this->filters['grupo'] ) ) {
			$where[]  = 'm.grupo_id = %d';
			$params[] = (int) $this->filters['grupo'];
		}
		if ( ! empty( $this->filters['estado'] ) ) {
			$where[]  = 'm.estado = %s';
			$params[] = $this->filters['estado'];
		}
		if ( ! empty( $this->filters['idioma'] ) ) {
			$where[]  = 'g.idioma_id = %d';
			$params[] = (int) $this->filters['idioma'];
		}

		$sql = "
			SELECT m.*,
				CONCAT(TRIM(a.nombre),' ',TRIM(a.apellidos)) AS alumno,
				CONCAT(g.codigo,' — ',i.nombre) AS grupo
			FROM {$p}aim_matriculas m
			INNER JOIN {$p}aim_alumnos a ON a.id = m.alumno_id
			INNER JOIN {$p}aim_grupos g ON g.id = m.grupo_id
			INNER JOIN {$p}aim_idiomas i ON i.id = g.idioma_id
			WHERE " . implode( ' AND ', $where ) . '
			ORDER BY m.fecha_matricula DESC
		';

		$this->_column_headers = array( $this->get_columns(), array(), array() );

		if ( $params ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$this->items = $wpdb->get_results( $wpdb->prepare( $sql, $params ), ARRAY_A );
		} else {
			// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
			$this->items = $wpdb->get_results( $sql, ARRAY_A );
		}
	}

	public function no_items() {
		esc_html_e( 'No hay matrículas con estos filtros.', 'academia-idiomas-manager' );
	}
}

global $wpdb;

if ( isset( $_GET['action'], $_GET['id'] ) && 'delete' === $_GET['action'] ) {
	$id = absint( $_GET['id'] );
	if ( $id && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'aim_delete_matricula_' . $id ) ) {
		$wpdb->delete( aim_table( 'matriculas' ), array( 'id' => $id ), array( '%d' ) );
		aim_admin_redirect_list( 'academia-idiomas-matriculas', 'deleted' );
	}
}

if ( isset( $_GET['action'], $_GET['id'] ) && 'baja' === $_GET['action'] ) {
	$id = absint( $_GET['id'] );
	if ( $id && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'aim_baja_matricula_' . $id ) ) {
		$wpdb->update(
			aim_table( 'matriculas' ),
			array( 'estado' => 'baja' ),
			array( 'id' => $id ),
			array( '%s' ),
			array( '%d' )
		);
		aim_admin_redirect_list( 'academia-idiomas-matriculas', 'updated' );
	}
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_matricula_save'] ) ) {
	check_admin_referer( 'aim_save_matricula', 'aim_nonce' );
	$alumno_id = isset( $_POST['alumno_id'] ) ? absint( $_POST['alumno_id'] ) : 0;
	$grupo_id  = isset( $_POST['grupo_id'] ) ? absint( $_POST['grupo_id'] ) : 0;
	$estado    = isset( $_POST['estado'] ) ? sanitize_key( wp_unslash( $_POST['estado'] ) ) : 'activo';
	if ( ! in_array( $estado, array( 'activo', 'baja', 'suspendido' ), true ) ) {
		$estado = 'activo';
	}

	if ( $alumno_id && $grupo_id ) {
		$dup = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT id FROM ' . aim_table( 'matriculas' ) . ' WHERE alumno_id = %d AND grupo_id = %d',
				$alumno_id,
				$grupo_id
			)
		);
		if ( $dup ) {
			aim_admin_redirect_list( 'academia-idiomas-matriculas', 'error' );
		}
		$wpdb->insert(
			aim_table( 'matriculas' ),
			array(
				'alumno_id'       => $alumno_id,
				'grupo_id'        => $grupo_id,
				'estado'          => $estado,
				'fecha_matricula' => current_time( 'mysql' ),
			),
			array( '%d', '%d', '%s', '%s' )
		);
		aim_admin_redirect_list( 'academia-idiomas-matriculas', 'added' );
	}
	aim_admin_redirect_list( 'academia-idiomas-matriculas', 'error' );
}

$filters = array(
	'grupo'  => isset( $_GET['f_grupo'] ) ? absint( $_GET['f_grupo'] ) : 0,
	'estado' => isset( $_GET['f_estado'] ) ? sanitize_key( wp_unslash( $_GET['f_estado'] ) ) : '',
	'idioma' => isset( $_GET['f_idioma'] ) ? absint( $_GET['f_idioma'] ) : 0,
);

$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list';

$alumnos = $wpdb->get_results( 'SELECT * FROM ' . aim_table( 'alumnos' ) . ' WHERE activo = 1 ORDER BY apellidos ASC', ARRAY_A );
$grupos  = $wpdb->get_results(
	'SELECT g.id, g.codigo, i.nombre AS idioma FROM ' . aim_table( 'grupos' ) . ' g INNER JOIN ' . aim_table( 'idiomas' ) . ' i ON i.id = g.idioma_id WHERE g.activo = 1 ORDER BY g.codigo ASC',
	ARRAY_A
);
$idiomas = $wpdb->get_results( 'SELECT * FROM ' . aim_table( 'idiomas' ) . ' ORDER BY nombre ASC', ARRAY_A );

$list = new AIM_Matriculas_List_Table();
$list->set_filters( $filters );
$list->prepare_items();

?>
<div class="wrap aim-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Matrículas', 'academia-idiomas-manager' ); ?></h1>
	<?php if ( 'add' !== $action ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-matriculas&action=add' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Nueva matrícula', 'academia-idiomas-manager' ); ?></a>
	<?php endif; ?>
	<hr class="wp-header-end" />

	<?php if ( 'list' === $action ) : ?>
		<form method="get" class="aim-filters">
			<input type="hidden" name="page" value="academia-idiomas-matriculas" />
			<select name="f_grupo">
				<option value="0"><?php esc_html_e( 'Todos los grupos', 'academia-idiomas-manager' ); ?></option>
				<?php foreach ( $grupos as $g ) : ?>
					<option value="<?php echo esc_attr( (string) $g['id'] ); ?>" <?php selected( $filters['grupo'], (int) $g['id'] ); ?>><?php echo esc_html( $g['codigo'] . ' — ' . $g['idioma'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="f_idioma">
				<option value="0"><?php esc_html_e( 'Todos los idiomas', 'academia-idiomas-manager' ); ?></option>
				<?php foreach ( $idiomas as $i ) : ?>
					<option value="<?php echo esc_attr( (string) $i['id'] ); ?>" <?php selected( $filters['idioma'], (int) $i['id'] ); ?>><?php echo esc_html( $i['nombre'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="f_estado">
				<option value=""><?php esc_html_e( 'Todos los estados', 'academia-idiomas-manager' ); ?></option>
				<?php foreach ( aim_matricula_estados() as $k => $lab ) : ?>
					<option value="<?php echo esc_attr( $k ); ?>" <?php selected( $filters['estado'], $k ); ?>><?php echo esc_html( $lab ); ?></option>
				<?php endforeach; ?>
			</select>
			<?php submit_button( __( 'Filtrar', 'academia-idiomas-manager' ), 'secondary', '', false ); ?>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-matriculas' ) ); ?>"><?php esc_html_e( 'Limpiar', 'academia-idiomas-manager' ); ?></a>
		</form>
	<?php endif; ?>

	<?php if ( 'add' === $action ) : ?>
		<h2><?php esc_html_e( 'Nueva matrícula', 'academia-idiomas-manager' ); ?></h2>
		<form method="post" class="aim-form">
			<?php wp_nonce_field( 'aim_save_matricula', 'aim_nonce' ); ?>
			<input type="hidden" name="aim_matricula_save" value="1" />
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="aim_alu"><?php esc_html_e( 'Alumno/a', 'academia-idiomas-manager' ); ?></label></th>
					<td>
						<select name="alumno_id" id="aim_alu" required>
							<?php foreach ( $alumnos as $a ) : ?>
								<option value="<?php echo esc_attr( (string) $a['id'] ); ?>"><?php echo esc_html( trim( $a['apellidos'] . ', ' . $a['nombre'] ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="aim_grupo"><?php esc_html_e( 'Grupo', 'academia-idiomas-manager' ); ?></label></th>
					<td>
						<select name="grupo_id" id="aim_grupo" required>
							<?php foreach ( $grupos as $g ) : ?>
								<option value="<?php echo esc_attr( (string) $g['id'] ); ?>"><?php echo esc_html( $g['codigo'] . ' — ' . $g['idioma'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="aim_est"><?php esc_html_e( 'Estado inicial', 'academia-idiomas-manager' ); ?></label></th>
					<td>
						<select name="estado" id="aim_est">
							<?php foreach ( aim_matricula_estados() as $k => $lab ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $lab ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
			</table>
			<?php submit_button( __( 'Crear matrícula', 'academia-idiomas-manager' ) ); ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-matriculas' ) ); ?>"><?php esc_html_e( 'Cancelar', 'academia-idiomas-manager' ); ?></a>
		</form>
	<?php else : ?>
		<?php $list->display(); ?>
	<?php endif; ?>
</div>
