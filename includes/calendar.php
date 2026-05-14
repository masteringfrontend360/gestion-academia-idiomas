<?php
/**
 * Calendario académico: cierres (feriados / eventos) y grupos suspendidos un día concreto.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Parámetros aim_cal_y / aim_cal_m para conservar el mes tras POST o enlaces GET.
 *
 * @return array<string, string>
 */
function aim_cal_month_nav_query_for_redirect() {
	$y = 0;
	$m = 0;
	if ( isset( $_GET['aim_cal_y'] ) ) {
		$y = absint( wp_unslash( $_GET['aim_cal_y'] ) );
	}
	if ( isset( $_GET['aim_cal_m'] ) ) {
		$m = min( 12, max( 1, absint( wp_unslash( $_GET['aim_cal_m'] ) ) ) );
	}
	if ( isset( $_POST['aim_cal_nav_y'] ) ) {
		$y = absint( wp_unslash( $_POST['aim_cal_nav_y'] ) );
	}
	if ( isset( $_POST['aim_cal_nav_m'] ) ) {
		$m = min( 12, max( 1, absint( wp_unslash( $_POST['aim_cal_nav_m'] ) ) ) );
	}
	if ( $y > 1970 && $m >= 1 && $m <= 12 ) {
		return array(
			'aim_cal_y' => (string) $y,
			'aim_cal_m' => (string) $m,
		);
	}
	return array();
}

/**
 * Día de la semana ISO (1=lunes … 7=domingo) para una fecha local.
 *
 * @param string $fecha_ymd Y-m-d.
 */
function aim_cal_weekday_from_date( $fecha_ymd ) {
	try {
		$tz = wp_timezone();
	} catch ( Exception $e ) {
		$tz = new DateTimeZone( 'UTC' );
	}
	$dt = DateTimeImmutable::createFromFormat( '!Y-m-d', $fecha_ymd, $tz );
	if ( ! $dt ) {
		return 1;
	}
	return (int) $dt->format( 'N' );
}

/**
 * @param string $fecha_ymd Y-m-d.
 * @return object|null Fila cierre o null.
 */
function aim_cal_get_cierre_row( $fecha_ymd ) {
	global $wpdb;
	return $wpdb->get_row(
		$wpdb->prepare( 'SELECT * FROM ' . aim_table( 'calendario_cierre' ) . ' WHERE fecha = %s', $fecha_ymd ),
		OBJECT
	);
}

/**
 * Sesiones previstas para una fecha (franja semanal − grupos suspendidos; vacío si cierre total).
 *
 * @param string $fecha_ymd Y-m-d.
 * @return array<int, array<string, mixed>>
 */
function aim_cal_get_sessions_for_date( $fecha_ymd ) {
	global $wpdb;
	if ( aim_cal_get_cierre_row( $fecha_ymd ) ) {
		return array();
	}
	$n = aim_cal_weekday_from_date( $fecha_ymd );
	$p   = $wpdb->prefix;
	$sql = $wpdb->prepare(
		"
		SELECT g.id AS grupo_id, g.codigo, g.color, h.hora_inicio, h.hora_fin, i.nombre AS idioma
		FROM {$p}aim_grupos_horarios gh
		INNER JOIN {$p}aim_grupos g ON g.id = gh.grupo_id AND g.activo = 1
		INNER JOIN {$p}aim_horarios h ON h.id = gh.horario_id AND h.dia_semana = %d
		INNER JOIN {$p}aim_idiomas i ON i.id = g.idioma_id
		LEFT JOIN {$p}aim_calendario_grupo_suspendido s ON s.grupo_id = g.id AND s.fecha = %s
		WHERE s.grupo_id IS NULL
		ORDER BY h.hora_inicio ASC, g.codigo ASC
	",
		$n,
		$fecha_ymd
	);
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	return $wpdb->get_results( $sql, ARRAY_A ) ?: array();
}

/**
 * Cierres en un rango de fechas.
 *
 * @param string $desde Y-m-d.
 * @param string $hasta Y-m-d.
 * @return array<int, array<string, mixed>>
 */
function aim_cal_get_cierres_between( $desde, $hasta ) {
	global $wpdb;
	return $wpdb->get_results(
		$wpdb->prepare(
			'SELECT * FROM ' . aim_table( 'calendario_cierre' ) . ' WHERE fecha >= %s AND fecha <= %s ORDER BY fecha ASC',
			$desde,
			$hasta
		),
		ARRAY_A
	) ?: array();
}

/**
 * Suspensiones de grupos en un mes (para listado admin).
 *
 * @param string $desde Y-m-d.
 * @param string $hasta Y-m-d.
 * @return array<int, array<string, mixed>>
 */
function aim_cal_get_suspendidos_between( $desde, $hasta ) {
	global $wpdb;
	$p = $wpdb->prefix;
	$sql = $wpdb->prepare(
		"
		SELECT s.grupo_id, s.fecha, g.codigo
		FROM {$p}aim_calendario_grupo_suspendido s
		INNER JOIN {$p}aim_grupos g ON g.id = s.grupo_id
		WHERE s.fecha >= %s AND s.fecha <= %s
		ORDER BY s.fecha ASC, g.codigo ASC
	",
		$desde,
		$hasta
	);
	// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
	return $wpdb->get_results( $sql, ARRAY_A ) ?: array();
}

/**
 * Valida Y-m-d.
 *
 * @param string $d Cadena.
 */
function aim_cal_is_valid_date( $d ) {
	return (bool) preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d );
}

/**
 * Genera celdas del calendario (6 semanas × 7 días) a partir del lunes de la semana que contiene el día 1.
 *
 * @param int $year  Año.
 * @param int $month Mes 1-12.
 * @return array<int, array{date:?string,muted:bool,in_month:bool}>
 */
function aim_cal_build_grid_cells( $year, $month ) {
	try {
		$tz = wp_timezone();
	} catch ( Exception $e ) {
		$tz = new DateTimeZone( 'UTC' );
	}
	$first = new DateTimeImmutable( sprintf( '%04d-%02d-01', $year, $month ), $tz );
	$dow   = (int) $first->format( 'N' );
	$start = $first->modify( '-' . ( $dow - 1 ) . ' days' );
	$cells = array();
	for ( $i = 0; $i < 42; $i++ ) {
		$d   = $start->modify( '+' . $i . ' days' );
		$ymd = $d->format( 'Y-m-d' );
		$cells[] = array(
			'date'     => $ymd,
			'in_month' => ( (int) $d->format( 'n' ) === (int) $month && (int) $d->format( 'Y' ) === (int) $year ),
		);
	}
	return $cells;
}

/**
 * Etiquetas cortas para tipo de cierre.
 *
 * @return array<string, string>
 */
function aim_cal_tipos_cierre() {
	return array(
		'feriado'         => __( 'Feriado', 'academia-idiomas-manager' ),
		'evento_interno'  => __( 'Evento interno', 'academia-idiomas-manager' ),
		'cierre'          => __( 'Cierre', 'academia-idiomas-manager' ),
	);
}

/**
 * @param int    $year       Año.
 * @param int    $month      Mes 1-12.
 * @param string $admin_page Slug page=.
 * @param bool   $show_forms Mostrar formularios (solo pantalla Horarios).
 * @param array<string, string> $extra_nav_args Query extra en enlaces mes.
 */
function aim_cal_render_month_block( $year, $month, $admin_page, $show_forms = false, array $extra_nav_args = array() ) {
	global $wpdb;

	$year  = (int) $year;
	$month = min( 12, max( 1, (int) $month ) );
	try {
		$tz_nav = wp_timezone();
	} catch ( Exception $e ) {
		$tz_nav = new DateTimeZone( 'UTC' );
	}
	$anchor = new DateTimeImmutable( sprintf( '%04d-%02d-01', $year, $month ), $tz_nav );
	$prev   = $anchor->modify( '-1 month' );
	$next   = $anchor->modify( '+1 month' );

	$nav_prev = add_query_arg(
		array_merge(
			array(
				'page'     => $admin_page,
				'aim_cal_y' => (int) $prev->format( 'Y' ),
				'aim_cal_m' => (int) $prev->format( 'n' ),
			),
			$extra_nav_args
		),
		admin_url( 'admin.php' )
	);
	$nav_next = add_query_arg(
		array_merge(
			array(
				'page'     => $admin_page,
				'aim_cal_y' => (int) $next->format( 'Y' ),
				'aim_cal_m' => (int) $next->format( 'n' ),
			),
			$extra_nav_args
		),
		admin_url( 'admin.php' )
	);

	$month_label = wp_date( 'F Y', $anchor->getTimestamp() );
	$cells       = aim_cal_build_grid_cells( $year, $month );

	$first_cell = $cells[0]['date'];
	$last_cell  = $cells[41]['date'];

	$grupos_opts = $wpdb->get_results(
		'SELECT id, codigo FROM ' . aim_table( 'grupos' ) . ' WHERE activo = 1 ORDER BY codigo ASC',
		ARRAY_A
	) ?: array();

	?>
	<div class="aim-cal">
		<div class="aim-cal__nav">
			<a class="button" href="<?php echo esc_url( $nav_prev ); ?>" aria-label="<?php esc_attr_e( 'Mes anterior', 'academia-idiomas-manager' ); ?>">← <?php esc_html_e( 'Anterior', 'academia-idiomas-manager' ); ?></a>
			<h2 class="aim-cal__title"><?php echo esc_html( ucfirst( $month_label ) ); ?></h2>
			<a class="button" href="<?php echo esc_url( $nav_next ); ?>" aria-label="<?php esc_attr_e( 'Mes siguiente', 'academia-idiomas-manager' ); ?>"><?php esc_html_e( 'Siguiente', 'academia-idiomas-manager' ); ?> →</a>
		</div>
		<div class="aim-cal__weekdays" aria-hidden="true">
			<?php
			$wd_short = array(
				__( 'Lu', 'academia-idiomas-manager' ),
				__( 'Ma', 'academia-idiomas-manager' ),
				__( 'Mi', 'academia-idiomas-manager' ),
				__( 'Ju', 'academia-idiomas-manager' ),
				__( 'Vi', 'academia-idiomas-manager' ),
				__( 'Sá', 'academia-idiomas-manager' ),
				__( 'Do', 'academia-idiomas-manager' ),
			);
			foreach ( $wd_short as $wds ) {
				echo '<span class="aim-cal__wd">' . esc_html( $wds ) . '</span>';
			}
			?>
		</div>
		<div class="aim-cal__grid">
			<?php
			foreach ( $cells as $cell ) {
				$d          = $cell['date'];
				$in_month   = $cell['in_month'];
				$cierre     = aim_cal_get_cierre_row( $d );
				$sessions   = aim_cal_get_sessions_for_date( $d );
				$classes    = 'aim-cal__cell';
				if ( ! $in_month ) {
					$classes .= ' aim-cal__cell--muted';
				}
				if ( $cierre ) {
					$classes .= ' aim-cal__cell--closed';
				}
				?>
				<div class="<?php echo esc_attr( $classes ); ?>" data-date="<?php echo esc_attr( $d ); ?>">
					<div class="aim-cal__daynum"><?php echo esc_html( wp_date( 'j', strtotime( $d . ' 12:00:00' ) ) ); ?></div>
					<?php if ( $cierre ) : ?>
						<div class="aim-cal__closed-label" title="<?php echo esc_attr( $cierre->titulo ); ?>">
							<?php echo esc_html( aim_cal_tipos_cierre()[ $cierre->tipo ] ?? $cierre->tipo ); ?>
						</div>
						<?php if ( $cierre->titulo ) : ?>
							<div class="aim-cal__closed-title"><?php echo esc_html( $cierre->titulo ); ?></div>
						<?php endif; ?>
					<?php elseif ( empty( $sessions ) ) : ?>
						<div class="aim-cal__empty">—</div>
					<?php else : ?>
						<div class="aim-cal__chips">
							<?php foreach ( $sessions as $s ) : ?>
								<?php
								$col = '';
								if ( ! empty( $s['color'] ) && preg_match( '/^#[0-9A-Fa-f]{6}$/', $s['color'] ) ) {
									$col = $s['color'];
								}
								$style = $col ? 'border-left-color:' . $col . ';' : '';
								?>
								<div class="aim-cal__chip" style="<?php echo esc_attr( $style ); ?>" title="<?php echo esc_attr( substr( $s['hora_inicio'], 0, 5 ) . '–' . substr( $s['hora_fin'], 0, 5 ) . ' · ' . $s['idioma'] ); ?>">
									<span class="aim-cal__chip-code"><?php echo esc_html( $s['codigo'] ); ?></span>
									<span class="aim-cal__chip-time"><?php echo esc_html( substr( $s['hora_inicio'], 0, 5 ) ); ?></span>
								</div>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
				</div>
				<?php
			}
			?>
		</div>
	</div>

	<?php if ( $show_forms ) : ?>
		<?php
		$cierres_m   = aim_cal_get_cierres_between( $first_cell, $last_cell );
		$susp_m     = aim_cal_get_suspendidos_between( $first_cell, $last_cell );
		?>
		<div class="aim-cal-admin">
			<h3><?php esc_html_e( 'Marcar día sin clases en el centro', 'academia-idiomas-manager' ); ?></h3>
			<p class="description"><?php esc_html_e( 'Feriados, actos o cierres: no se mostrarán sesiones de ningún grupo ese día.', 'academia-idiomas-manager' ); ?></p>
			<form method="post" class="aim-form aim-form--inline-row">
				<?php wp_nonce_field( 'aim_cal_cierre_save', 'aim_nonce' ); ?>
				<input type="hidden" name="aim_cal_cierre_save" value="1" />
				<input type="hidden" name="aim_cal_nav_y" value="<?php echo esc_attr( (string) $year ); ?>" />
				<input type="hidden" name="aim_cal_nav_m" value="<?php echo esc_attr( (string) $month ); ?>" />
				<p>
					<label><?php esc_html_e( 'Fecha', 'academia-idiomas-manager' ); ?> <input type="date" name="cal_fecha" required /></label>
					<label><?php esc_html_e( 'Tipo', 'academia-idiomas-manager' ); ?>
						<select name="cal_tipo">
							<?php foreach ( aim_cal_tipos_cierre() as $k => $lab ) : ?>
								<option value="<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $lab ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label><?php esc_html_e( 'Título', 'academia-idiomas-manager' ); ?> <input type="text" name="cal_titulo" class="regular-text" maxlength="200" placeholder="<?php esc_attr_e( 'Ej. Festivo local', 'academia-idiomas-manager' ); ?>" /></label>
				</p>
				<p><label><?php esc_html_e( 'Notas', 'academia-idiomas-manager' ); ?><br /><textarea name="cal_notas" class="large-text" rows="2"></textarea></label></p>
				<?php submit_button( __( 'Guardar cierre', 'academia-idiomas-manager' ), 'secondary', 'aim_cal_cierre_go', false ); ?>
			</form>

			<h3><?php esc_html_e( 'Suspender grupos en un día concreto', 'academia-idiomas-manager' ); ?></h3>
			<p class="description"><?php esc_html_e( 'El resto de grupos siguen según el horario semanal. Útil si un grupo no imparte ese día.', 'academia-idiomas-manager' ); ?></p>
			<form method="post" class="aim-form">
				<?php wp_nonce_field( 'aim_cal_suspend_save', 'aim_nonce' ); ?>
				<input type="hidden" name="aim_cal_suspend_save" value="1" />
				<input type="hidden" name="aim_cal_nav_y" value="<?php echo esc_attr( (string) $year ); ?>" />
				<input type="hidden" name="aim_cal_nav_m" value="<?php echo esc_attr( (string) $month ); ?>" />
				<p><label><?php esc_html_e( 'Fecha', 'academia-idiomas-manager' ); ?> <input type="date" name="cal_suspend_fecha" required /></label></p>
				<fieldset><legend><?php esc_html_e( 'Grupos sin clase ese día', 'academia-idiomas-manager' ); ?></legend>
					<div class="aim-cal-admin__checks">
						<?php foreach ( $grupos_opts as $g ) : ?>
							<label><input type="checkbox" name="cal_suspend_grupos[]" value="<?php echo esc_attr( (string) $g['id'] ); ?>" /> <?php echo esc_html( $g['codigo'] ); ?></label>
						<?php endforeach; ?>
					</div>
				</fieldset>
				<?php submit_button( __( 'Guardar suspensiones', 'academia-idiomas-manager' ), 'secondary', 'aim_cal_suspend_go', false ); ?>
			</form>

			<?php if ( ! empty( $cierres_m ) || ! empty( $susp_m ) ) : ?>
				<h3><?php esc_html_e( 'Excepciones de este mes', 'academia-idiomas-manager' ); ?></h3>
				<table class="widefat striped">
					<thead>
						<tr>
							<th><?php esc_html_e( 'Fecha', 'academia-idiomas-manager' ); ?></th>
							<th><?php esc_html_e( 'Tipo', 'academia-idiomas-manager' ); ?></th>
							<th><?php esc_html_e( 'Detalle', 'academia-idiomas-manager' ); ?></th>
							<th><?php esc_html_e( 'Acciones', 'academia-idiomas-manager' ); ?></th>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $cierres_m as $c ) : ?>
							<tr>
								<td><?php echo esc_html( $c['fecha'] ); ?></td>
								<td><?php echo esc_html( aim_cal_tipos_cierre()[ $c['tipo'] ] ?? $c['tipo'] ); ?></td>
								<td><?php echo esc_html( $c['titulo'] ); ?></td>
								<td>
									<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => $admin_page, 'action' => 'delete_cal_cierre', 'cal_fecha' => $c['fecha'], 'aim_cal_y' => $year, 'aim_cal_m' => $month ), admin_url( 'admin.php' ) ), 'aim_del_cal_cierre_' . $c['fecha'] ) ); ?>" class="aim-link-danger"><?php esc_html_e( 'Quitar', 'academia-idiomas-manager' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
						<?php foreach ( $susp_m as $s ) : ?>
							<tr>
								<td><?php echo esc_html( $s['fecha'] ); ?></td>
								<td><?php esc_html_e( 'Grupo suspendido', 'academia-idiomas-manager' ); ?></td>
								<td><?php echo esc_html( $s['codigo'] ); ?></td>
								<td>
									<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( array( 'page' => $admin_page, 'action' => 'delete_cal_suspend', 'cal_fecha' => $s['fecha'], 'grupo_id' => $s['grupo_id'], 'aim_cal_y' => $year, 'aim_cal_m' => $month ), admin_url( 'admin.php' ) ), 'aim_del_cal_susp_' . $s['fecha'] . '_' . $s['grupo_id'] ) ); ?>" class="aim-link-danger"><?php esc_html_e( 'Quitar', 'academia-idiomas-manager' ); ?></a>
								</td>
							</tr>
						<?php endforeach; ?>
					</tbody>
				</table>
			<?php endif; ?>
		</div>
	<?php endif; ?>
	<?php
}
