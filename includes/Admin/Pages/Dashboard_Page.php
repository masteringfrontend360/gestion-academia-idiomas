<?php
/**
 * Dashboard del plugin con métricas básicas.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Admin\Pages;

use GAI\Capabilities\Capability_Manager;
use GAI\Repositories\Classroom_Repository;
use GAI\Repositories\Course_Year_Repository;
use GAI\Repositories\Group_Repository;
use GAI\Repositories\Language_Repository;
use GAI\Repositories\Level_Repository;
use GAI\Repositories\Teacher_Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Dashboard_Page {

	public static function register(): void {
		// Sin acciones POST en esta pantalla por ahora.
	}

	public static function render(): void {
		if ( ! current_user_can( Capability_Manager::CAP_MANAGE_ACADEMY ) ) {
			wp_die( esc_html__( 'No tienes permisos para acceder a esta pantalla.', 'gestion-academia-idiomas' ) );
		}

		$courses   = new Course_Year_Repository();
		$languages = new Language_Repository();
		$levels    = new Level_Repository();
		$classrooms = new Classroom_Repository();
		$teachers  = new Teacher_Repository();
		$groups    = new Group_Repository();

		$stats = array(
			array(
				'label' => __( 'Cursos escolares (total)', 'gestion-academia-idiomas' ),
				'value' => $courses->count_all(),
			),
			array(
				'label' => __( 'Idiomas activos', 'gestion-academia-idiomas' ),
				'value' => $languages->count_active(),
			),
			array(
				'label' => __( 'Niveles activos', 'gestion-academia-idiomas' ),
				'value' => $levels->count_active(),
			),
			array(
				'label' => __( 'Aulas activas', 'gestion-academia-idiomas' ),
				'value' => $classrooms->count_active(),
			),
			array(
				'label' => __( 'Profesores activos', 'gestion-academia-idiomas' ),
				'value' => $teachers->count_active(),
			),
			array(
				'label' => __( 'Grupos activos', 'gestion-academia-idiomas' ),
				'value' => $groups->count_active(),
			),
		);

		echo '<div class="wrap gai-admin-wrap">';
		echo '<h1>' . esc_html__( 'Dashboard — Academia de idiomas', 'gestion-academia-idiomas' ) . '</h1>';
		echo '<p class="gai-muted">' . esc_html__( 'Resumen rápido del estado del centro.', 'gestion-academia-idiomas' ) . '</p>';

		echo '<div class="gai-card-grid">';
		foreach ( $stats as $stat ) {
			echo '<div class="gai-stat-card">';
			echo '<strong>' . esc_html( (string) (int) $stat['value'] ) . '</strong>';
			echo '<span>' . esc_html( $stat['label'] ) . '</span>';
			echo '</div>';
		}
		echo '</div>';

		echo '</div>';
	}
}
