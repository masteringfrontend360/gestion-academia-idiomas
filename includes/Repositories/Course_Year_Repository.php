<?php
/**
 * Acceso a datos: cursos escolares.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Repositories;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Course_Year_Repository extends Abstract_Repository {

	protected function table_suffix(): string {
		return 'gai_cursos_escolares';
	}

	public function count_all(): int {
		$sql = 'SELECT COUNT(*) FROM ' . $this->table();
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- tabla controlada internamente.
		return (int) $this->wpdb->get_var( $sql );
	}

	public function find_by_id( int $id ): ?array {
		$sql = $this->wpdb->prepare(
			'SELECT * FROM ' . $this->table() . ' WHERE id = %d LIMIT 1',
			$id
		);
		$row = $this->wpdb->get_row( $sql, ARRAY_A );
		return is_array( $row ) ? $row : null;
	}

	public function exists_nombre( string $nombre, ?int $exclude_id = null ): bool {
		if ( null !== $exclude_id ) {
			$sql = $this->wpdb->prepare(
				'SELECT id FROM ' . $this->table() . ' WHERE nombre = %s AND id <> %d LIMIT 1',
				$nombre,
				$exclude_id
			);
		} else {
			$sql = $this->wpdb->prepare(
				'SELECT id FROM ' . $this->table() . ' WHERE nombre = %s LIMIT 1',
				$nombre
			);
		}
		return (bool) $this->wpdb->get_var( $sql );
	}

	/**
	 * @return array<int, array<string, mixed>>
	 */
	public function search_paginated( string $search, int $page, int $per_page, string $orderby, string $order ): array {
		$offset = max( 0, ( $page - 1 ) * $per_page );
		$allowed  = array( 'id', 'nombre', 'fecha_inicio', 'fecha_fin', 'activo', 'created_at' );
		$orderby  = in_array( $orderby, $allowed, true ) ? $orderby : 'nombre';
		$order    = strtoupper( $order ) === 'DESC' ? 'DESC' : 'ASC';

		$where = '1=1';
		$params = array();
		if ( $search !== '' ) {
			$where    = 'nombre LIKE %s';
			$params[] = '%' . $this->wpdb->esc_like( $search ) . '%';
		}

		$sql = "SELECT * FROM {$this->table()} WHERE {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
		if ( $params ) {
			$sql = $this->wpdb->prepare( $sql, array_merge( $params, array( $per_page, $offset ) ) );
		} else {
			$sql = $this->wpdb->prepare( $sql, $per_page, $offset );
		}

		$rows = $this->wpdb->get_results( $sql, ARRAY_A );
		return is_array( $rows ) ? $rows : array();
	}

	public function count_search( string $search ): int {
		$where = '1=1';
		$params = array();
		if ( $search !== '' ) {
			$where    = 'nombre LIKE %s';
			$params[] = '%' . $this->wpdb->esc_like( $search ) . '%';
		}
		$sql = "SELECT COUNT(*) FROM {$this->table()} WHERE {$where}";
		if ( $params ) {
			$sql = $this->wpdb->prepare( $sql, $params );
		}
		return (int) $this->wpdb->get_var( $sql );
	}

	public function insert( array $data ): int {
		$data['created_at'] = $data['created_at'] ?? current_time( 'mysql' );
		$data['updated_at'] = $data['updated_at'] ?? current_time( 'mysql' );
		$result             = $this->wpdb->insert( $this->table(), $data );
		if ( false === $result ) {
			return 0;
		}
		return (int) $this->wpdb->insert_id;
	}

	public function update( int $id, array $data ): bool {
		$data['updated_at'] = current_time( 'mysql' );
		return false !== $this->wpdb->update( $this->table(), $data, array( 'id' => $id ) );
	}

	public function set_active( int $id, bool $active ): bool {
		return $this->update( $id, array( 'activo' => $active ? 1 : 0 ) );
	}

	public function deactivate_all_except( int $except_id ): void {
		$this->wpdb->query(
			$this->wpdb->prepare(
				'UPDATE ' . $this->table() . ' SET activo = 0, updated_at = %s WHERE id <> %d',
				current_time( 'mysql' ),
				$except_id
			)
		);
	}

	public function count_active(): int {
		$sql = 'SELECT COUNT(*) FROM ' . $this->table() . ' WHERE activo = 1';
		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared
		return (int) $this->wpdb->get_var( $sql );
	}
}
