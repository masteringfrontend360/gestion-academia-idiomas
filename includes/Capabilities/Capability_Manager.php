<?php
/**
 * Rol jefe_estudios y capacidades del plugin.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Capabilities;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Capability_Manager {

	public const CAP_MANAGE_ACADEMY   = 'gai_manage_academy';
	public const CAP_MANAGE_COURSES   = 'gai_manage_courses';
	public const CAP_MANAGE_LANGUAGES = 'gai_manage_languages';
	public const CAP_MANAGE_LEVELS    = 'gai_manage_levels';
	public const CAP_MANAGE_CLASSROOMS = 'gai_manage_classrooms';
	public const CAP_MANAGE_TEACHERS  = 'gai_manage_teachers';
	public const CAP_MANAGE_GROUPS    = 'gai_manage_groups';
	public const CAP_MANAGE_SETTINGS  = 'gai_manage_settings';

	/**
	 * @return array<string, bool>
	 */
	public function get_plugin_capabilities(): array {
		return array(
			self::CAP_MANAGE_ACADEMY   => true,
			self::CAP_MANAGE_COURSES   => true,
			self::CAP_MANAGE_LANGUAGES => true,
			self::CAP_MANAGE_LEVELS    => true,
			self::CAP_MANAGE_CLASSROOMS => true,
			self::CAP_MANAGE_TEACHERS  => true,
			self::CAP_MANAGE_GROUPS    => true,
			self::CAP_MANAGE_SETTINGS  => true,
		);
	}

	public function install_roles_and_capabilities(): void {
		$caps = $this->get_plugin_capabilities();

		$role = get_role( 'jefe_estudios' );
		if ( ! $role ) {
			add_role(
				'jefe_estudios',
				__( 'Jefe/a de estudios', 'gestion-academia-idiomas' ),
				$caps
			);
		} else {
			foreach ( array_keys( $caps ) as $cap ) {
				$role->add_cap( $cap );
			}
		}

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			foreach ( array_keys( $caps ) as $cap ) {
				$admin->add_cap( $cap );
			}
		}

		update_option( 'gai_caps_version', \GAI_VERSION, false );
	}

	/**
	 * Asegura que el administrador tenga las caps si se añaden nuevas en versiones futuras.
	 */
	public function maybe_upgrade_capabilities(): void {
		$stored = get_option( 'gai_caps_version', '' );
		if ( $stored === \GAI_VERSION ) {
			return;
		}

		$this->install_roles_and_capabilities();
	}
}
