<?php
/**
 * Buscador global de alumnos.
 *
 * @package Academia_Idiomas_Manager
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $wpdb;

$q = isset( $_GET['aim_q'] ) ? sanitize_text_field( wp_unslash( $_GET['aim_q'] ) ) : '';
$res = array();
if ( strlen( $q ) >= 2 ) {
	$like = '%' . $wpdb->esc_like( $q ) . '%';
	$res  = $wpdb->get_results(
		$wpdb->prepare(
			'SELECT * FROM ' . aim_table( 'alumnos' ) . ' WHERE nombre LIKE %s OR apellidos LIKE %s OR email LIKE %s ORDER BY apellidos ASC LIMIT 50',
			$like,
			$like,
			$like
		),
		ARRAY_A
	);
}

?>
<div class="wrap aim-wrap">
	<h1><?php esc_html_e( 'Buscar alumnos', 'academia-idiomas-manager' ); ?></h1>
	<form method="get" class="aim-form aim-search-form">
		<input type="hidden" name="page" value="academia-idiomas-buscar" />
		<p>
			<label for="aim_q" class="screen-reader-text"><?php esc_html_e( 'Término de búsqueda', 'academia-idiomas-manager' ); ?></label>
			<input type="search" name="aim_q" id="aim_q" value="<?php echo esc_attr( $q ); ?>" class="regular-text" placeholder="<?php esc_attr_e( 'Nombre, apellidos o email…', 'academia-idiomas-manager' ); ?>" />
			<?php submit_button( __( 'Buscar', 'academia-idiomas-manager' ), 'primary', '', false ); ?>
		</p>
		<p class="description"><?php esc_html_e( 'Introduce al menos 2 caracteres.', 'academia-idiomas-manager' ); ?></p>
	</form>

	<?php if ( strlen( $q ) >= 2 ) : ?>
		<h2><?php esc_html_e( 'Resultados', 'academia-idiomas-manager' ); ?></h2>
		<?php if ( empty( $res ) ) : ?>
			<p><?php esc_html_e( 'No se encontraron coincidencias.', 'academia-idiomas-manager' ); ?></p>
		<?php else : ?>
			<table class="wp-list-table widefat fixed striped">
				<thead>
					<tr>
						<th><?php esc_html_e( 'Alumno/a', 'academia-idiomas-manager' ); ?></th>
						<th><?php esc_html_e( 'Email', 'academia-idiomas-manager' ); ?></th>
						<th><?php esc_html_e( 'Teléfono', 'academia-idiomas-manager' ); ?></th>
						<th><?php esc_html_e( 'Acciones', 'academia-idiomas-manager' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ( $res as $r ) : ?>
						<tr>
							<td><?php echo esc_html( $r['nombre'] . ' ' . $r['apellidos'] ); ?></td>
							<td><?php echo $r['email'] ? esc_html( $r['email'] ) : '—'; ?></td>
							<td><?php echo $r['telefono'] ? esc_html( $r['telefono'] ) : '—'; ?></td>
							<td>
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=academia-idiomas-alumnos&action=edit&id=' . (int) $r['id'] ) ); ?>"><?php esc_html_e( 'Editar', 'academia-idiomas-manager' ); ?></a>
							</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		<?php endif; ?>
	<?php endif; ?>
</div>
