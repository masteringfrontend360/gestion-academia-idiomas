<?php
/**
 * Base para repositorios que usan $wpdb.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Repositories;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class Abstract_Repository {

	protected \wpdb $wpdb;

	public function __construct( ?\wpdb $wpdb_instance = null ) {
		global $wpdb;
		$this->wpdb = $wpdb_instance ?? $wpdb;
	}

	/**
	 * Nombre de tabla sin prefijo (p. ej. gai_aulas).
	 */
	abstract protected function table_suffix(): string;

	protected function table(): string {
		return $this->wpdb->prefix . $this->table_suffix();
	}
}
