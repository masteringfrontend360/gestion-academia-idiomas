<?php
/**
 * Desinstalación del plugin Gestión Academia de Idiomas.
 *
 * Por defecto NO se eliminan tablas ni opciones para evitar pérdida de datos.
 * Si en el futuro se añade una opción explícita "Borrar datos al desinstalar",
 * implementar aquí esa rama y documentarla en el README.
 *
 * @package GAI
 */

declare( strict_types=1 );

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

// Intencionalmente vacío en el MVP.
