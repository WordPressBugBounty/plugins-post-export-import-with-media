<?php
/**
 * AJAX Handler
 *
 * @package Post_Export_Import_With_Media
 * @since 1.1.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * AJAX Handler Class - Manages all AJAX requests
 */
class PEIWM_Ajax_Handler {

	/**
	 * Instance
	 *
	 * @var PEIWM_Ajax_Handler|null
	 */
	private static $instance = null;

	/**
	 * Get instance
	 *
	 * @return PEIWM_Ajax_Handler
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor
	 */
	private function __construct() {
		$this->init_ajax_hooks();
	}

	/**
	 * Initialize AJAX hooks
	 */
	private function init_ajax_hooks() {
		// System test
		add_action( 'wp_ajax_peiwm_test_config', array( $this, 'ajax_test_config' ) );
		
		// Media stats
		add_action( 'wp_ajax_peiwm_get_media_stats', array( $this, 'ajax_get_media_stats' ) );
		
		// Clean missing media
		add_action( 'wp_ajax_peiwm_clean_missing_media', array( $this, 'ajax_clean_missing_media' ) );
		
		// Fix missing media paths
		add_action( 'wp_ajax_peiwm_fix_missing_media_paths', array( $this, 'ajax_fix_missing_media_paths' ) );
		
		// Content stats for batch settings
		add_action( 'wp_ajax_peiwm_get_content_stats', array( $this, 'ajax_get_content_stats' ) );
		
		// Download handlers
		add_action( 'admin_post_peiwm_export_posts_download', array( $this, 'download_export_posts' ) );
		add_action( 'admin_post_peiwm_export_media_download', array( $this, 'download_export_media' ) );
		add_action( 'admin_post_peiwm_download_users_export', array( $this, 'download_export_users' ) );

		// Media selection and update missing media
		add_action( 'wp_ajax_peiwm_get_media_library', array( $this, 'ajax_get_media_library' ) );
		add_action( 'wp_ajax_peiwm_update_missing_media', array( $this, 'ajax_update_missing_media' ) );

		// Media Title & ALT Editor
		add_action( 'wp_ajax_peiwm_load_media_editor', array( $this, 'ajax_load_media_editor' ) );
		add_action( 'wp_ajax_peiwm_save_media_changes', array( $this, 'ajax_save_media_changes' ) );
		add_action( 'wp_ajax_peiwm_export_media_csv', array( $this, 'ajax_export_media_csv' ) );
		add_action( 'wp_ajax_peiwm_import_media_csv', array( $this, 'ajax_import_media_csv' ) );

		// Media Health & Audit
		add_action( 'wp_ajax_peiwm_start_audit', array( $this, 'ajax_start_audit' ) );
		add_action( 'wp_ajax_peiwm_audit_progress', array( $this, 'ajax_audit_progress' ) );
		add_action( 'wp_ajax_peiwm_get_audit_summary', array( $this, 'ajax_get_audit_summary' ) );
		add_action( 'wp_ajax_peiwm_trash_unused_media', array( $this, 'ajax_trash_unused_media' ) );
		add_action( 'wp_ajax_peiwm_update_media_decision', array( $this, 'ajax_update_media_decision' ) );
	}

	/**
	 * AJAX: Test system configuration
	 */
	public function ajax_test_config() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_secure_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied', 'post-export-import-with-media' ) ) );
		}

		try {
			$upload_dir = wp_upload_dir();
			
			$config = array(
				'php_version' => phpversion(),
				'wordpress_version' => get_bloginfo( 'version' ),
				'upload_max_filesize' => ini_get( 'upload_max_filesize' ),
				'post_max_size' => ini_get( 'post_max_size' ),
				'max_input_time' => ini_get( 'max_input_time' ),
				'max_file_uploads' => ini_get( 'max_file_uploads' ),
				'max_execution_time' => ini_get( 'max_execution_time' ),
				'memory_limit' => ini_get( 'memory_limit' ),
				'current_memory_usage' => memory_get_usage(),
				'peak_memory_usage' => memory_get_peak_usage(),
				'ziparchive_available' => class_exists( 'ZipArchive' ),
				// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_is_writable -- Used for a read-only health diagnostic check.
				'upload_dir_writable' => is_writable( $upload_dir['basedir'] ),
			);

			wp_send_json_success( $config );

		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => esc_html__( 'System test failed', 'post-export-import-with-media' ) ) );
		}
	}

	/**
	 * AJAX: Get content statistics for batch settings
	 */
	public function ajax_get_content_stats() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_secure_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied', 'post-export-import-with-media' ) ) );
		}

		try {
			$total_posts = wp_count_posts( 'post' );
			$total_pages = wp_count_posts( 'page' );
			$total_media = wp_count_posts( 'attachment' );

			wp_send_json_success( array(
				'total_posts' => $total_posts->publish + $total_posts->draft + $total_posts->pending,
				'total_pages' => $total_pages->publish + $total_pages->draft + $total_pages->pending,
				'total_media' => $total_media->inherit,
			) );

		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Failed to get content statistics', 'post-export-import-with-media' ) ) );
		}
	}

	/**
	 * AJAX: Get media statistics - memory efficient using IDs only
	 */
	public function ajax_get_media_stats() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_secure_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied', 'post-export-import-with-media' ) ) );
		}

		try {
			// error_log('PEIWM DEBUG [Free]: ajax_get_media_stats STARTING.');
			// error_log('PEIWM DEBUG [Free]: Initial Memory: ' . memory_get_usage() / 1024 / 1024 . 'MB');

			@ini_set( 'memory_limit', '512M' );
			wp_suspend_cache_addition( true ); // Disable object cache
			global $wpdb;

			// Clear queries to save memory if SAVEQUERIES is on
			$wpdb->queries = array();

			// Use raw SQL to count attachments. wp_count_posts() causes fatal memory errors on huge DBs.
			$unique_files = (int) $wpdb->get_var( "SELECT COUNT(ID) FROM {$wpdb->posts} WHERE post_type = 'attachment' AND post_status = 'inherit'" );

			// Fetch only IDs to calculate sizes - much less memory than full objects
			$batch_size = 50;
			$offset = 0;

			$total_size   = 0;
			$unique_size  = 0;
			$file_types   = array();
			$largest_file = array( 'size' => 0, 'name' => '' );
			$total_physical_files = 0;
			$available_files = 0;
			$missing_files = 0;
			$missing_files_list = array();

			while ( true ) {
				// Bypass WP_Query AND all WordPress helper functions entirely
				// Fetch raw attachment data directly from database to prevent 3rd party plugin hooks
				$attachments_data = $wpdb->get_results( $wpdb->prepare(
					"SELECT p.ID, p.post_title, p.post_date, p.post_mime_type, 
					        pm1.meta_value as file_path,
					        pm2.meta_value as metadata
					 FROM {$wpdb->posts} p
					 LEFT JOIN {$wpdb->postmeta} pm1 ON p.ID = pm1.post_id AND pm1.meta_key = '_wp_attached_file'
					 LEFT JOIN {$wpdb->postmeta} pm2 ON p.ID = pm2.post_id AND pm2.meta_key = '_wp_attachment_metadata'
					 WHERE p.post_type = 'attachment' AND p.post_status != 'trash'
					 ORDER BY p.ID ASC
					 LIMIT %d OFFSET %d",
					$batch_size,
					$offset
				), OBJECT );
				
				if ( empty( $attachments_data ) ) {
					break;
				}

				foreach ( $attachments_data as $attachment ) {
					$id = absint( $attachment->ID );
					$mime_type = $attachment->post_mime_type;
					
					// Build full file path manually (same logic as get_attached_file but without hooks)
					$file_path = '';
					if ( ! empty( $attachment->file_path ) ) {
						if ( strpos( $attachment->file_path, '/' ) === 0 || preg_match( '/^[a-zA-Z]:/', $attachment->file_path ) ) {
							// Already absolute path
							$file_path = $attachment->file_path;
						} else {
							// Relative path, prepend upload dir
							$upload_dir = wp_upload_dir();
							$file_path = $upload_dir['basedir'] . '/' . $attachment->file_path;
						}
					}
					
					if ( $file_path && @file_exists( $file_path ) ) {
						// Count the original file
						$total_physical_files++;
						$available_files++;
						
						$file_size = @filesize( $file_path );
						if ( $file_size === false ) $file_size = 0;
						$total_size += $file_size;
						$unique_size += $file_size;

						$mime = sanitize_mime_type( $mime_type );
						$file_types[ $mime ] = ( $file_types[ $mime ] ?? 0 ) + 1;

						if ( $file_size > $largest_file['size'] ) {
							$largest_file = array(
								'size' => $file_size,
								'name' => sanitize_text_field( basename( $file_path ) ),
							);
						}

						// Count image size variations - check if image by mime type
						if ( strpos( $mime_type, 'image/' ) === 0 && ! empty( $attachment->metadata ) ) {
							$metadata = maybe_unserialize( $attachment->metadata );
							if ( is_array( $metadata ) && ! empty( $metadata['sizes'] ) && is_array( $metadata['sizes'] ) ) {
								foreach ( $metadata['sizes'] as $size_name => $size_data ) {
									if ( ! empty( $size_data['file'] ) ) {
										$size_file_path = dirname( $file_path ) . '/' . $size_data['file'];
										if ( @file_exists( $size_file_path ) ) {
											$total_physical_files++;
											$size_file_size = @filesize( $size_file_path );
											if ( $size_file_size !== false ) {
												$total_size += $size_file_size;
											}
										}
									}
								}
							}
						}
					} else {
						// File is missing from disk
						$missing_files++;
						if ( count( $missing_files_list ) < 100 ) {
							$missing_files_list[] = array(
								'id'       => $id,
								'title'    => ! empty( $attachment->post_title ) ? $attachment->post_title : 'Unknown',
								'filename' => $file_path ? basename( $file_path ) : 'Unknown',
								'path'     => $file_path ? $file_path : 'Unknown',
								'date'     => ! empty( $attachment->post_date ) ? $attachment->post_date : '',
							);
						}
					}
				}
				
				// Memory cleanup: Clear cache after each batch
				PEIWM_Meta_Transfer::flush_runtime_cache(); // Memory only; never wipes Redis/Memcached.
				wp_reset_postdata();
				$wpdb->queries = array();

				$offset += $batch_size;

				// Safety limit to prevent infinite loops (max 50,000 attachments)
				if ( $offset > 50000 ) {
					break;
				}
			}

			arsort( $file_types );

			wp_suspend_cache_addition( false );

			// error_log('PEIWM DEBUG [Free]: ajax_get_media_stats FINISHED. Memory: ' . memory_get_usage() / 1024 / 1024 . 'MB. Time elapsed: ' . (microtime(true) - (isset($_SERVER["REQUEST_TIME_FLOAT"]) ? $_SERVER["REQUEST_TIME_FLOAT"] : time())) . 's');

			wp_send_json_success( array(
				'unique_files'         => $unique_files,
				'available_files'      => $available_files,
				'missing_files'        => $missing_files,
				'missing_files_list'   => $missing_files_list,
				'missing_files_note'   => count( $missing_files_list ) < $missing_files 
					? 'Showing first 100 of ' . $missing_files . ' missing files' 
					: '',
				'total_physical_files' => $total_physical_files,
				'unique_size'          => $unique_size,
				'unique_size_formatted'=> $this->format_file_size( $unique_size ),
				'total_size'           => $total_size,
				'total_size_formatted' => $this->format_file_size( $total_size ),
				'file_types'           => $file_types,
				'largest_file'         => array(
					'name'           => $largest_file['name'],
					'size'           => $largest_file['size'],
					'size_formatted' => $this->format_file_size( $largest_file['size'] ),
				),
			) );

		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Failed to get media statistics', 'post-export-import-with-media' ) ) );
		}
	}

	/**
	 * AJAX: Clean missing media attachments
	 */
	public function ajax_clean_missing_media() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_secure_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied', 'post-export-import-with-media' ) ) );
		}

		try {
			$attachment_ids = get_posts( array(
				'post_type'              => 'attachment',
				'numberposts'            => -1,
				'post_status'            => 'inherit',
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			) );

			$deleted_count = 0;
			$deleted_ids = array();
			$errors = array();

			foreach ( $attachment_ids as $id ) {
				$file_path = get_attached_file( $id );
				if ( ! $file_path || ! @file_exists( $file_path ) ) {
					// For missing files, delete post directly to avoid file path issues
					// This is safer than wp_delete_attachment() when paths are corrupted
					try {
						// Delete all metadata first
						$meta_keys = get_post_custom_keys( $id );
						if ( is_array( $meta_keys ) ) {
							foreach ( $meta_keys as $meta_key ) {
								delete_post_meta( $id, $meta_key );
							}
						}
						
						// Delete the post itself
						$result = wp_delete_post( $id, true );
						
						if ( $result ) {
							$deleted_count++;
							$deleted_ids[] = $id;
						}
					} catch ( Exception $e ) {
						$errors[] = 'ID ' . $id . ': ' . $e->getMessage();
					}
				}
			}

			if ( $deleted_count > 0 ) {
				$message = sprintf(
					esc_html__( 'Successfully cleaned %d missing media attachment(s) from database.', 'post-export-import-with-media' ),
					$deleted_count
				);
				
				if ( ! empty( $errors ) ) {
					$message .= ' ' . esc_html__( 'Some errors occurred but most were cleaned.', 'post-export-import-with-media' );
				}
				
				wp_send_json_success( array(
					'deleted_count' => $deleted_count,
					'deleted_ids'   => $deleted_ids,
					'message'       => $message,
				) );
			} else {
				wp_send_json_error( array( 
					'message' => esc_html__( 'No attachments were deleted. They may have already been cleaned.', 'post-export-import-with-media' ) 
				) );
			}

		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Failed to clean missing media', 'post-export-import-with-media' ) ) );
		}
	}

	/**
	 * AJAX: Fix missing media paths (e.g., 202311 -> 2023/11)
	 */
	public function ajax_fix_missing_media_paths() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_secure_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied', 'post-export-import-with-media' ) ) );
		}

		try {
			$attachment_ids = get_posts( array(
				'post_type'              => 'attachment',
				'numberposts'            => -1,
				'post_status'            => 'inherit',
				'fields'                 => 'ids',
				'no_found_rows'          => true,
				'update_post_meta_cache' => false,
				'update_post_term_cache' => false,
			) );

			$fixed_count = 0;
			$fixed_details = array();
			$upload_dir = wp_upload_dir();
			$upload_base = rtrim( $upload_dir['basedir'], '/\\' );

			foreach ( $attachment_ids as $id ) {
				$file_path = get_attached_file( $id );
				
				// Skip if file exists (no fix needed)
				if ( $file_path && @file_exists( $file_path ) ) {
					continue;
				}

				// Try to fix the path
				if ( $file_path ) {
					// Check if path has format like /202311/ instead of /2023/11/
					if ( preg_match( '#/(\d{4})(\d{2})/#', $file_path, $matches ) ) {
						$year = $matches[1];
						$month = $matches[2];
						
						// Try the corrected path
						$corrected_path = preg_replace( '#/(\d{4})(\d{2})/#', '/$1/$2/', $file_path );
						
						if ( @file_exists( $corrected_path ) ) {
							// File exists with corrected path! Update the database
							update_post_meta( $id, '_wp_attached_file', str_replace( $upload_base, '', $corrected_path ) );
							update_attached_file( $id, $corrected_path );
							
							$fixed_count++;
							$fixed_details[] = array(
								'id'       => $id,
								'old_path' => basename( dirname( $file_path ) ) . '/' . basename( $file_path ),
								'new_path' => $year . '/' . $month . '/' . basename( $file_path ),
							);
						}
					}
				}
			}

			if ( $fixed_count > 0 ) {
				wp_send_json_success( array(
					'fixed_count'   => $fixed_count,
					'fixed_details' => $fixed_details,
					'message'       => sprintf(
						esc_html__( 'Successfully fixed %d media file path(s). Files are now accessible.', 'post-export-import-with-media' ),
						$fixed_count
					),
				) );
			} else {
				wp_send_json_success( array(
					'fixed_count' => 0,
					'message'     => esc_html__( 'No fixable paths found. Missing files may be permanently deleted from server.', 'post-export-import-with-media' ),
				) );
			}

		} catch ( Exception $e ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Failed to fix media paths', 'post-export-import-with-media' ) ) );
		}
	}

	/**
	 * Stream file download with chunked transfer and HTTP Range support
	 *
	 * Handles large files (20MB - 2GB+) cleanly without memory exhaustion
	 * or server buffering timeouts. Supports resumable downloads.
	 *
	 * @param string $full_path     Absolute path to the file on disk.
	 * @param string $safe_filename Sanitized filename for Content-Disposition.
	 * @param string $content_type  MIME type (e.g. 'application/zip' or 'application/json').
	 */
	public function stream_file_download( $full_path, $safe_filename, $content_type = 'application/zip' ) {
		if ( ! file_exists( $full_path ) || ! is_readable( $full_path ) ) {
			wp_die( esc_html__( 'File not found or unreadable', 'post-export-import-with-media' ) );
		}

		// Disable all PHP output buffering so chunks go directly to client/server buffer
		while ( ob_get_level() > 0 ) {
			@ob_end_clean();
		}

		// Disable compression & buffering in web server / PHP
		if ( function_exists( 'apache_setenv' ) ) {
			@apache_setenv( 'no-gzip', '1' );
		}
		if ( function_exists( 'ini_set' ) ) {
			@ini_set( 'zlib.output_compression', 'Off' );
			@ini_set( 'output_buffering', 'Off' );
			@ini_set( 'implicit_flush', '1' );
		}

		// Close active PHP session to prevent session lock from blocking parallel requests
		if ( function_exists( 'session_write_close' ) && session_id() ) {
			session_write_close();
		}

		// Increase execution and memory limits
		@set_time_limit( 0 );
		@ini_set( 'memory_limit', '512M' );

		$file_size = (float) filesize( $full_path );
		$start     = 0;
		$end       = $file_size - 1;
		$is_range  = false;

		// Support HTTP Range requests for resumable downloads
		if ( isset( $_SERVER['HTTP_RANGE'] ) && preg_match( '/bytes=\h*(\d+)-(\d*)[\D.*]?/i', sanitize_text_field( wp_unslash( $_SERVER['HTTP_RANGE'] ) ), $matches ) ) {
			$start = (float) $matches[1];
			if ( ! empty( $matches[2] ) ) {
				$end = (float) $matches[2];
			}
			if ( $start <= $end && $start < $file_size ) {
				$is_range = true;
			} else {
				status_header( 416 ); // Range Not Satisfiable
				header( "Content-Range: bytes */{$file_size}" );
				exit;
			}
		}

		$length = ( $end - $start ) + 1;

		if ( $is_range ) {
			status_header( 206 ); // Partial Content
			header( "Content-Range: bytes {$start}-{$end}/{$file_size}" );
		} else {
			status_header( 200 );
		}

		// Headers
		header( 'Content-Type: ' . $content_type );
		header( 'Content-Disposition: attachment; filename="' . $safe_filename . '"' );
		header( 'Content-Length: ' . sprintf( '%.0f', $length ) );
		header( 'Accept-Ranges: bytes' );
		header( 'Content-Transfer-Encoding: binary' );
		header( 'Cache-Control: private, must-revalidate, post-check=0, pre-check=0' );
		header( 'Pragma: public' );
		header( 'Expires: 0' );

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen
		$handle = fopen( $full_path, 'rb' );
		if ( false === $handle ) {
			wp_die( esc_html__( 'Unable to open file for streaming', 'post-export-import-with-media' ) );
		}

		if ( $start > 0 ) {
			fseek( $handle, (int) $start );
		}

		// Use 1MB chunks (1,048,576 bytes) for optimal throughput with low context-switching overhead
		$chunk_size      = 1024 * 1024;
		$bytes_remaining = $length;

		while ( ! feof( $handle ) && $bytes_remaining > 0 && ! connection_aborted() ) {
			@set_time_limit( 300 ); // Refresh timeout per chunk

			$bytes_to_read = ( $bytes_remaining > $chunk_size ) ? $chunk_size : (int) $bytes_remaining;
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fread
			$chunk = fread( $handle, $bytes_to_read );
			if ( false === $chunk || '' === $chunk ) {
				break;
			}

			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary file stream
			echo $chunk;
			@flush();

			$bytes_remaining -= strlen( $chunk );
		}

		// phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fclose
		fclose( $handle );
		exit;
	}

	/**
	 * Download exported posts
	 */
	public function download_export_posts() {
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'peiwm_download_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed', 'post-export-import-with-media' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied', 'post-export-import-with-media' ) );
		}

		$file_path = isset( $_GET['file'] ) ? sanitize_text_field( wp_unslash( $_GET['file'] ) ) : '';
		
		if ( empty( $file_path ) ) {
			wp_die( esc_html__( 'File not specified', 'post-export-import-with-media' ) );
		}

		$upload_dir    = wp_upload_dir();
		$full_path     = $upload_dir['basedir'] . '/peiwm-exports/' . basename( $file_path );
		$safe_filename = preg_replace( '/[^a-zA-Z0-9._-]/', '', basename( $file_path ) );

		$this->stream_file_download( $full_path, $safe_filename, 'application/json' );
	}

	/**
	 * Download exported media
	 */
	public function download_export_media() {
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'peiwm_download_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed', 'post-export-import-with-media' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied', 'post-export-import-with-media' ) );
		}

		$file_path = isset( $_GET['file'] ) ? sanitize_text_field( wp_unslash( $_GET['file'] ) ) : '';
		
		if ( empty( $file_path ) ) {
			wp_die( esc_html__( 'File not specified', 'post-export-import-with-media' ) );
		}

		$upload_dir    = wp_upload_dir();
		$full_path     = $upload_dir['basedir'] . '/peiwm-exports/' . basename( $file_path );
		$safe_filename = preg_replace( '/[^a-zA-Z0-9._-]/', '', basename( $file_path ) );

		$this->stream_file_download( $full_path, $safe_filename, 'application/zip' );
	}

	/**
	 * Download exported users JSON
	 */
	public function download_export_users() {
		// FIX: Add missing nonce check (was absent unlike other download handlers)
		if ( ! isset( $_GET['_wpnonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'peiwm_download_nonce' ) ) {
			wp_die( esc_html__( 'Security check failed', 'post-export-import-with-media' ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Permission denied', 'post-export-import-with-media' ) );
		}

		$file_path = isset( $_GET['file'] ) ? sanitize_text_field( wp_unslash( $_GET['file'] ) ) : '';

		if ( empty( $file_path ) ) {
			wp_die( esc_html__( 'File not specified', 'post-export-import-with-media' ) );
		}

		$upload_dir    = wp_upload_dir();
		$full_path     = $upload_dir['basedir'] . '/peiwm-exports/' . basename( $file_path );
		$safe_filename = preg_replace( '/[^a-zA-Z0-9._-]/', '', basename( $file_path ) );

		$this->stream_file_download( $full_path, $safe_filename, 'application/json' );
	}

	/**
	 * Convert size string to bytes
	 *
	 * @param string $size Size string (e.g., '128M', '1G')
	 * @return int Size in bytes
	 */
	private function convert_to_bytes( $size ) {
		$size = trim( $size );
		$last = strtolower( $size[ strlen( $size ) - 1 ] );
		$size = (int) $size;

		switch ( $last ) {
			case 'g':
				$size *= 1024;
			case 'm':
				$size *= 1024;
			case 'k':
				$size *= 1024;
		}

		return $size;
	}

	/**
	 * Get directory size
	 *
	 * @param string $directory Directory path
	 * @return int Size in bytes
	 */
	private function get_directory_size( $directory ) {
		$size = 0;
		
		if ( ! is_dir( $directory ) ) {
			return $size;
		}

		foreach ( new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $directory ) ) as $file ) {
			if ( $file->isFile() ) {
				$size += $file->getSize();
			}
		}

		return $size;
	}

	/**
	 * Format file size to human readable
	 *
	 * @param int $bytes File size in bytes
	 * @return string Formatted size
	 */
	private function format_file_size( $bytes ) {
		$units = array( 'B', 'KB', 'MB', 'GB', 'TB' );
		
		for ( $i = 0; $bytes > 1024; $i++ ) {
			$bytes /= 1024;
		}

		return round( $bytes, 2 ) . ' ' . $units[ $i ];
	}

	/**
	 * AJAX: Get media library items (Free version - limited to 20 items)
	 */
	public function ajax_get_media_library() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_secure_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied', 'post-export-import-with-media' ) ) );
		}

		// Free version: return limited results
		$args = array(
			'post_type'      => 'attachment',
			'post_status'    => 'inherit',
			'posts_per_page' => 20,
			'orderby'        => 'date',
			'order'          => 'DESC',
		);

		$attachments = get_posts( $args );
		$media       = array();

		foreach ( $attachments as $attachment ) {
			$media[] = array(
				'id'        => $attachment->ID,
				'title'     => get_the_title( $attachment->ID ),
				'url'       => wp_get_attachment_url( $attachment->ID ),
				'thumbnail' => wp_get_attachment_image_url( $attachment->ID, 'thumbnail' ),
			);
		}

		wp_send_json_success( array(
			'media'    => $media,
			'has_more' => false,
			'is_pro'   => false,
			'message'  => esc_html__( 'Showing 20 most recent items. Upgrade to PRO for full library access.', 'post-export-import-with-media' ),
		) );
	}

	/**
	 * AJAX: Update missing media (Free version - returns upgrade message)
	 */
	public function ajax_update_missing_media() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_secure_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		if ( ! current_user_can( 'upload_files' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied', 'post-export-import-with-media' ) ) );
		}

		// This feature requires PRO
		wp_send_json_error( array(
			'message'        => esc_html__( 'This is a PRO feature. Please upgrade to use the Update Missing Media feature.', 'post-export-import-with-media' ),
			'is_pro_feature' => true,
		) );
	}

	/**
	 * AJAX: Load media editor (Free stub)
	 */
	public function ajax_load_media_editor() {
		wp_send_json_error( array(
			'message'        => esc_html__( 'This is a PRO feature. Please upgrade to use the Media Title & ALT Editor.', 'post-export-import-with-media' ),
			'is_pro_feature' => true,
		) );
	}

	/**
	 * AJAX: Save media changes (Free stub)
	 */
	public function ajax_save_media_changes() {
		wp_send_json_error( array(
			'message'        => esc_html__( 'This is a PRO feature. Please upgrade to save changes in the Media Title & ALT Editor.', 'post-export-import-with-media' ),
			'is_pro_feature' => true,
		) );
	}

	/**
	 * AJAX: Export media CSV (Free stub)
	 */
	public function ajax_export_media_csv() {
		wp_die( esc_html__( 'This is a PRO feature. Please upgrade to export CSV.', 'post-export-import-with-media' ) );
	}

	/**
	 * AJAX: Import media CSV (Free stub)
	 */
	public function ajax_import_media_csv() {
		wp_send_json_error( array(
			'message'        => esc_html__( 'This is a PRO feature. Please upgrade to import CSV.', 'post-export-import-with-media' ),
			'is_pro_feature' => true,
		) );
	}

	/**
	 * AJAX: Start Media Audit Scan
	 */
	public function ajax_start_audit() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_secure_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied', 'post-export-import-with-media' ) ) );
		}

		require_once __DIR__ . '/class-media-audit-controller.php';
		$controller = PEIWM_Media_Audit_Controller::get_instance();
		$scan_id    = $controller->create_scan();

		wp_send_json_success( array(
			'scan_id' => $scan_id,
			'message' => esc_html__( 'Media audit scan started', 'post-export-import-with-media' ),
		) );
	}

	/**
	 * AJAX: Step / Poll Progress of Media Audit Scan
	 */
	public function ajax_audit_progress() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_secure_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied', 'post-export-import-with-media' ) ) );
		}

		$scan_id = isset( $_POST['scan_id'] ) ? absint( $_POST['scan_id'] ) : 0;
		if ( ! $scan_id ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid scan ID', 'post-export-import-with-media' ) ) );
		}

		require_once __DIR__ . '/class-media-audit-controller.php';
		require_once __DIR__ . '/class-media-batch-processor.php';

		$res  = PEIWM_Media_Batch_Processor::process_chunk( $scan_id, 50 );
		$logs = PEIWM_Media_Audit_Controller::get_instance()->get_scan_logs( $scan_id, 10 );

		wp_send_json_success( array(
			'completed' => $res['completed'],
			'progress'  => isset( $res['progress'] ) ? $res['progress'] : 0,
			'logs'      => $logs,
		) );
	}

	/**
	 * AJAX: Get Media Audit Summary
	 */
	public function ajax_get_audit_summary() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_secure_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		require_once __DIR__ . '/class-media-audit-controller.php';
		$controller  = PEIWM_Media_Audit_Controller::get_instance();
		$latest_scan = $controller->get_latest_scan();

		if ( ! $latest_scan ) {
			wp_send_json_success( array( 'has_scan' => false ) );
		}

		wp_send_json_success( array(
			'has_scan'     => true,
			'health_score' => (int) $latest_scan->health_score,
			'total'        => (int) $latest_scan->images_total,
			'used'         => (int) $latest_scan->images_used,
			'unused'       => (int) $latest_scan->images_unused,
		) );
	}

	
	/**
	 * AJAX: Move Unused Media Item to Trash
	 */
	public function ajax_trash_unused_media() {
		wp_send_json_error( array( 'message' => esc_html__( 'Trashing unused media is not available in this version.', 'post-export-import-with-media' ) ) );
	}

	/**
	 * AJAX: Update Media Decision (Mark Safe, Exclude) - Single or Bulk
	 */
	public function ajax_update_media_decision() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_secure_nonce' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Permission denied', 'post-export-import-with-media' ) ) );
		}

		$decision = isset( $_POST['decision'] ) ? sanitize_text_field( wp_unslash( $_POST['decision'] ) ) : '';
		if ( ! in_array( $decision, array( 'trash', 'safe', 'exclude' ), true ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Invalid decision specified', 'post-export-import-with-media' ) ) );
		}

		if ( 'trash' === $decision ) {
			wp_send_json_error( array( 'message' => esc_html__( 'Trashing unused media is a PRO feature.', 'post-export-import-with-media' ) ) );
		}

		$raw_ids        = isset( $_POST['attachment_ids'] ) ? (array) $_POST['attachment_ids'] : array();
		$attachment_ids = array_map( 'absint', $raw_ids );
		$attachment_ids = array_filter( $attachment_ids );

		if ( empty( $attachment_ids ) ) {
			wp_send_json_error( array( 'message' => esc_html__( 'No media items selected', 'post-export-import-with-media' ) ) );
		}

		global $wpdb;
		$table_reports   = $wpdb->prefix . 'peiwm_media_reports';
		$table_decisions = $wpdb->prefix . 'peiwm_media_decisions';
		$user_id         = get_current_user_id();
		$now             = current_time( 'mysql' );

		$processed = 0;
		foreach ( $attachment_ids as $att_id ) {
			if ( 'safe' === $decision ) {
				$status_value   = 'safe';
				$decision_value = 'safe';
			} else {
				$status_value   = 'excluded';
				$decision_value = 'excluded';
			}

			// Update reports
			$wpdb->update(
				$table_reports,
				array(
					'status'        => $status_value,
					'user_decision' => $decision_value,
				),
				array( 'attachment_id' => $att_id ),
				array( '%s', '%s' ),
				array( '%d' )
			);

			// Save to decisions table
			$wpdb->replace(
				$table_decisions,
				array(
					'attachment_id' => $att_id,
					'decision'      => $decision_value,
					'decided_at'    => $now,
					'decided_by'    => $user_id,
				),
				array( '%d', '%s', '%s', '%d' )
			);

			$processed++;
		}

		wp_send_json_success( array(
			'processed' => $processed,
			'decision'  => $decision,
			'message'   => sprintf( esc_html__( 'Successfully updated %d item(s).', 'post-export-import-with-media' ), $processed ),
		) );
	}
}