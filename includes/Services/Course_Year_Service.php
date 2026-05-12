<?php
/**
 * Reglas de negocio: cursos escolares (un solo activo).
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Services;

use GAI\Repositories\Course_Year_Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Course_Year_Service {

	private Course_Year_Repository $repo;

	public function __construct( ?Course_Year_Repository $repo = null ) {
		$this->repo = $repo ?? new Course_Year_Repository();
	}

	/**
	 * @param array<string, mixed> $input
	 */
	public function save( int $id, array $input ): \WP_Error|int {
		$nombre = isset( $input['nombre'] ) ? sanitize_text_field( (string) $input['nombre'] ) : '';
		if ( $nombre === '' ) {
			return new \WP_Error( 'gai_empty_nombre', __( 'El nombre es obligatorio.', 'gestion-academia-idiomas' ) );
		}

		if ( $this->repo->exists_nombre( $nombre, $id > 0 ? $id : null ) ) {
			return new \WP_Error( 'gai_duplicate_nombre', __( 'Ya existe un curso con ese nombre.', 'gestion-academia-idiomas' ) );
		}

		$fi = $this->normalize_date_field( $input['fecha_inicio'] ?? '' );
		if ( is_wp_error( $fi ) ) {
			return $fi;
		}
		$ff = $this->normalize_date_field( $input['fecha_fin'] ?? '' );
		if ( is_wp_error( $ff ) ) {
			return $ff;
		}
		$fecha_inicio = $fi;
		$fecha_fin    = $ff;

		if ( null !== $fecha_inicio && null !== $fecha_fin && strcmp( $fecha_fin, $fecha_inicio ) < 0 ) {
			return new \WP_Error(
				'gai_invalid_dates',
				__( 'La fecha de fin no puede ser anterior a la fecha de inicio.', 'gestion-academia-idiomas' )
			);
		}

		$activo = ! empty( $input['activo'] ) ? 1 : 0;

		$row = array(
			'nombre'        => $nombre,
			'fecha_inicio'  => $fecha_inicio,
			'fecha_fin'     => $fecha_fin,
			'activo'        => $activo,
		);

		if ( $id > 0 ) {
			$existing = $this->repo->find_by_id( $id );
			if ( null === $existing ) {
				return new \WP_Error( 'gai_not_found', __( 'Curso no encontrado.', 'gestion-academia-idiomas' ) );
			}
			$this->repo->update( $id, $row );
			if ( 1 === $activo ) {
				$this->repo->deactivate_all_except( $id );
			}
			return $id;
		}

		$new_id = $this->repo->insert( $row );
		if ( $new_id <= 0 ) {
			return new \WP_Error( 'gai_db_error', __( 'Error al crear el curso.', 'gestion-academia-idiomas' ) );
		}
		if ( 1 === $activo ) {
			$this->repo->deactivate_all_except( $new_id );
		}
		return $new_id;
	}

	/**
	 * @return string|null|\WP_Error
	 */
	private function normalize_date_field( mixed $raw ) {
		$value = trim( (string) $raw );
		if ( $value === '' ) {
			return null;
		}
		$d = \DateTimeImmutable::createFromFormat( 'Y-m-d', $value );
		if ( ! $d || $d->format( 'Y-m-d' ) !== $value ) {
			return new \WP_Error(
				'gai_invalid_date',
				__( 'Las fechas deben tener el formato AAAA-MM-DD.', 'gestion-academia-idiomas' )
			);
		}
		return $value;
	}
}
