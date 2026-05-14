<?php
/**
 * Panel principal: estadísticas y calendario mensual de sesiones.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;

$total_alumnos = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . aim_table( 'alumnos' ) );
$grupos_activos = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . aim_table( 'grupos' ) . ' WHERE activo = 1' );
$profesores_activos = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . aim_table( 'profesores' ) . ' WHERE activo = 1' );
$cursos_activos = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . aim_table( 'cursos_escolares' ) . ' WHERE activo = 1' );
$aulas_activas = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . aim_table( 'aulas' ) . ' WHERE activo = 1' );
$matriculas_activas = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . aim_table( 'matriculas' ) . " WHERE estado = 'activo'" );
$franjas = (int) $wpdb->get_var( "SELECT COUNT(*) FROM " . aim_table( 'horarios' ) );

$plazas_totales = (int) $wpdb->get_var( "SELECT COALESCE(SUM(plazas_total), 0) FROM " . aim_table( 'grupos' ) . ' WHERE activo = 1' );
$ocupacion_pct  = 0.0;
if ( $plazas_totales > 0 ) {
	$ocupacion_pct = round( ( 100 * $matriculas_activas ) / $plazas_totales, 1 );
}

try {
	$tz_cal = wp_timezone();
} catch ( Exception $e ) {
	$tz_cal = new DateTimeZone( 'UTC' );
}
$now_cal = new DateTimeImmutable( 'now', $tz_cal );
$cal_y   = isset( $_GET['aim_cal_y'] ) ? absint( wp_unslash( $_GET['aim_cal_y'] ) ) : (int) $now_cal->format( 'Y' );
$cal_m   = isset( $_GET['aim_cal_m'] ) ? min( 12, max( 1, absint( wp_unslash( $_GET['aim_cal_m'] ) ) ) ) : (int) $now_cal->format( 'n' );
if ( $cal_y < 1970 ) {
	$cal_y = (int) $now_cal->format( 'Y' );
}

?>
<div class="wrap aim-wrap aim-dash">
	<header class="aim-dash__header">
		<h1 class="aim-dash__title"><?php esc_html_e( 'Academia Idiomas', 'academia-idiomas-manager' ); ?></h1>
		<p class="aim-dash__subtitle"><?php esc_html_e( 'Resumen operativo del centro', 'academia-idiomas-manager' ); ?></p>
	</header>

	<div class="aim-dash__stats">
		<div class="aim-dash-stat">
			<span class="aim-dash-stat__label"><?php esc_html_e( 'Total alumnos', 'academia-idiomas-manager' ); ?></span>
			<span class="aim-dash-stat__value"><?php echo esc_html( (string) $total_alumnos ); ?></span>
		</div>
		<div class="aim-dash-stat">
			<span class="aim-dash-stat__label"><?php esc_html_e( 'Grupos activos', 'academia-idiomas-manager' ); ?></span>
			<span class="aim-dash-stat__value"><?php echo esc_html( (string) $grupos_activos ); ?></span>
		</div>
		<div class="aim-dash-stat">
			<span class="aim-dash-stat__label"><?php esc_html_e( 'Ocupación media', 'academia-idiomas-manager' ); ?></span>
			<span class="aim-dash-stat__value"><?php echo esc_html( (string) $ocupacion_pct ); ?>%</span>
			<span class="aim-dash-stat__hint"><?php esc_html_e( 'Matrículas activas sobre plazas de grupos activos', 'academia-idiomas-manager' ); ?></span>
		</div>
		<div class="aim-dash-stat">
			<span class="aim-dash-stat__label"><?php esc_html_e( 'Profesores activos', 'academia-idiomas-manager' ); ?></span>
			<span class="aim-dash-stat__value"><?php echo esc_html( (string) $profesores_activos ); ?></span>
		</div>
		<div class="aim-dash-stat">
			<span class="aim-dash-stat__label"><?php esc_html_e( 'Cursos escolares activos', 'academia-idiomas-manager' ); ?></span>
			<span class="aim-dash-stat__value"><?php echo esc_html( (string) $cursos_activos ); ?></span>
		</div>
		<div class="aim-dash-stat">
			<span class="aim-dash-stat__label"><?php esc_html_e( 'Aulas activas', 'academia-idiomas-manager' ); ?></span>
			<span class="aim-dash-stat__value"><?php echo esc_html( (string) $aulas_activas ); ?></span>
		</div>
		<div class="aim-dash-stat">
			<span class="aim-dash-stat__label"><?php esc_html_e( 'Matrículas activas', 'academia-idiomas-manager' ); ?></span>
			<span class="aim-dash-stat__value"><?php echo esc_html( (string) $matriculas_activas ); ?></span>
		</div>
		<div class="aim-dash-stat">
			<span class="aim-dash-stat__label"><?php esc_html_e( 'Franjas horarias', 'academia-idiomas-manager' ); ?></span>
			<span class="aim-dash-stat__value"><?php echo esc_html( (string) $franjas ); ?></span>
		</div>
	</div>

	<p class="aim-dash__actions">
		<a class="button button-primary" href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-buscar' ) ); ?>">
			<?php esc_html_e( 'Buscador global de alumnos', 'academia-idiomas-manager' ); ?>
		</a>
	</p>

	<section class="aim-dash__section aim-dash__section--cal">
		<h2 class="aim-dash__section-title"><?php esc_html_e( 'Calendario del mes', 'academia-idiomas-manager' ); ?></h2>
		<p class="description">
			<?php esc_html_e( 'Sesiones previstas según franjas semanales, color por grupo, cierres del centro y suspensiones puntuales.', 'academia-idiomas-manager' ); ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-horarios' ) ); ?>"><?php esc_html_e( 'Gestionar en Horarios', 'academia-idiomas-manager' ); ?></a>
		</p>
		<?php aim_cal_render_month_block( $cal_y, $cal_m, 'academia-idiomas', false ); ?>
	</section>
</div>
