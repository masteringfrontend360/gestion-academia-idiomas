<?php
/**
 * Ajustes generales del plugin (opciones).
 *
 * @package GAI
 */

declare( strict_types=1 );

namespace GAI\Services;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Settings_Service {

	private const OPTION = 'gai_settings';

	/**
	 * @return array<string, string>
	 */
	public function get_settings(): array {
		$defaults = array(
			'center_name' => '',
		);
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( $defaults, $stored );
	}

	/**
	 * @param array<string, mixed> $input
	 */
	public function save( array $input ): bool {
		$current = $this->get_settings();
		$current['center_name'] = isset( $input['center_name'] )
			? sanitize_text_field( (string) $input['center_name'] )
			: '';
		return update_option( self::OPTION, $current, false );
	}
}
