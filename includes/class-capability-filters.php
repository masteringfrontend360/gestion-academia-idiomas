<?php
/**
 * Restricciones de capacidades para el rol gestor_academia (usuarios y plugins).
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Filtros map_meta_cap y editable_roles.
 */
final class AIM_Capability_Filters {

	public const ROL_GESTOR = 'gestor_academia';
	public const ROL_JEFE  = 'jefe_de_estudios';

	/**
	 * Roles que un gestor de academia puede crear, editar o eliminar.
	 *
	 * @return array<int, string>
	 */
	public static function roles_gestor_puede_administrar() {
		return array( self::ROL_GESTOR, self::ROL_JEFE );
	}

	public static function init() {
		add_filter( 'editable_roles', array( __CLASS__, 'filter_editable_roles' ), 20, 1 );
		add_filter( 'map_meta_cap', array( __CLASS__, 'filter_map_meta_cap' ), 20, 4 );
	}

	/**
	 * @param array<string, array<string, bool>> $roles Roles global $wp_roles->roles keys.
	 * @return array<string, array<string, bool>>
	 */
	public static function filter_editable_roles( $roles ) {
		$user = wp_get_current_user();
		if ( ! $user || ! $user->ID ) {
			return $roles;
		}
		if ( ! in_array( self::ROL_GESTOR, (array) $user->roles, true ) || user_can( $user, 'manage_options' ) ) {
			return $roles;
		}

		$allowed = self::roles_gestor_puede_administrar();
		foreach ( array_keys( $roles ) as $slug ) {
			if ( ! in_array( $slug, $allowed, true ) ) {
				unset( $roles[ $slug ] );
			}
		}
		return $roles;
	}

	/**
	 * @param string[]               $caps    Capacidades requeridas.
	 * @param string                 $cap     Capacidad solicitada.
	 * @param int                    $user_id Usuario sobre el que se evalúa.
	 * @param array<int, mixed>      $args    Argumentos extra.
	 * @return string[]
	 */
	public static function filter_map_meta_cap( $caps, $cap, $user_id, $args ) {
		$user = get_userdata( $user_id );
		if ( ! $user || ! in_array( self::ROL_GESTOR, (array) $user->roles, true ) || user_can( $user, 'manage_options' ) ) {
			return $caps;
		}

		$bloquear_plugins = array(
			'install_plugins',
			'update_plugins',
			'delete_plugins',
			'activate_plugins',
			'deactivate_plugins',
			'resume_plugins',
			'upgrade_plugins',
		);
		if ( in_array( $cap, $bloquear_plugins, true ) ) {
			$caps[] = 'do_not_allow';
			return $caps;
		}

		if ( ! in_array( $cap, array( 'edit_user', 'delete_user', 'promote_user', 'remove_user' ), true ) ) {
			return $caps;
		}

		$target_id = isset( $args[0] ) ? (int) $args[0] : 0;
		if ( ! $target_id ) {
			return $caps;
		}

		if ( (int) $user_id === $target_id && 'delete_user' === $cap ) {
			return $caps;
		}

		$target = get_userdata( $target_id );
		if ( ! $target ) {
			return $caps;
		}

		if ( user_can( $target, 'manage_options' ) ) {
			return array( 'do_not_allow' );
		}

		$allowed = self::roles_gestor_puede_administrar();
		foreach ( (array) $target->roles as $role ) {
			if ( ! in_array( $role, $allowed, true ) ) {
				return array( 'do_not_allow' );
			}
		}

		return $caps;
	}
}
