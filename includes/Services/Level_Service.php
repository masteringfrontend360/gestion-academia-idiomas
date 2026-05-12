<?php
/**
 * Reglas de negocio: niveles.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Services;

use GAI\Repositories\Level_Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Level_Service {

	private Level_Repository $repo;

	public function __construct( ?Level_Repository $repo = null ) {
		$this->repo = $repo ?? new Level_Repository();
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
			return new \WP_Error( 'gai_duplicate_nombre', __( 'Ya existe un nivel con ese nombre.', 'gestion-academia-idiomas' ) );
		}

		$orden = isset( $input['orden'] ) ? (int) $input['orden'] : 0;
		if ( $orden < 0 ) {
			return new \WP_Error( 'gai_invalid_orden', __( 'El orden debe ser un número mayor o igual que cero.', 'gestion-academia-idiomas' ) );
		}

		$activo = ! empty( $input['activo'] ) ? 1 : 0;
		$row    = array(
			'nombre' => $nombre,
			'orden'  => $orden,
			'activo' => $activo,
		);

		if ( $id > 0 ) {
			$existing = $this->repo->find_by_id( $id );
			if ( null === $existing ) {
				return new \WP_Error( 'gai_not_found', __( 'Nivel no encontrado.', 'gestion-academia-idiomas' ) );
			}
			$this->repo->update( $id, $row );
			return $id;
		}

		$new_id = $this->repo->insert( $row );
		if ( $new_id <= 0 ) {
			return new \WP_Error( 'gai_db_error', __( 'Error al crear el nivel.', 'gestion-academia-idiomas' ) );
		}
		return $new_id;
	}
}
