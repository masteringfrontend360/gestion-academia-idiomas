<?php
/**
 * Shortcodes públicos opcionales.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shortcodes del plugin.
 */
final class AIM_Public_Shortcodes {

	public static function register() {
		add_shortcode( 'aim_grupo_ocupacion', array( __CLASS__, 'shortcode_grupo_ocupacion' ) );
	}

	/**
	 * Muestra ocupación de un grupo: plazas ocupadas / total.
	 *
	 * Atributos: id (obligatorio), mostrar_codigo (1|0).
	 *
	 * @param array<string, string> $atts Atributos.
	 */
	public static function shortcode_grupo_ocupacion( $atts ) {
		$atts = shortcode_atts(
			array(
				'id'              => 0,
				'mostrar_codigo' => '1',
			),
			$atts,
			'aim_grupo_ocupacion'
		);
		$id = absint( $atts['id'] );
		if ( ! $id ) {
			return '';
		}

		global $wpdb;
		$g = $wpdb->get_row( $wpdb->prepare( 'SELECT codigo, plazas_total FROM ' . aim_table( 'grupos' ) . ' WHERE id = %d', $id ), ARRAY_A );
		if ( ! $g ) {
			return '';
		}
		$oc = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(*) FROM ' . aim_table( 'matriculas' ) . " WHERE grupo_id = %d AND estado = 'activo'",
				$id
			)
		);
		$tot = (int) $g['plazas_total'];
		$num = sprintf( '%d / %d', $oc, $tot );
		if ( '1' === $atts['mostrar_codigo'] ) {
			$out = esc_html( $g['codigo'] ) . ': ' . esc_html( $num );
		} else {
			$out = esc_html( $num );
		}
		return '<span class="aim-grupo-ocupacion">' . $out . '</span>';
	}
}
