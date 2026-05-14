<?php
/**
 * Admin: menús, assets y carga de páginas.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Controlador del área de administración.
 */
final class AIM_Admin {

	/**
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * @return self
	 */
	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	public function hooks() {
		add_action( 'admin_menu', array( $this, 'register_menus' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_notices', array( $this, 'admin_notices' ) );
	}

	public function register_menus() {
		$cap = AIM_Activator::CAP_MANAGE;

		if ( ! current_user_can( $cap ) && ! current_user_can( 'manage_academia' ) ) {
			return;
		}

		add_menu_page(
			__( 'Academia Idiomas', 'academia-idiomas-manager' ),
			__( 'Academia Idiomas', 'academia-idiomas-manager' ),
			$cap,
			'academia-idiomas',
			array( $this, 'render_dashboard' ),
			'dashicons-welcome-learn-more',
			56
		);

		add_submenu_page(
			'academia-idiomas',
			__( 'Panel', 'academia-idiomas-manager' ),
			__( 'Panel', 'academia-idiomas-manager' ),
			$cap,
			'academia-idiomas',
			array( $this, 'render_dashboard' )
		);

		add_submenu_page(
			'academia-idiomas',
			__( 'Idiomas y niveles', 'academia-idiomas-manager' ),
			__( 'Idiomas y niveles', 'academia-idiomas-manager' ),
			$cap,
			'academia-idiomas-idiomas-niveles',
			array( $this, 'render_idiomas_niveles' )
		);

		add_submenu_page(
			'academia-idiomas',
			__( 'Cursos y aulas', 'academia-idiomas-manager' ),
			__( 'Cursos y aulas', 'academia-idiomas-manager' ),
			$cap,
			'academia-idiomas-cursos-aulas',
			array( $this, 'render_cursos_aulas' )
		);

		add_submenu_page(
			'academia-idiomas',
			__( 'Profesores', 'academia-idiomas-manager' ),
			__( 'Profesores', 'academia-idiomas-manager' ),
			$cap,
			'academia-idiomas-profesores',
			array( $this, 'render_profesores' )
		);

		add_submenu_page(
			'academia-idiomas',
			__( 'Grupos', 'academia-idiomas-manager' ),
			__( 'Grupos', 'academia-idiomas-manager' ),
			$cap,
			'academia-idiomas-grupos',
			array( $this, 'render_grupos' )
		);

		add_submenu_page(
			'academia-idiomas',
			__( 'Horarios', 'academia-idiomas-manager' ),
			__( 'Horarios', 'academia-idiomas-manager' ),
			$cap,
			'academia-idiomas-horarios',
			array( $this, 'render_horarios' )
		);

		add_submenu_page(
			'academia-idiomas',
			__( 'Alumnos', 'academia-idiomas-manager' ),
			__( 'Alumnos', 'academia-idiomas-manager' ),
			$cap,
			'academia-idiomas-alumnos',
			array( $this, 'render_alumnos' )
		);

		add_submenu_page(
			'academia-idiomas',
			__( 'Matrículas', 'academia-idiomas-manager' ),
			__( 'Matrículas', 'academia-idiomas-manager' ),
			$cap,
			'academia-idiomas-matriculas',
			array( $this, 'render_matriculas' )
		);

		add_submenu_page(
			'academia-idiomas',
			__( 'Buscar alumnos', 'academia-idiomas-manager' ),
			__( 'Buscar alumnos', 'academia-idiomas-manager' ),
			$cap,
			'academia-idiomas-buscar',
			array( $this, 'render_buscar' )
		);
	}

	/**
	 * Comprueba capacidad de gestión (incluye manage_academia para administradores).
	 */
	private function auth_manage() {
		if ( ! current_user_can( AIM_Activator::CAP_MANAGE ) && ! current_user_can( 'manage_academia' ) ) {
			wp_die( esc_html__( 'No tienes permisos para acceder a esta sección.', 'academia-idiomas-manager' ) );
		}
	}

	public function render_dashboard() {
		$this->auth_manage();
		require AIM_PLUGIN_DIR . 'admin/pages/dashboard.php';
	}

	public function render_idiomas_niveles() {
		$this->auth_manage();
		require AIM_PLUGIN_DIR . 'admin/pages/idiomas-niveles.php';
	}

	public function render_cursos_aulas() {
		$this->auth_manage();
		require AIM_PLUGIN_DIR . 'admin/pages/cursos-aulas.php';
	}

	public function render_profesores() {
		$this->auth_manage();
		require AIM_PLUGIN_DIR . 'admin/pages/profesores.php';
	}

	public function render_grupos() {
		$this->auth_manage();
		require AIM_PLUGIN_DIR . 'admin/pages/grupos.php';
	}

	public function render_horarios() {
		$this->auth_manage();
		require AIM_PLUGIN_DIR . 'admin/pages/horarios.php';
	}

	public function render_alumnos() {
		$this->auth_manage();
		require AIM_PLUGIN_DIR . 'admin/pages/alumnos.php';
	}

	public function render_matriculas() {
		$this->auth_manage();
		require AIM_PLUGIN_DIR . 'admin/pages/matriculas.php';
	}

	public function render_buscar() {
		$this->auth_manage();
		require AIM_PLUGIN_DIR . 'admin/pages/buscar-alumnos.php';
	}

	/**
	 * @param string $hook Sufijo de pantalla.
	 */
	public function enqueue_assets( $hook ) {
		if ( false === strpos( (string) $hook, 'academia-idiomas' ) ) {
			return;
		}
		if ( ! current_user_can( AIM_Activator::CAP_MANAGE ) && ! current_user_can( 'manage_academia' ) ) {
			return;
		}

		wp_enqueue_style(
			'aim-admin',
			AIM_PLUGIN_URL . 'admin/assets/css/admin.css',
			array(),
			AIM_VERSION
		);

		wp_enqueue_script(
			'aim-admin',
			AIM_PLUGIN_URL . 'admin/assets/js/admin.js',
			array( 'jquery' ),
			AIM_VERSION,
			true
		);
	}

	public function admin_notices() {
		if ( empty( $_GET['aim_msg'] ) ) {
			return;
		}
		if ( ! isset( $_GET['page'] ) || false === strpos( sanitize_key( wp_unslash( $_GET['page'] ) ), 'academia-idiomas' ) ) {
			return;
		}
		if ( ! current_user_can( AIM_Activator::CAP_MANAGE ) && ! current_user_can( 'manage_academia' ) ) {
			return;
		}

		$msg = sanitize_text_field( wp_unslash( $_GET['aim_msg'] ) );
		$map = array(
			'added'      => array( 'success', __( 'Registro creado correctamente.', 'academia-idiomas-manager' ) ),
			'updated'    => array( 'success', __( 'Registro actualizado correctamente.', 'academia-idiomas-manager' ) ),
			'saved'      => array( 'success', __( 'Cambios guardados correctamente.', 'academia-idiomas-manager' ) ),
			'saved_bulk' => array( 'success', __( 'Franjas horarias añadidas correctamente.', 'academia-idiomas-manager' ) ),
			'deleted'    => array( 'success', __( 'Registro eliminado.', 'academia-idiomas-manager' ) ),
			'error'      => array( 'error', __( 'No se pudo completar la operación.', 'academia-idiomas-manager' ) ),
		);
		if ( ! isset( $map[ $msg ] ) ) {
			return;
		}
		printf(
			'<div class="notice notice-%1$s is-dismissible"><p>%2$s</p></div>',
			esc_attr( $map[ $msg ][0] ),
			esc_html( $map[ $msg ][1] )
		);
	}
}
