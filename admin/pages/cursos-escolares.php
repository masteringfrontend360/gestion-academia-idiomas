<?php
/**
 * Redirección: cursos unificados con aulas.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_safe_redirect( admin_url( 'admin.php?page=academia-idiomas-cursos-aulas' ) );
exit;
