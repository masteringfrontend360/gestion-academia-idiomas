<?php
/**
 * Activación: tablas, roles, capacidades y multisitio.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Activador del plugin.
 */
final class AIM_Activator {

	public const ROL_JEFE    = 'jefe_de_estudios';
	public const ROL_GESTOR = 'gestor_academia';

	/**
	 * Capacidad principal del plugin (menús y CRUD).
	 */
	public const CAP_MANAGE = 'manage_academia_idiomas';

	/**
	 * Ver datos privados de alumnos (documento, dirección, médicos…).
	 */
	public const CAP_VIEW_PRIVATE = 'view_academia_alumnos_private';

	/**
	 * Capacidad adicional para administradores.
	 */
	public const CAP_MANAGE_LEGACY = 'manage_academia';

	/**
	 * Mismas capacidades de academia que tenía antes solo el gestor (ahora para jefe de estudios).
	 *
	 * @return array<string, bool>
	 */
	public static function get_caps_jefe_estudios() {
		return array(
			'read'                 => true,
			self::CAP_MANAGE       => true,
			self::CAP_VIEW_PRIVATE => true,
		);
	}

	/**
	 * Capacidades ampliadas del gestor de academia (contenidos WP, usuarios limitados, editor de plugins).
	 *
	 * @return array<string, bool>
	 */
	public static function get_caps_gestor_academia() {
		$base = self::get_caps_jefe_estudios();

		$wp = array(
			// Entradas.
			'edit_posts'             => true,
			'publish_posts'          => true,
			'delete_posts'           => true,
			'edit_published_posts'   => true,
			'delete_published_posts' => true,
			'edit_others_posts'      => true,
			'delete_others_posts'    => true,
			'read_private_posts'     => true,
			'edit_private_posts'     => true,
			'delete_private_posts'   => true,
			// Páginas.
			'edit_pages'             => true,
			'publish_pages'          => true,
			'delete_pages'           => true,
			'edit_published_pages'   => true,
			'delete_published_pages' => true,
			'edit_others_pages'      => true,
			'delete_others_pages'    => true,
			'read_private_pages'     => true,
			'edit_private_pages'     => true,
			'delete_private_pages'   => true,
			// Medios y comentarios habituales con contenidos.
			'upload_files'           => true,
			'edit_files'             => true,
			'moderate_comments'      => true,
			'delete_comments'        => true,
			// Usuarios (restringidos en código a jefe_de_estudios y gestor_academia).
			'list_users'             => true,
			'create_users'           => true,
			'edit_users'             => true,
			'delete_users'           => true,
			'promote_users'          => true,
			// Código de plugins ya instalados (sin instalar/activar/borrar).
			'edit_plugins'           => true,
		);

		return array_merge( $base, $wp );
	}

	/**
	 * @param bool $network_wide Activación en red.
	 */
	public static function activate( $network_wide = false ) {
		if ( function_exists( 'is_multisite' ) && is_multisite() && $network_wide ) {
			global $wpdb;
			$blog_ids = $wpdb->get_col( "SELECT blog_id FROM {$wpdb->blogs}" );
			foreach ( $blog_ids as $blog_id ) {
				switch_to_blog( (int) $blog_id );
				self::activate_single_site();
				restore_current_blog();
			}
		} else {
			self::activate_single_site();
		}
	}

	/**
	 * Instalación en el sitio actual.
	 */
	public static function activate_single_site() {
		AIM_Database::install_tables();
		self::register_capabilities_and_role();
		update_option( 'aim_plugin_version', AIM_VERSION, false );
	}

	/**
	 * Nuevo blog en multisitio.
	 *
	 * @param \WP_Site $site Sitio.
	 */
	public static function on_initialize_site( $site ) {
		if ( ! is_multisite() ) {
			return;
		}
		if ( ! function_exists( 'is_plugin_active_for_network' ) || ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$active_network = is_plugin_active_for_network( AIM_PLUGIN_BASENAME );
		switch_to_blog( (int) $site->blog_id );
		$active_here = is_plugin_active( AIM_PLUGIN_BASENAME );
		if ( ! $active_network && ! $active_here ) {
			restore_current_blog();
			return;
		}
		AIM_Database::install_tables();
		self::register_capabilities_and_role();
		restore_current_blog();
	}

	/**
	 * Crea/actualiza roles y añade capacidades del plugin al administrador.
	 */
	public static function register_capabilities_and_role() {
		$caps_jefe   = self::get_caps_jefe_estudios();
		$caps_gestor = self::get_caps_gestor_academia();

		$jefe = get_role( self::ROL_JEFE );
		if ( ! $jefe ) {
			add_role(
				self::ROL_JEFE,
				__( 'Jefe/a de estudios', 'academia-idiomas-manager' ),
				$caps_jefe
			);
		} else {
			foreach ( array_keys( $caps_jefe ) as $cap ) {
				$jefe->add_cap( $cap );
			}
			$gestor_only = array_diff( array_keys( $caps_gestor ), array_keys( $caps_jefe ) );
			foreach ( $gestor_only as $cap ) {
				$jefe->remove_cap( $cap );
			}
		}

		$gestor = get_role( self::ROL_GESTOR );
		if ( ! $gestor ) {
			add_role( self::ROL_GESTOR, __( 'Gestor Academia', 'academia-idiomas-manager' ), $caps_gestor );
		} else {
			foreach ( array_keys( $caps_gestor ) as $cap ) {
				$gestor->add_cap( $cap );
			}
		}

		$admin = get_role( 'administrator' );
		if ( $admin ) {
			$admin->add_cap( self::CAP_MANAGE );
			$admin->add_cap( self::CAP_VIEW_PRIVATE );
			$admin->add_cap( self::CAP_MANAGE_LEGACY );
		}
	}

	/**
	 * Asegura caps en actualizaciones de versión del plugin.
	 */
	public static function maybe_upgrade() {
		$dbv = get_option( 'aim_db_version', '' );
		if ( $dbv !== AIM_DB_VERSION ) {
			AIM_Database::install_tables();
		}
		$ver = get_option( 'aim_plugin_version', '' );
		if ( $ver !== AIM_VERSION ) {
			AIM_Database::install_tables();
			self::register_capabilities_and_role();
			update_option( 'aim_plugin_version', AIM_VERSION, false );
		}
	}
}

add_action( 'wp_initialize_site', array( 'AIM_Activator', 'on_initialize_site' ), 20, 1 );
