<?php
/**
 * Creación y actualización de tablas con dbDelta().
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Esquema de base de datos del plugin (prefijo $wpdb->prefix + aim_).
 */
final class AIM_Database {

	/**
	 * Ejecuta dbDelta sobre todas las tablas.
	 */
	public static function install_tables() {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset_collate = $wpdb->get_charset_collate();
		$sql             = self::get_schema_sql( $charset_collate );

		foreach ( $sql as $statement ) {
			dbDelta( $statement );
		}

		update_option( 'aim_db_version', AIM_DB_VERSION, false );
	}

	/**
	 * Sentencias CREATE compatibles con dbDelta.
	 *
	 * @param string $charset_collate Charset collate.
	 * @return array<int, string>
	 */
	public static function get_schema_sql( $charset_collate ) {
		global $wpdb;
		$p = $wpdb->prefix;

		$tables = array();

		$tables[] = "CREATE TABLE {$p}aim_idiomas (
			id int(10) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(100) NOT NULL,
			codigo varchar(5) DEFAULT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY nombre (nombre),
			UNIQUE KEY codigo (codigo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_niveles (
			id int(10) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(50) NOT NULL,
			orden int(11) NOT NULL DEFAULT 0,
			PRIMARY KEY  (id),
			KEY orden (orden)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_cursos_escolares (
			id int(10) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(50) NOT NULL,
			fecha_inicio date DEFAULT NULL,
			fecha_fin date DEFAULT NULL,
			activo tinyint(1) NOT NULL DEFAULT 1,
			PRIMARY KEY  (id),
			UNIQUE KEY nombre (nombre),
			KEY activo (activo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_profesores (
			id int(10) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(100) NOT NULL,
			apellidos varchar(150) NOT NULL,
			email varchar(100) DEFAULT NULL,
			telefono varchar(20) DEFAULT NULL,
			activo tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			KEY activo (activo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_idiomas_profesores (
			profesor_id int(10) unsigned NOT NULL,
			idioma_id int(10) unsigned NOT NULL,
			PRIMARY KEY  (profesor_id,idioma_id),
			KEY idioma_id (idioma_id)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_aulas (
			id int(10) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(100) NOT NULL,
			capacidad int(11) DEFAULT NULL,
			activo tinyint(1) NOT NULL DEFAULT 1,
			PRIMARY KEY  (id),
			UNIQUE KEY nombre (nombre),
			KEY activo (activo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_grupos (
			id int(10) unsigned NOT NULL AUTO_INCREMENT,
			codigo varchar(50) NOT NULL,
			idioma_id int(10) unsigned NOT NULL,
			nivel_id int(10) unsigned NOT NULL,
			curso_escolar_id int(10) unsigned NOT NULL,
			profesor_id int(10) unsigned NOT NULL,
			aula_id int(10) unsigned NOT NULL,
			plazas_total int(11) NOT NULL DEFAULT 12,
			color varchar(7) DEFAULT NULL,
			activo tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (id),
			UNIQUE KEY codigo (codigo),
			UNIQUE KEY idx_grupo_unico (idioma_id,nivel_id,curso_escolar_id),
			KEY profesor_id (profesor_id),
			KEY aula_id (aula_id),
			KEY activo (activo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_horarios (
			id int(10) unsigned NOT NULL AUTO_INCREMENT,
			dia_semana int(11) NOT NULL,
			hora_inicio time NOT NULL,
			hora_fin time NOT NULL,
			PRIMARY KEY  (id),
			KEY dia_semana (dia_semana)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_grupos_horarios (
			grupo_id int(10) unsigned NOT NULL,
			horario_id int(10) unsigned NOT NULL,
			PRIMARY KEY  (grupo_id,horario_id),
			KEY horario_id (horario_id)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_alumnos (
			id int(10) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(100) NOT NULL,
			apellidos varchar(150) NOT NULL,
			email varchar(100) DEFAULT NULL,
			telefono varchar(20) DEFAULT NULL,
			fecha_nacimiento date DEFAULT NULL,
			fecha_alta datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			activo tinyint(1) NOT NULL DEFAULT 1,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			KEY activo (activo),
			KEY nombre_apellidos (nombre,apellidos)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_alumnos_private (
			alumno_id int(10) unsigned NOT NULL,
			documento_identidad varchar(20) NOT NULL,
			tipo_documento enum('DNI','NIE','Pasaporte') NOT NULL DEFAULT 'DNI',
			direccion text,
			codigo_postal varchar(10) DEFAULT NULL,
			poblacion varchar(100) DEFAULT NULL,
			datos_medicos text,
			observaciones text,
			created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			PRIMARY KEY  (alumno_id),
			UNIQUE KEY documento_identidad (documento_identidad)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_matriculas (
			id int(10) unsigned NOT NULL AUTO_INCREMENT,
			alumno_id int(10) unsigned NOT NULL,
			grupo_id int(10) unsigned NOT NULL,
			fecha_matricula datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
			estado enum('activo','baja','suspendido') NOT NULL DEFAULT 'activo',
			PRIMARY KEY  (id),
			UNIQUE KEY alumno_grupo (alumno_id,grupo_id),
			KEY grupo_estado (grupo_id,estado),
			KEY alumno_id (alumno_id)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_calendario_cierre (
			fecha date NOT NULL,
			tipo varchar(32) NOT NULL DEFAULT 'cierre',
			titulo varchar(200) DEFAULT NULL,
			notas text,
			PRIMARY KEY  (fecha),
			KEY tipo (tipo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}aim_calendario_grupo_suspendido (
			grupo_id int(10) unsigned NOT NULL,
			fecha date NOT NULL,
			PRIMARY KEY  (grupo_id,fecha),
			KEY fecha (fecha)
		) {$charset_collate};";

		return $tables;
	}

	/**
	 * Elimina todas las tablas del plugin (desinstalación).
	 */
	public static function drop_tables() {
		global $wpdb;
		$tables = array(
			'aim_calendario_grupo_suspendido',
			'aim_calendario_cierre',
			'aim_matriculas',
			'aim_grupos_horarios',
			'aim_horarios',
			'aim_alumnos_private',
			'aim_alumnos',
			'aim_grupos',
			'aim_idiomas_profesores',
			'aim_profesores',
			'aim_aulas',
			'aim_cursos_escolares',
			'aim_niveles',
			'aim_idiomas',
		);
		foreach ( $tables as $t ) {
			// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- table names are controlled.
			$wpdb->query( "DROP TABLE IF EXISTS {$wpdb->prefix}{$t}" );
		}
		delete_option( 'aim_db_version' );
	}
}
