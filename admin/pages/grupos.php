<?php
/**
 * CRUD Grupos, filtros, ocupación y horarios asignados.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

final class AIM_Grupos_List_Table extends WP_List_Table {

	/**
	 * @var array<string, mixed>
	 */
	private $filters = array();

	/**
	 * @param array<string, mixed> $filters Filtros GET.
	 */
	public function set_filters( array $filters ) {
		$this->filters = $filters;
	}

	public function __construct() {
		parent::__construct(
			array(
				'singular' => 'grupo',
				'plural'   => 'grupos',
				'ajax'     => false,
			)
		);
	}

	public function get_columns() {
		return array(
			'cb'        => '<input type="checkbox" />',
			'color'     => '',
			'codigo'    => __( 'Código', 'academia-idiomas-manager' ),
			'combo'     => __( 'Idioma / Nivel / Curso', 'academia-idiomas-manager' ),
			'profesor'  => __( 'Profesor', 'academia-idiomas-manager' ),
			'aula'      => __( 'Aula', 'academia-idiomas-manager' ),
			'ocupacion' => __( 'Ocupación', 'academia-idiomas-manager' ),
			'activo'    => __( 'Activo', 'academia-idiomas-manager' ),
		);
	}

	protected function column_cb( $item ) {
		return sprintf( '<input type="checkbox" name="grupo[]" value="%d" />', (int) $item['id'] );
	}

	protected function column_color( $item ) {
		$c = $item['color'] ?? '';
		if ( $c && preg_match( '/^#[0-9A-Fa-f]{6}$/', $c ) ) {
			return '<span class="aim-swatch" style="background:' . esc_attr( $c ) . ';" title="' . esc_attr( $c ) . '"></span>';
		}
		return '—';
	}

	protected function column_codigo( $item ) {
		$edit = add_query_arg(
			array( 'page' => 'academia-idiomas-grupos', 'action' => 'edit', 'id' => (int) $item['id'] ),
			admin_url( 'admin.php' )
		);
		$del = wp_nonce_url(
			add_query_arg(
				array( 'page' => 'academia-idiomas-grupos', 'action' => 'delete', 'id' => (int) $item['id'] ),
				admin_url( 'admin.php' )
			),
			'aim_delete_grupo_' . (int) $item['id']
		);
		$actions = array(
			'edit' => sprintf( '<a href="%s">%s</a>', esc_url( $edit ), esc_html__( 'Editar', 'academia-idiomas-manager' ) ),
			'del'  => sprintf( '<a href="%s" class="aim-link-danger">%s</a>', esc_url( $del ), esc_html__( 'Eliminar', 'academia-idiomas-manager' ) ),
		);
		return esc_html( $item['codigo'] ) . $this->row_actions( $actions );
	}

	protected function column_combo( $item ) {
		return esc_html( $item['idioma'] . ' · ' . $item['nivel'] . ' · ' . $item['curso'] );
	}

	protected function column_profesor( $item ) {
		return esc_html( $item['profesor'] );
	}

	protected function column_aula( $item ) {
		return esc_html( $item['aula'] );
	}

	protected function column_ocupacion( $item ) {
		$oc = (int) $item['ocupadas'];
		$tot = (int) $item['plazas_total'];
		$class = $oc >= $tot ? 'aim-badge aim-badge-full' : 'aim-badge';
		return '<span class="' . esc_attr( $class ) . '">' . esc_html( (string) $oc . ' / ' . (string) $tot ) . '</span>';
	}

	protected function column_activo( $item ) {
		return (int) $item['activo'] ? '✓' : '—';
	}

	public function prepare_items() {
		global $wpdb;
		$p = $wpdb->prefix;

		$where = array( '1=1' );
		$params = array();

		if ( ! empty( $this->filters['idioma'] ) ) {
			$where[] = 'g.idioma_id = %d';
			$params[] = (int) $this->filters['idioma'];
		}
		if ( ! empty( $this->filters['nivel'] ) ) {
			$where[] = 'g.nivel_id = %d';
			$params[] = (int) $this->filters['nivel'];
		}
		if ( ! empty( $this->filters['curso'] ) ) {
			$where[] = 'g.curso_escolar_id = %d';
			$params[] = (int) $this->filters['curso'];
		}
		if ( ! empty( $this->filters['profesor'] ) ) {
			$where[] = 'g.profesor_id = %d';
			$params[] = (int) $this->filters['profesor'];
		}
		if ( '' !== ( $this->filters['activo'] ?? '' ) && null !== ( $this->filters['activo'] ?? null ) ) {
			$where[] = 'g.activo = %d';
			$params[] = (int) $this->filters['activo'];
		}

		$sql = "
			SELECT g.*, i.nombre AS idioma, n.nombre AS nivel, c.nombre AS curso,
				CONCAT(TRIM(p.nombre),' ',TRIM(p.apellidos)) AS profesor,
				a.nombre AS aula,
				(SELECT COUNT(*) FROM {$p}aim_matriculas m WHERE m.grupo_id = g.id AND m.estado = 'activo') AS ocupadas
			FROM {$p}aim_grupos g
			INNER JOIN {$p}aim_idiomas i ON i.id = g.idioma_id
			INNER JOIN {$p}aim_niveles n ON n.id = g.nivel_id
			INNER JOIN {$p}aim_cursos_escolares c ON c.id = g.curso_escolar_id
			INNER JOIN {$p}aim_profesores p ON p.id = g.profesor_id
			INNER JOIN {$p}aim_aulas a ON a.id = g.aula_id
			WHERE " . implode( ' AND ', $where ) . '
			ORDER BY g.codigo ASC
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
		esc_html_e( 'No hay grupos con los filtros seleccionados.', 'academia-idiomas-manager' );
	}
}

global $wpdb;

if ( isset( $_GET['action'], $_GET['id'] ) && 'delete' === $_GET['action'] ) {
	$id = absint( $_GET['id'] );
	if ( $id && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ?? '' ) ), 'aim_delete_grupo_' . $id ) ) {
		$wpdb->delete( aim_table( 'matriculas' ), array( 'grupo_id' => $id ), array( '%d' ) );
		$wpdb->delete( aim_table( 'grupos_horarios' ), array( 'grupo_id' => $id ), array( '%d' ) );
		$wpdb->delete( aim_table( 'grupos' ), array( 'id' => $id ), array( '%d' ) );
		aim_admin_redirect_list( 'academia-idiomas-grupos', 'deleted' );
	}
}

if ( 'POST' === $_SERVER['REQUEST_METHOD'] && isset( $_POST['aim_grupo_save'] ) ) {
	check_admin_referer( 'aim_save_grupo', 'aim_nonce' );
	$id          = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
	$codigo      = isset( $_POST['codigo'] ) ? sanitize_text_field( wp_unslash( $_POST['codigo'] ) ) : '';
	$idioma_id   = isset( $_POST['idioma_id'] ) ? absint( $_POST['idioma_id'] ) : 0;
	$nivel_id    = isset( $_POST['nivel_id'] ) ? absint( $_POST['nivel_id'] ) : 0;
	$curso_id    = isset( $_POST['curso_escolar_id'] ) ? absint( $_POST['curso_escolar_id'] ) : 0;
	$profesor_id = isset( $_POST['profesor_id'] ) ? absint( $_POST['profesor_id'] ) : 0;
	$aula_id     = isset( $_POST['aula_id'] ) ? absint( $_POST['aula_id'] ) : 0;
	$plazas      = isset( $_POST['plazas_total'] ) ? max( 1, (int) $_POST['plazas_total'] ) : 12;
	$color       = isset( $_POST['color'] ) ? aim_sanitize_hex_color_lenient( wp_unslash( $_POST['color'] ) ) : '';
	$color       = $color ? $color : null;
	$activo      = ! empty( $_POST['activo'] ) ? 1 : 0;
	$horarios    = isset( $_POST['horarios'] ) && is_array( $_POST['horarios'] ) ? array_map( 'absint', wp_unslash( $_POST['horarios'] ) ) : array();

	if ( $codigo && $idioma_id && $nivel_id && $curso_id && $profesor_id && $aula_id ) {
		$data = array(
			'codigo'            => $codigo,
			'idioma_id'         => $idioma_id,
			'nivel_id'          => $nivel_id,
			'curso_escolar_id'  => $curso_id,
			'profesor_id'       => $profesor_id,
			'aula_id'           => $aula_id,
			'plazas_total'      => $plazas,
			'color'             => $color,
			'activo'            => $activo,
			'updated_at'        => current_time( 'mysql' ),
		);
		$fmt_update = array( '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%d', '%s' );

		if ( $id ) {
			$res = $wpdb->update( aim_table( 'grupos' ), $data, array( 'id' => $id ), $fmt_update, array( '%d' ) );
			$gid = $id;
		} else {
			$data['created_at'] = current_time( 'mysql' );
			$fmt_insert           = array( '%s', '%d', '%d', '%d', '%d', '%d', '%d', '%s', '%d', '%s', '%s' );
			$res                  = $wpdb->insert( aim_table( 'grupos' ), $data, $fmt_insert );
			$gid                  = (int) $wpdb->insert_id;
		}

		if ( false === $res && ! $id ) {
			aim_admin_redirect_list( 'academia-idiomas-grupos', 'error' );
		}

		$wpdb->delete( aim_table( 'grupos_horarios' ), array( 'grupo_id' => $gid ), array( '%d' ) );
		foreach ( $horarios as $hid ) {
			if ( $hid > 0 ) {
				$wpdb->insert(
					aim_table( 'grupos_horarios' ),
					array(
						'grupo_id'   => $gid,
						'horario_id' => $hid,
					),
					array( '%d', '%d' )
				);
			}
		}

		aim_admin_redirect_list( 'academia-idiomas-grupos', $id ? 'updated' : 'added' );
	}
	aim_admin_redirect_list( 'academia-idiomas-grupos', 'error' );
}

$filters = array(
	'idioma'   => isset( $_GET['f_idioma'] ) ? absint( $_GET['f_idioma'] ) : 0,
	'nivel'    => isset( $_GET['f_nivel'] ) ? absint( $_GET['f_nivel'] ) : 0,
	'curso'    => isset( $_GET['f_curso'] ) ? absint( $_GET['f_curso'] ) : 0,
	'profesor' => isset( $_GET['f_profesor'] ) ? absint( $_GET['f_profesor'] ) : 0,
	'activo'   => isset( $_GET['f_activo'] ) && $_GET['f_activo'] !== '' ? (int) $_GET['f_activo'] : '',
);

$action  = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list';
$edit_id = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
$row     = null;
if ( 'edit' === $action && $edit_id ) {
	$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . aim_table( 'grupos' ) . ' WHERE id = %d', $edit_id ), ARRAY_A );
}

$idiomas   = $wpdb->get_results( 'SELECT * FROM ' . aim_table( 'idiomas' ) . ' ORDER BY nombre ASC', ARRAY_A );
$niveles   = $wpdb->get_results( 'SELECT * FROM ' . aim_table( 'niveles' ) . ' ORDER BY orden ASC, nombre ASC', ARRAY_A );
$cursos    = $wpdb->get_results( 'SELECT * FROM ' . aim_table( 'cursos_escolares' ) . ' ORDER BY nombre DESC', ARRAY_A );
$profes    = $wpdb->get_results( 'SELECT * FROM ' . aim_table( 'profesores' ) . ' WHERE activo = 1 ORDER BY apellidos ASC', ARRAY_A );
$aulas     = $wpdb->get_results( 'SELECT * FROM ' . aim_table( 'aulas' ) . ' WHERE activo = 1 ORDER BY nombre ASC', ARRAY_A );
$horarios  = $wpdb->get_results( 'SELECT * FROM ' . aim_table( 'horarios' ) . ' ORDER BY dia_semana, hora_inicio', ARRAY_A );
$sel_hor   = array();
if ( $row ) {
	$sel_hor = $wpdb->get_col( $wpdb->prepare( 'SELECT horario_id FROM ' . aim_table( 'grupos_horarios' ) . ' WHERE grupo_id = %d', (int) $row['id'] ) );
}

$list = new AIM_Grupos_List_Table();
$list->set_filters( $filters );
$list->prepare_items();

?>
<div class="wrap aim-wrap">
	<h1 class="wp-heading-inline"><?php esc_html_e( 'Grupos', 'academia-idiomas-manager' ); ?></h1>
	<?php if ( 'edit' !== $action || ! $row ) : ?>
		<a href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-grupos&action=add' ) ); ?>" class="page-title-action"><?php esc_html_e( 'Añadir', 'academia-idiomas-manager' ); ?></a>
	<?php endif; ?>
	<hr class="wp-header-end" />

	<?php if ( 'list' === $action ) : ?>
		<form method="get" class="aim-filters">
			<input type="hidden" name="page" value="academia-idiomas-grupos" />
			<select name="f_idioma">
				<option value="0"><?php esc_html_e( 'Todos los idiomas', 'academia-idiomas-manager' ); ?></option>
				<?php foreach ( $idiomas as $i ) : ?>
					<option value="<?php echo esc_attr( (string) $i['id'] ); ?>" <?php selected( $filters['idioma'], (int) $i['id'] ); ?>><?php echo esc_html( $i['nombre'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="f_nivel">
				<option value="0"><?php esc_html_e( 'Todos los niveles', 'academia-idiomas-manager' ); ?></option>
				<?php foreach ( $niveles as $n ) : ?>
					<option value="<?php echo esc_attr( (string) $n['id'] ); ?>" <?php selected( $filters['nivel'], (int) $n['id'] ); ?>><?php echo esc_html( $n['nombre'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="f_curso">
				<option value="0"><?php esc_html_e( 'Todos los cursos', 'academia-idiomas-manager' ); ?></option>
				<?php foreach ( $cursos as $c ) : ?>
					<option value="<?php echo esc_attr( (string) $c['id'] ); ?>" <?php selected( $filters['curso'], (int) $c['id'] ); ?>><?php echo esc_html( $c['nombre'] ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="f_profesor">
				<option value="0"><?php esc_html_e( 'Todos los profesores', 'academia-idiomas-manager' ); ?></option>
				<?php foreach ( $profes as $p ) : ?>
					<option value="<?php echo esc_attr( (string) $p['id'] ); ?>" <?php selected( $filters['profesor'], (int) $p['id'] ); ?>><?php echo esc_html( trim( $p['nombre'] . ' ' . $p['apellidos'] ) ); ?></option>
				<?php endforeach; ?>
			</select>
			<select name="f_activo">
				<option value=""><?php esc_html_e( 'Activo / Inactivo (todos)', 'academia-idiomas-manager' ); ?></option>
				<option value="1" <?php selected( (string) $filters['activo'], '1' ); ?>><?php esc_html_e( 'Solo activos', 'academia-idiomas-manager' ); ?></option>
				<option value="0" <?php selected( (string) $filters['activo'], '0' ); ?>><?php esc_html_e( 'Solo inactivos', 'academia-idiomas-manager' ); ?></option>
			</select>
			<?php submit_button( __( 'Filtrar', 'academia-idiomas-manager' ), 'secondary', '', false ); ?>
			<a class="button" href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-grupos' ) ); ?>"><?php esc_html_e( 'Limpiar', 'academia-idiomas-manager' ); ?></a>
		</form>
	<?php endif; ?>

	<?php if ( 'add' === $action || ( 'edit' === $action && $row ) ) : ?>
		<h2><?php echo 'edit' === $action ? esc_html__( 'Editar grupo', 'academia-idiomas-manager' ) : esc_html__( 'Nuevo grupo', 'academia-idiomas-manager' ); ?></h2>
		<form method="post" class="aim-form">
			<?php wp_nonce_field( 'aim_save_grupo', 'aim_nonce' ); ?>
			<input type="hidden" name="aim_grupo_save" value="1" />
			<?php if ( $row ) : ?>
				<input type="hidden" name="id" value="<?php echo esc_attr( (string) $row['id'] ); ?>" />
			<?php endif; ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="aim_codigo"><?php esc_html_e( 'Código único', 'academia-idiomas-manager' ); ?></label></th>
					<td><input name="codigo" id="aim_codigo" type="text" class="regular-text" required maxlength="50" value="<?php echo $row ? esc_attr( $row['codigo'] ) : ''; ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="aim_idioma"><?php esc_html_e( 'Idioma', 'academia-idiomas-manager' ); ?></label></th>
					<td>
						<select name="idioma_id" id="aim_idioma" required>
							<?php foreach ( $idiomas as $i ) : ?>
								<option value="<?php echo esc_attr( (string) $i['id'] ); ?>" <?php selected( $row ? (int) $row['idioma_id'] : 0, (int) $i['id'] ); ?>><?php echo esc_html( $i['nombre'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="aim_nivel"><?php esc_html_e( 'Nivel', 'academia-idiomas-manager' ); ?></label></th>
					<td>
						<select name="nivel_id" id="aim_nivel" required>
							<?php foreach ( $niveles as $n ) : ?>
								<option value="<?php echo esc_attr( (string) $n['id'] ); ?>" <?php selected( $row ? (int) $row['nivel_id'] : 0, (int) $n['id'] ); ?>><?php echo esc_html( $n['nombre'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="aim_curso"><?php esc_html_e( 'Curso escolar', 'academia-idiomas-manager' ); ?></label></th>
					<td>
						<select name="curso_escolar_id" id="aim_curso" required>
							<?php foreach ( $cursos as $c ) : ?>
								<option value="<?php echo esc_attr( (string) $c['id'] ); ?>" <?php selected( $row ? (int) $row['curso_escolar_id'] : 0, (int) $c['id'] ); ?>><?php echo esc_html( $c['nombre'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="aim_prof"><?php esc_html_e( 'Profesor', 'academia-idiomas-manager' ); ?></label></th>
					<td>
						<select name="profesor_id" id="aim_prof" required>
							<?php foreach ( $profes as $p ) : ?>
								<option value="<?php echo esc_attr( (string) $p['id'] ); ?>" <?php selected( $row ? (int) $row['profesor_id'] : 0, (int) $p['id'] ); ?>><?php echo esc_html( trim( $p['nombre'] . ' ' . $p['apellidos'] ) ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="aim_aula"><?php esc_html_e( 'Aula', 'academia-idiomas-manager' ); ?></label></th>
					<td>
						<select name="aula_id" id="aim_aula" required>
							<?php foreach ( $aulas as $a ) : ?>
								<option value="<?php echo esc_attr( (string) $a['id'] ); ?>" <?php selected( $row ? (int) $row['aula_id'] : 0, (int) $a['id'] ); ?>><?php echo esc_html( $a['nombre'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="aim_plazas"><?php esc_html_e( 'Plazas totales', 'academia-idiomas-manager' ); ?></label></th>
					<td><input name="plazas_total" id="aim_plazas" type="number" min="1" class="small-text" value="<?php echo $row ? esc_attr( (string) (int) $row['plazas_total'] ) : '12'; ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="aim_color"><?php esc_html_e( 'Color identificativo', 'academia-idiomas-manager' ); ?></label></th>
					<td><input name="color" id="aim_color" type="color" value="<?php echo $row && $row['color'] && preg_match( '/^#[0-9A-Fa-f]{6}$/', $row['color'] ) ? esc_attr( $row['color'] ) : '#3366cc'; ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Horarios', 'academia-idiomas-manager' ); ?></th>
					<td>
						<?php if ( empty( $horarios ) ) : ?>
							<p class="description"><?php esc_html_e( 'Crea franjas en el menú Horarios.', 'academia-idiomas-manager' ); ?></p>
						<?php else : ?>
							<div class="aim-checkboxes aim-horarios-grid">
								<?php foreach ( $horarios as $h ) : ?>
									<label style="display:block;margin-bottom:4px;">
										<input type="checkbox" name="horarios[]" value="<?php echo esc_attr( (string) $h['id'] ); ?>" <?php checked( in_array( (string) $h['id'], array_map( 'strval', $sel_hor ), true ) ); ?> />
										<?php echo esc_html( aim_weekday_label( (int) $h['dia_semana'] ) . ' ' . substr( $h['hora_inicio'], 0, 5 ) . '–' . substr( $h['hora_fin'], 0, 5 ) ); ?>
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
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-grupos' ) ); ?>"><?php esc_html_e( 'Volver al listado', 'academia-idiomas-manager' ); ?></a>
		</form>
	<?php else : ?>
		<?php $list->display(); ?>
	<?php endif; ?>
</div>
