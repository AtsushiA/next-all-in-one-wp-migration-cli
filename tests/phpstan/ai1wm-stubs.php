<?php
/**
 * PHPStan stubs for the parts of All-in-One WP Migration used by this plugin.
 *
 * Signatures follow All-in-One WP Migration 7.x. Analysis only: never loaded at runtime.
 *
 * @package Next_AI1WM_CLI
 */

class Ai1wm_Export_Controller {
	/**
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>
	 */
	public static function export( $params = array() ) {
		return $params;
	}
}

class Ai1wm_Import_Controller {
	/**
	 * @param array<string, mixed> $params
	 * @return array<string, mixed>
	 */
	public static function import( $params = array() ) {
		return $params;
	}
}

class Ai1wm_Backups {
	/**
	 * @return array<int, array{filename: string, mtime: int|null, size: int|null}>
	 */
	public static function get_files() {
		return array();
	}

	/**
	 * @param string $file
	 * @return bool
	 */
	public static function delete_file( $file ) {
		return true;
	}
}

class Ai1wm_Directory {
	/**
	 * @param string $path
	 * @return bool
	 */
	public static function delete( $path ) {
		return true;
	}
}

/**
 * @param int  $length
 * @param bool $mixed_chars
 * @param bool $special_chars
 * @param bool $extra_special_chars
 * @return string
 */
function ai1wm_generate_random_string( $length = 12, $mixed_chars = true, $special_chars = false, $extra_special_chars = false ) {
	return '';
}

/**
 * @param int|float $bytes
 * @param int       $decimals
 * @return string
 */
function ai1wm_size_format( $bytes, $decimals = 0 ) {
	return '';
}
