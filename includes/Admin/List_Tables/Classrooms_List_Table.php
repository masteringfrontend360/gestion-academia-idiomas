<?php
/**
 * Listado de aulas.
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Admin\List_Tables;

use GAI\Repositories\Classroom_Repository;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( '\WP_List_Table' ) ) {
	require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';
}

final class Classrooms_List_Table extends \WP_List_Table {

	private Classroom_Repository $repo;

	public function __construct( Classroom_Repository $repo ) {
		$this->repo = $repo;
		parent::__construct(
			array(
				'singular' => 'classroom',
				'plural'   => 'classrooms',
				'ajax'     => false,
			)
		);
	}

	public function get_columns(): array {
		return array(
			'nombre'    => __( 'Nombre', 'gestion-academia-idiomas' ),
			'capacidad' => __( 'Capacidad', 'gestion-academia-idiomas' ),
			'activo'    => __( 'Activo', 'gestion-academia-idiomas' ),
		);
	}

	protected function get_sortable_columns(): array {
		return array(
			'nombre'    => array( 'nombre', false ),
			'capacidad' => array( 'capacidad', true ),
			'activo'    => array( 'activo', true ),
		);
	}

	public function prepare_items(): void {
		$per_page = 20;
		$paged    = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
		$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['s'] ) ) : '';
		$orderby  = isset( $_GET['orderby'] ) ? sanitize_key( wp_unslash( (string) $_GET['orderby'] ) ) : 'nombre';
		$order    = isset( $_GET['order'] ) ? strtoupper( sanitize_text_field( wp_unslash( (string) $_GET['order'] ) ) ) : 'ASC';

		$total = $this->repo->count_search( $search );
		$rows  = $this->repo->search_paginated( $search, $paged, $per_page, $orderby, $order );

		$this->set_pagination_args(
			array(
				'total_items' => $total,
				'per_page'    => $per_page,
			)
		);

		$this->_column_headers = array( $this->get_columns(), array(), $this->get_sortable_columns() );
		$this->items           = $rows;
	}

	protected function column_nombre( array $item ): string {
		$edit_url = add_query_arg(
			array(
				'page'   => \GAI\Admin\Pages\Classrooms_Page::SLUG,
				'action' => 'edit',
				'id'     => (int) $item['id'],
			),
			admin_url( 'admin.php' )
		);

		$actions = array(
			'edit' => sprintf( '<a href="%s">%s</a>', esc_url( $edit_url ), esc_html__( 'Editar', 'gestion-academia-idiomas' ) ),
		);

		$toggle_url = wp_nonce_url(
			add_query_arg(
				array(
					'page'       => \GAI\Admin\Pages\Classrooms_Page::SLUG,
					'gai_action' => 'toggle',
					'id'         => (int) $item['id'],
				),
				admin_url( 'admin.php' )
			),
			'gai_toggle_classroom_' . (int) $item['id'],
			'gai_nonce'
		);

		if ( (int) $item['activo'] === 1 ) {
			$actions['deactivate'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( $toggle_url ),
				esc_html__( 'Desactivar', 'gestion-academia-idiomas' )
			);
		} else {
			$actions['activate'] = sprintf(
				'<a href="%s">%s</a>',
				esc_url( $toggle_url ),
				esc_html__( 'Activar', 'gestion-academia-idiomas' )
			);
		}

		return sprintf( '<strong><a href="%1$s">%2$s</a></strong>%3$s', esc_url( $edit_url ), esc_html( (string) $item['nombre'] ), $this->row_actions( $actions ) );
	}

	protected function column_default( $item, $column_name ) {
		switch ( $column_name ) {
			case 'capacidad':
				return esc_html( (string) (int) $item['capacidad'] );
			case 'activo':
				return (int) $item['activo'] === 1
					? '<span class="dashicons dashicons-yes-alt" style="color:green" aria-hidden="true"></span>'
					: '<span class="dashicons dashicons-dismiss" style="color:#999" aria-hidden="true"></span>';
			default:
				return '';
		}
	}

	public function no_items(): void {
		esc_html_e( 'No hay aulas todavía.', 'gestion-academia-idiomas' );
	}
}
