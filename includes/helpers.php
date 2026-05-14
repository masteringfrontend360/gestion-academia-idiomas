<?php
/**
 * Helpers de presentación y datos.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Días de la semana (1=Lunes … 7=Domingo).
 *
 * @return array<int, string>
 */
function aim_weekdays() {
	return array(
		1 => __( 'Lunes', 'academia-idiomas-manager' ),
		2 => __( 'Martes', 'academia-idiomas-manager' ),
		3 => __( 'Miércoles', 'academia-idiomas-manager' ),
		4 => __( 'Jueves', 'academia-idiomas-manager' ),
		5 => __( 'Viernes', 'academia-idiomas-manager' ),
		6 => __( 'Sábado', 'academia-idiomas-manager' ),
		7 => __( 'Domingo', 'academia-idiomas-manager' ),
	);
}

/**
 * @param int $día 1-7.
 */
function aim_weekday_label( $dia ) {
	$dias = aim_weekdays();
	return isset( $dias[ (int) $dia ] ) ? $dias[ (int) $dia ] : '';
}

/**
 * Estados de matrícula.
 *
 * @return array<string, string>
 */
function aim_matricula_estados() {
	return array(
		'activo'     => __( 'Activo', 'academia-idiomas-manager' ),
		'baja'       => __( 'Baja', 'academia-idiomas-manager' ),
		'suspendido' => __( 'Suspendido', 'academia-idiomas-manager' ),
	);
}

/**
 * Tipos de documento.
 *
 * @return array<string, string>
 */
function aim_tipo_documento_options() {
	return array(
		'DNI'        => __( 'DNI', 'academia-idiomas-manager' ),
		'NIE'        => __( 'NIE', 'academia-idiomas-manager' ),
		'Pasaporte'  => __( 'Pasaporte', 'academia-idiomas-manager' ),
	);
}

/**
 * Sanitiza color #RRGGBB.
 *
 * @param string $color Valor entrante.
 */
function aim_sanitize_hex_color_lenient( $color ) {
	$color = is_string( $color ) ? trim( $color ) : '';
	if ( preg_match( '/^#([A-Fa-f0-9]{6})$/', $color, $m ) ) {
		return '#' . strtolower( $m[1] );
	}
	return '';
}
