<?php
/**
 * Menús de administración del plugin.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Admin;

use GAI\Admin\Pages\Classrooms_Page;
use GAI\Admin\Pages\Course_Years_Page;
use GAI\Admin\Pages\Dashboard_Page;
use GAI\Admin\Pages\Groups_Stub_Page;
use GAI\Admin\Pages\Languages_Page;
use GAI\Admin\Pages\Levels_Page;
use GAI\Admin\Pages\Settings_Page;
use GAI\Admin\Pages\Teachers_Stub_Page;
use GAI\Capabilities\Capability_Manager;
use GAI\Helpers\Notice;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Admin_Menu {

	public const PARENT_SLUG = 'gai-root';

	public function register(): void {
		Notice::register();

		add_action( 'admin_menu', array( $this, 'add_menus' ) );

		Dashboard_Page::register();
		Course_Years_Page::register();
		Languages_Page::register();
		Levels_Page::register();
		Classrooms_Page::register();
		Teachers_Stub_Page::register();
		Groups_Stub_Page::register();
		Settings_Page::register();
	}

	public function add_menus(): void {
		add_menu_page(
			__( 'Gestión Academia de Idiomas', 'gestion-academia-idiomas' ),
			__( 'Academia idiomas', 'gestion-academia-idiomas' ),
			Capability_Manager::CAP_MANAGE_ACADEMY,
			self::PARENT_SLUG,
			array( Dashboard_Page::class, 'render' ),
			'dashicons-welcome-learn-more',
			58
		);

		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Dashboard', 'gestion-academia-idiomas' ),
			__( 'Dashboard', 'gestion-academia-idiomas' ),
			Capability_Manager::CAP_MANAGE_ACADEMY,
			self::PARENT_SLUG,
			array( Dashboard_Page::class, 'render' )
		);

		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Cursos escolares', 'gestion-academia-idiomas' ),
			__( 'Cursos escolares', 'gestion-academia-idiomas' ),
			Capability_Manager::CAP_MANAGE_COURSES,
			Course_Years_Page::SLUG,
			array( Course_Years_Page::class, 'render' )
		);

		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Idiomas', 'gestion-academia-idiomas' ),
			__( 'Idiomas', 'gestion-academia-idiomas' ),
			Capability_Manager::CAP_MANAGE_LANGUAGES,
			Languages_Page::SLUG,
			array( Languages_Page::class, 'render' )
		);

		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Niveles', 'gestion-academia-idiomas' ),
			__( 'Niveles', 'gestion-academia-idiomas' ),
			Capability_Manager::CAP_MANAGE_LEVELS,
			Levels_Page::SLUG,
			array( Levels_Page::class, 'render' )
		);

		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Aulas', 'gestion-academia-idiomas' ),
			__( 'Aulas', 'gestion-academia-idiomas' ),
			Capability_Manager::CAP_MANAGE_CLASSROOMS,
			Classrooms_Page::SLUG,
			array( Classrooms_Page::class, 'render' )
		);

		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Profesores', 'gestion-academia-idiomas' ),
			__( 'Profesores', 'gestion-academia-idiomas' ),
			Capability_Manager::CAP_MANAGE_TEACHERS,
			Teachers_Stub_Page::SLUG,
			array( Teachers_Stub_Page::class, 'render' )
		);

		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Grupos', 'gestion-academia-idiomas' ),
			__( 'Grupos', 'gestion-academia-idiomas' ),
			Capability_Manager::CAP_MANAGE_GROUPS,
			Groups_Stub_Page::SLUG,
			array( Groups_Stub_Page::class, 'render' )
		);

		add_submenu_page(
			self::PARENT_SLUG,
			__( 'Ajustes', 'gestion-academia-idiomas' ),
			__( 'Ajustes', 'gestion-academia-idiomas' ),
			Capability_Manager::CAP_MANAGE_SETTINGS,
			Settings_Page::SLUG,
			array( Settings_Page::class, 'render' )
		);
	}
}
