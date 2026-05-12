<?php
/**
 * Definición de tablas para dbDelta.
 *
 * No se declaran claves foráneas; la integridad crítica se valida en PHP.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Database;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Schema {

	/**
	 * Sentencias CREATE compatibles con dbDelta.
	 *
	 * @global \wpdb $wpdb
	 * @return array<int, string>
	 */
	public function get_tables_sql(): array {
		global $wpdb;

		$charset_collate = $wpdb->get_charset_collate();
		$p               = $wpdb->prefix;

		$tables = array();

		$tables[] = "CREATE TABLE {$p}gai_aulas (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(191) NOT NULL,
			capacidad smallint(5) unsigned NOT NULL DEFAULT 0,
			activo tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY nombre (nombre),
			KEY activo (activo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}gai_cursos_escolares (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(191) NOT NULL,
			fecha_inicio date NULL,
			fecha_fin date NULL,
			activo tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY nombre (nombre),
			KEY activo (activo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}gai_idiomas (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(191) NOT NULL,
			activo tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY nombre (nombre),
			KEY activo (activo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}gai_niveles (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			nombre varchar(191) NOT NULL,
			orden int(11) NOT NULL DEFAULT 0,
			activo tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY nombre (nombre),
			KEY orden (orden),
			KEY activo (activo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}gai_profesores (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			wp_user_id bigint(20) unsigned NULL,
			nombre varchar(191) NOT NULL,
			apellidos varchar(191) NOT NULL DEFAULT '',
			email varchar(255) NOT NULL,
			telefono varchar(50) NULL,
			activo tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			UNIQUE KEY email (email),
			UNIQUE KEY wp_user (wp_user_id),
			KEY activo (activo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}gai_idiomas_profesores (
			idioma_id bigint(20) unsigned NOT NULL,
			profesor_id bigint(20) unsigned NOT NULL,
			PRIMARY KEY  (idioma_id,profesor_id),
			KEY profesor (profesor_id),
			KEY idioma (idioma_id)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}gai_grupos (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			curso_id bigint(20) unsigned NOT NULL,
			idioma_id bigint(20) unsigned NOT NULL,
			nivel_id bigint(20) unsigned NOT NULL,
			aula_id bigint(20) unsigned NOT NULL,
			profesor_id bigint(20) unsigned NOT NULL,
			plazas_ofertadas smallint(5) unsigned NOT NULL DEFAULT 0,
			plazas_ocupadas smallint(5) unsigned NOT NULL DEFAULT 0,
			activo tinyint(1) NOT NULL DEFAULT 1,
			observaciones text NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY combo_curso_idioma_nivel_aula (curso_id,idioma_id,nivel_id,aula_id),
			KEY curso (curso_id),
			KEY idioma (idioma_id),
			KEY nivel (nivel_id),
			KEY aula (aula_id),
			KEY profesor (profesor_id),
			KEY activo (activo)
		) {$charset_collate};";

		$tables[] = "CREATE TABLE {$p}gai_grupo_horarios (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			grupo_id bigint(20) unsigned NOT NULL,
			dia_semana tinyint(3) unsigned NOT NULL,
			hora_inicio time NOT NULL,
			hora_fin time NOT NULL,
			activo tinyint(1) NOT NULL DEFAULT 1,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY grupo_dia (grupo_id,dia_semana,activo),
			KEY grupo (grupo_id)
		) {$charset_collate};";

		return $tables;
	}
}
