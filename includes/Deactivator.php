<?php
/**
 * Desactivación: no eliminar datos ni roles.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Deactivator {

	public static function deactivate(): void {
		// Sin acciones destructivas: tablas, opciones y rol permanecen.
	}
}
