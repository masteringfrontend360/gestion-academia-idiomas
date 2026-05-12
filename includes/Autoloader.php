<?php
/**
 * Autoload simple PSR-4 para el prefijo GAI\ bajo includes/.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Autoloader {

	private const PREFIX = 'GAI\\';

	public static function register(): void {
		spl_autoload_register( array( self::class, 'autoload' ) );
	}

	/**
	 * @param class-string $class Nombre de clase completamente cualificado.
	 */
	public static function autoload( string $class ): void {
		if ( strpos( $class, self::PREFIX ) !== 0 ) {
			return;
		}

		$relative = substr( $class, strlen( self::PREFIX ) );
		$relative = str_replace( '\\', DIRECTORY_SEPARATOR, $relative );
		$file     = \GAI_PLUGIN_DIR . 'includes/' . $relative . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
