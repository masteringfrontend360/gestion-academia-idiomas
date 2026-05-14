<?php
/**
 * Funciones auxiliares globales.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Nombre de tabla con prefijo de WordPress.
 *
 * @param string $suffix Sin prefijo aim_ (ej: idiomas → wp_aim_idiomas).
 */
function aim_table( $suffix ) {
	global $wpdb;
	return $wpdb->prefix . 'aim_' . $suffix;
}

/**
 * Comprueba si el usuario puede administrar el plugin.
 */
function aim_current_user_can_manage() {
	return current_user_can( 'manage_academia_idiomas' );
}

/**
 * Comprueba si el usuario puede ver datos privados de alumnos.
 */
function aim_current_user_can_view_private() {
	return current_user_can( 'view_academia_alumnos_private' );
}

/**
 * Verifica nonce estándar del plugin.
 *
 * @param string $action Acción contextual.
 */
function aim_verify_nonce( $action ) {
	return isset( $_POST['aim_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['aim_nonce'] ) ), $action );
}

/**
 * Redirección segura tras POST en admin.
 *
 * @param array<string, string> $args Query args.
 */
function aim_admin_redirect( array $args ) {
	$url = add_query_arg( $args, admin_url( 'admin.php' ) );
	wp_safe_redirect( $url );
	exit;
}

/**
 * Redirección al listado del plugin (sin action/id) para evitar pantallas vacías.
 *
 * @param string               $page        Slug de admin.php?page=.
 * @param string               $aim_msg     Mensaje (added|updated|deleted|error|…).
 * @param array<string, string> $extra_query Parámetros adicionales permitidos.
 */
function aim_admin_redirect_list( $page, $aim_msg = 'saved', array $extra_query = array() ) {
	$args = array_merge(
		array(
			'page'    => $page,
			'aim_msg' => $aim_msg,
		),
		$extra_query
	);
	$url = add_query_arg( $args, admin_url( 'admin.php' ) );
	wp_safe_redirect( $url );
	exit;
}

/**
 * Guarda datos privados del alumno desde el formulario unificado (requiere capacidad y documento).
 *
 * @param int $alumno_id ID alumno.
 */
function aim_sync_alumno_private_from_request( $alumno_id ) {
	global $wpdb;
	$alumno_id = (int) $alumno_id;
	if ( ! $alumno_id || ! aim_current_user_can_view_private() ) {
		return;
	}
	if ( ! isset( $_POST['documento_identidad'] ) ) {
		return;
	}
	$existing_row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . aim_table( 'alumnos_private' ) . ' WHERE alumno_id = %d', $alumno_id ), ARRAY_A );
	$doc           = sanitize_text_field( wp_unslash( $_POST['documento_identidad'] ) );
	if ( '' === $doc && is_array( $existing_row ) && ! empty( $existing_row['documento_identidad'] ) ) {
		$doc = $existing_row['documento_identidad'];
	}
	if ( '' === $doc ) {
		return;
	}
	$tipo = isset( $_POST['tipo_documento'] ) ? sanitize_text_field( wp_unslash( $_POST['tipo_documento'] ) ) : 'DNI';
	if ( ! in_array( $tipo, array( 'DNI', 'NIE', 'Pasaporte' ), true ) ) {
		$tipo = 'DNI';
	}
	$direccion = isset( $_POST['direccion'] ) ? sanitize_textarea_field( wp_unslash( $_POST['direccion'] ) ) : '';
	$cp        = isset( $_POST['codigo_postal'] ) ? sanitize_text_field( wp_unslash( $_POST['codigo_postal'] ) ) : '';
	$pob       = isset( $_POST['poblacion'] ) ? sanitize_text_field( wp_unslash( $_POST['poblacion'] ) ) : '';
	$med       = isset( $_POST['datos_medicos'] ) ? sanitize_textarea_field( wp_unslash( $_POST['datos_medicos'] ) ) : '';
	$obs       = isset( $_POST['observaciones'] ) ? sanitize_textarea_field( wp_unslash( $_POST['observaciones'] ) ) : '';

	$data   = array(
		'documento_identidad' => $doc,
		'tipo_documento'      => $tipo,
		'direccion'           => $direccion,
		'codigo_postal'       => $cp ? $cp : null,
		'poblacion'           => $pob ? $pob : null,
		'datos_medicos'       => $med,
		'observaciones'       => $obs,
	);
	$fmt    = array( '%s', '%s', '%s', '%s', '%s', '%s', '%s' );
	$exists = is_array( $existing_row );
	if ( $exists ) {
		$wpdb->update( aim_table( 'alumnos_private' ), $data, array( 'alumno_id' => $alumno_id ), $fmt, array( '%d' ) );
	} else {
		$data['alumno_id'] = $alumno_id;
		$wpdb->insert( aim_table( 'alumnos_private' ), $data, array_merge( array( '%d' ), $fmt ) );
	}
}
