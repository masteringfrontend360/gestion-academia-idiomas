<?php
/**
 * Reglas de negocio: aulas.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Services;

use GAI\Repositories\Classroom_Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Classroom_Service {

	private Classroom_Repository $repo;

	public function __construct( ?Classroom_Repository $repo = null ) {
		$this->repo = $repo ?? new Classroom_Repository();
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
			return new \WP_Error( 'gai_duplicate_nombre', __( 'Ya existe un aula con ese nombre.', 'gestion-academia-idiomas' ) );
		}

		$capacidad = isset( $input['capacidad'] ) ? (int) $input['capacidad'] : 0;
		if ( $capacidad < 0 ) {
			return new \WP_Error( 'gai_invalid_capacidad', __( 'La capacidad no puede ser negativa.', 'gestion-academia-idiomas' ) );
		}

		$activo = ! empty( $input['activo'] ) ? 1 : 0;
		$row    = array(
			'nombre'    => $nombre,
			'capacidad' => $capacidad,
			'activo'    => $activo,
		);

		if ( $id > 0 ) {
			$existing = $this->repo->find_by_id( $id );
			if ( null === $existing ) {
				return new \WP_Error( 'gai_not_found', __( 'Aula no encontrada.', 'gestion-academia-idiomas' ) );
			}
			$this->repo->update( $id, $row );
			return $id;
		}

		$new_id = $this->repo->insert( $row );
		if ( $new_id <= 0 ) {
			return new \WP_Error( 'gai_db_error', __( 'Error al crear el aula.', 'gestion-academia-idiomas' ) );
		}
		return $new_id;
	}
}
