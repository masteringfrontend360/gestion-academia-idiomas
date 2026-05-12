<?php
/**
 * Redirecciones con mensajes y avisos en admin.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Helpers;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Notice {

	public const QUERY_TYPE = 'gai_notice';
	public const QUERY_CODE = 'gai_code';

	public static function register(): void {
		add_action( 'admin_notices', array( self::class, 'render_query_notice' ) );
	}

	public const QUERY_DETAIL = 'gai_detail';

	public static function redirect( string $url, string $type, string $code ): void {
		wp_safe_redirect(
			add_query_arg(
				array(
					self::QUERY_TYPE => rawurlencode( $type ),
					self::QUERY_CODE => rawurlencode( $code ),
				),
				$url
			)
		);
		exit;
	}

	public static function redirect_wp_error( string $url, \WP_Error $error ): void {
		$code = sanitize_key( $error->get_error_code() );
		wp_safe_redirect(
			add_query_arg(
				array(
					self::QUERY_TYPE => 'error',
					self::QUERY_CODE => 'validation',
					self::QUERY_DETAIL => $code,
				),
				$url
			)
		);
		exit;
	}

	public static function render_query_notice(): void {
		if ( ! isset( $_GET[ self::QUERY_TYPE ], $_GET[ self::QUERY_CODE ] ) ) {
			return;
		}

		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( $page === '' || 0 !== strpos( $page, 'gai-' ) ) {
			return;
		}

		$type = sanitize_key( wp_unslash( $_GET[ self::QUERY_TYPE ] ) );
		$code = sanitize_key( wp_unslash( $_GET[ self::QUERY_CODE ] ) );

		$messages = self::messages();
		$text     = $messages[ $code ] ?? null;

		if ( 'error' === $type && 'validation' === $code && isset( $_GET[ self::QUERY_DETAIL ] ) ) {
			$detail = sanitize_key( wp_unslash( $_GET[ self::QUERY_DETAIL ] ) );
			if ( isset( $messages[ $detail ] ) ) {
				$text = $messages[ $detail ];
			}
		}

		if ( null === $text ) {
			return;
		}

		$class = 'notice notice-info';
		if ( 'success' === $type ) {
			$class = 'notice notice-success is-dismissible';
		} elseif ( 'error' === $type ) {
			$class = 'notice notice-error';
		}

		printf(
			'<div class="%1$s"><p>%2$s</p></div>',
			esc_attr( $class ),
			wp_kses_post( $text )
		);
	}

	/**
	 * @return array<string, string>
	 */
	private static function messages(): array {
		return array(
			'course_saved'     => __( 'Curso escolar guardado correctamente.', 'gestion-academia-idiomas' ),
			'course_error'     => __( 'No se pudo guardar el curso escolar.', 'gestion-academia-idiomas' ),
			'language_saved'   => __( 'Idioma guardado correctamente.', 'gestion-academia-idiomas' ),
			'language_error'   => __( 'No se pudo guardar el idioma.', 'gestion-academia-idiomas' ),
			'level_saved'      => __( 'Nivel guardado correctamente.', 'gestion-academia-idiomas' ),
			'level_error'      => __( 'No se pudo guardar el nivel.', 'gestion-academia-idiomas' ),
			'classroom_saved'  => __( 'Aula guardada correctamente.', 'gestion-academia-idiomas' ),
			'classroom_error'  => __( 'No se pudo guardar el aula.', 'gestion-academia-idiomas' ),
			'toggle_ok'        => __( 'Estado actualizado.', 'gestion-academia-idiomas' ),
			'toggle_error'     => __( 'No se pudo actualizar el estado.', 'gestion-academia-idiomas' ),
			'settings_saved'   => __( 'Ajustes guardados.', 'gestion-academia-idiomas' ),
			'invalid_nonce'    => __( 'La petición no es válida o ha caducado.', 'gestion-academia-idiomas' ),
			'forbidden'        => __( 'No tienes permisos para realizar esta acción.', 'gestion-academia-idiomas' ),
			'gai_empty_nombre' => __( 'El nombre es obligatorio.', 'gestion-academia-idiomas' ),
			'gai_duplicate_nombre' => __( 'Ese nombre ya está en uso.', 'gestion-academia-idiomas' ),
			'gai_invalid_dates' => __( 'La fecha de fin no puede ser anterior a la fecha de inicio.', 'gestion-academia-idiomas' ),
			'gai_invalid_date' => __( 'Las fechas deben tener el formato AAAA-MM-DD.', 'gestion-academia-idiomas' ),
			'gai_not_found'    => __( 'El registro solicitado no existe.', 'gestion-academia-idiomas' ),
			'gai_db_error'     => __( 'Error al guardar en la base de datos.', 'gestion-academia-idiomas' ),
			'gai_invalid_orden' => __( 'El orden debe ser un número mayor o igual que cero.', 'gestion-academia-idiomas' ),
			'gai_invalid_capacidad' => __( 'La capacidad no puede ser negativa.', 'gestion-academia-idiomas' ),
		);
	}
}
