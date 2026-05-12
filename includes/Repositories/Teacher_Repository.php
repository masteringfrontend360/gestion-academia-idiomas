<?php
/**
 * Acceso a datos: profesores (MVP Fase 3: CRUD completo).
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Repositories;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Teacher_Repository extends Abstract_Repository {

	protected function table_suffix(): string {
		return 'gai_profesores';
	}

	public function count_active(): int {
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $this->wpdb->get_var( 'SELECT COUNT(*) FROM ' . $this->table() . ' WHERE activo = 1' );
	}
}
