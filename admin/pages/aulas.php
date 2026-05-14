<?php
/**
 * Redirección: aulas unificadas con cursos escolares.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

wp_safe_redirect( admin_url( 'admin.php?page=academia-idiomas-cursos-aulas' ) );
exit;
