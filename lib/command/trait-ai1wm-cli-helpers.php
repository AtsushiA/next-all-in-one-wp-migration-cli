<?php
/**
 * Shared helpers for the ai1wm-cli commands.
 *
 * @package Next_AI1WM_CLI
 */

if ( ! defined( 'ABSPATH' ) ) {
	die( 'Kangaroos cannot jump here' );
}

if ( ! defined( 'WP_CLI' ) ) {
	return;
}

/**
 * Helpers used by both Ai1wm_CLI_Command and Ai1wm_CLI_Backup_Command.
 */
trait Ai1wm_CLI_Helpers {

	/**
	 * Return the AI1WM secret key, creating it when it does not exist yet.
	 *
	 * AI1WM creates the key on activation and on admin_init only. A site that is
	 * driven purely from WP-CLI can lack it, and the AI1WM controllers then exit
	 * silently with status 0 when the key does not match.
	 *
	 * @return string
	 */
	protected function get_secret_key() {
		$secret_key = (string) get_option( AI1WM_SECRET_KEY, '' );

		if ( '' === trim( $secret_key ) ) {
			$secret_key = ai1wm_generate_random_string( 12 );
			if ( ! update_option( AI1WM_SECRET_KEY, $secret_key ) ) {
				WP_CLI::error( 'The All-in-One WP Migration secret key is missing and could not be created.' );
			}
			WP_CLI::log( 'Created the missing All-in-One WP Migration secret key.' );
		}

		return $secret_key;
	}

	/**
	 * Resolve a file path to its absolute form.
	 *
	 * @param string $path Absolute path, or a path relative to the current directory.
	 * @return string
	 */
	protected function resolve_path( $path ) {
		if ( path_is_absolute( $path ) ) {
			return $path;
		}

		return getcwd() . DIRECTORY_SEPARATOR . $path;
	}

	/**
	 * Delete a temporary storage directory when the process ends.
	 *
	 * Runs on every exit path: success, WP_CLI::error(), an AI1WM pipeline error,
	 * or answering "no" to a confirmation prompt. Without it, a partial or complete
	 * copy of the archive could stay in the web-reachable storage folder until the
	 * daily AI1WM cleanup cron runs.
	 *
	 * @param string $dir Temporary storage directory.
	 * @return void
	 */
	protected function cleanup_on_shutdown( $dir ) {
		register_shutdown_function(
			function () use ( $dir ) {
				if ( is_dir( $dir ) ) {
					Ai1wm_Directory::delete( $dir );
				}
			}
		);
	}

	/**
	 * Create a backup archive, optionally moving it to --output.
	 *
	 * @param array<string, mixed> $assoc_args Command options.
	 * @param string               $label      Word used in messages, e.g. "Export" or "Backup".
	 * @return void
	 */
	protected function run_export( $assoc_args, $label ) {
		$output = \WP_CLI\Utils\get_flag_value( $assoc_args, 'output', null );
		$force  = (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'force', false );

		// Validate the destination before the export, which can take a long time.
		if ( null !== $output ) {
			$output = $this->validate_output_path( (string) $output, $force );
		}

		$params = array(
			'priority'   => 5,
			'secret_key' => $this->get_secret_key(),
			'options'    => array(
				'no-media'    => (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'exclude-media', false ),
				'no-themes'   => (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'exclude-themes', false ),
				'no-plugins'  => (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'exclude-plugins', false ),
				'no-database' => (bool) \WP_CLI\Utils\get_flag_value( $assoc_args, 'exclude-db', false ),
			),
		);

		WP_CLI::log( sprintf( 'Starting %s...', strtolower( $label ) ) );

		$result = Ai1wm_Export_Controller::export( $params );

		if ( empty( $result['archive'] ) ) {
			WP_CLI::error( sprintf( '%s finished without reporting an archive name.', $label ) );
		}

		$backup_path = AI1WM_BACKUPS_PATH . DIRECTORY_SEPARATOR . $result['archive'];

		if ( ! file_exists( $backup_path ) ) {
			WP_CLI::error( sprintf( '%s completed but the backup file was not found at: %s', $label, $backup_path ) );
		}

		if ( null !== $output ) {
			// A directory destination keeps the generated archive name.
			if ( is_dir( $output ) ) {
				$output = rtrim( $output, '/\\' ) . DIRECTORY_SEPARATOR . $result['archive'];
				if ( file_exists( $output ) && ! $force ) {
					WP_CLI::error( sprintf( '%s succeeded, but %s already exists. The backup was kept at: %s', $label, $output, $backup_path ) );
				}
			}

			// phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename -- WP_Filesystem is not available in WP-CLI context.
			if ( ! rename( $backup_path, $output ) ) {
				WP_CLI::error( sprintf( '%s succeeded but the file could not be moved to: %s. The backup was kept at: %s', $label, $output, $backup_path ) );
			}
			$backup_path = $output;
		}

		WP_CLI::success( sprintf( '%s complete. File saved to: %s', $label, $backup_path ) );
	}

	/**
	 * Check an --output destination before exporting.
	 *
	 * @param string $output Path given with --output.
	 * @param bool   $force  Whether an existing file may be overwritten.
	 * @return string Absolute destination path (a file, or an existing directory).
	 */
	private function validate_output_path( $output, $force ) {
		if ( '' === trim( $output ) ) {
			WP_CLI::error( 'The --output value is empty.' );
		}

		$output = $this->resolve_path( $output );

		if ( is_dir( $output ) ) {
			if ( ! wp_is_writable( $output ) ) {
				WP_CLI::error( 'The --output directory is not writable: ' . $output );
			}
			return $output;
		}

		if ( 'wpress' !== strtolower( pathinfo( $output, PATHINFO_EXTENSION ) ) ) {
			WP_CLI::error( 'The --output file name must end with .wpress, so that it can be imported later: ' . $output );
		}

		if ( file_exists( $output ) && ! $force ) {
			WP_CLI::error( sprintf( 'The file already exists: %s. Pass --force to overwrite it.', $output ) );
		}

		$dir = dirname( $output );
		if ( ! is_dir( $dir ) ) {
			WP_CLI::error( 'The --output directory does not exist: ' . $dir );
		}
		if ( ! wp_is_writable( $dir ) ) {
			WP_CLI::error( 'The --output directory is not writable: ' . $dir );
		}

		return $output;
	}
}
