<?php
/**
 * Main Plugin Class
 *
 * @package Post_Export_Import_With_Media
 * @since 1.1.0
 */

// Prevent direct access
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Plugin Class - Coordinates all plugin functionality
 */
class PEIWM_Main {

	/**
	 * Plugin instance
	 *
	 * @var PEIWM_Main|null
	 */
	private static $instance = null;

	/**
	 * Get plugin instance (Singleton pattern)
	 *
	 * @return PEIWM_Main
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor - Initialize plugin
	 */
	private function __construct() {
		$this->load_dependencies();
		$this->init_hooks();
		$this->init_global_post_protection();
	}

	/**
	 * Initialize global post protection to prevent null post warnings
	 */
	private function init_global_post_protection() {
		// Add early hook to protect against null post access
		add_action( 'init', array( $this, 'setup_global_post_protection' ), 1 );
		add_action( 'admin_init', array( $this, 'setup_admin_post_protection' ), 1 );
		
		// Add custom error handler for null post warnings
		add_action( 'plugins_loaded', array( $this, 'setup_error_suppression' ), 1 );
	}

	/**
	 * Helper function to check if Freemius is available (either from Free or Pro).
	 *
	 * @since 1.3.0
	 * @return object|null Freemius SDK object or null.
	 */
	public function is_pro_active() {
		$is_pro_installed = class_exists( 'PEIWM_Pro_Main' )
			|| file_exists( WP_PLUGIN_DIR . '/post-export-import-with-media-pro/post-export-import-with-media-pro.php' );

		if ( ! $is_pro_installed ) {
			return false;
		}

		// Ensure is_plugin_active() is available
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		if ( ! is_plugin_active( 'post-export-import-with-media-pro/post-export-import-with-media-pro.php' ) ) {
			return false;
		}

		$freemius_instance = peiwm_get_freemius_instance();
		if ( ! $freemius_instance ) {
			return false;
		}

		return $freemius_instance->can_use_premium_code__premium_only();
	}

	/**
	 * Helper function to check if Pro version is active.
	 *
	 * @since 1.3.0
	 * @return bool Whether Pro version is active.
	 */
	public function check_pro_plugin_exists() {
		// return is_plugin_active( 'post-export-import-with-media-pro/post-export-import-with-media-pro.php' );
		return file_exists( WP_PLUGIN_DIR . '/post-export-import-with-media-pro/post-export-import-with-media-pro.php' );
	}


	/**
	 * Setup error suppression for null post warnings
	 */
	public function setup_error_suppression() {
		// Only in admin context and for our plugin pages
		if ( is_admin() ) {
			// Set custom error handler to suppress null post warnings
			set_error_handler( array( $this, 'custom_error_handler' ), E_WARNING );
		}
	}

	/**
	 * Custom error handler to suppress null post property warnings
	 *
	 * @param int    $errno   Error number
	 * @param string $errstr  Error message
	 * @param string $errfile Error file
	 * @param int    $errline Error line
	 * @return bool True to suppress error, false to continue normal handling
	 */
	public function custom_error_handler( $errno, $errstr, $errfile, $errline ) {
		// Check if this is a null post property warning
		if ( $errno === E_WARNING && 
			 ( strpos( $errstr, 'Attempt to read property "post_status" on null' ) !== false ||
			   strpos( $errstr, 'Attempt to read property "ID" on null' ) !== false ||
			   strpos( $errstr, 'Attempt to read property' ) !== false && strpos( $errstr, 'on null' ) !== false ) ) {
			
			// Suppress these specific warnings
			return true;
		}
		
		// Let other errors be handled normally
		return false;
	}

	/**
	 * Setup global post protection
	 */
	public function setup_global_post_protection() {
		// Ensure global post is never null in admin context
		if ( is_admin() ) {
			add_action( 'wp_loaded', array( $this, 'ensure_valid_global_post' ), 1 );
			add_action( 'admin_head', array( $this, 'ensure_valid_global_post' ), 1 );
		}
	}

	/**
	 * Setup admin-specific post protection
	 */
	public function setup_admin_post_protection() {
		// Protect against null post in admin context
		add_action( 'current_screen', array( $this, 'ensure_valid_global_post' ), 1 );
		add_action( 'admin_enqueue_scripts', array( $this, 'ensure_valid_global_post' ), 1 );
	}

	/**
	 * Ensure global post is never null to prevent warnings
	 */
	public function ensure_valid_global_post() {
		global $post;
		
		// If post is null, create a minimal valid post object
		if ( null === $post ) {
			$post = new stdClass();
			$post->ID = 0;
			$post->post_status = 'publish';
			$post->post_type = 'post';
			$post->post_title = '';
			$post->post_content = '';
			$post->post_excerpt = '';
			$post->post_author = 0;
			$post->post_date = current_time( 'mysql' );
			$post->post_modified = current_time( 'mysql' );
			$post->post_name = '';
			$post->post_parent = 0;
			$post->menu_order = 0;
			$post->comment_status = 'closed';
			$post->ping_status = 'closed';
			$post->comment_count = 0;
		}
	}

	/**
	 * Safely require a file, checking for existence and handling Linux case-sensitivity
	 *
	 * @param string $file_path
	 * @return bool
	 */
	private function safe_require( $file_path ) {
		if ( file_exists( $file_path ) ) {
			require_once $file_path;
			return true;
		}

		// Try case-insensitive lookup on Linux filesystems
		$dir      = dirname( $file_path );
		$basename = strtolower( basename( $file_path ) );

		if ( is_dir( $dir ) && ( $dh = opendir( $dir ) ) ) {
			while ( false !== ( $file = readdir( $dh ) ) ) {
				if ( strtolower( $file ) === $basename ) {
					closedir( $dh );
					require_once trailingslashit( $dir ) . $file;
					return true;
				}
			}
			closedir( $dh );
		}

		error_log( 'PEIWM Error: Missing required file ' . $file_path );
		return false;
	}

	/**
	 * Load plugin dependencies
	 */
	private function load_dependencies() {
		
		$pro_path = WP_PLUGIN_DIR . '/post-export-import-with-media-pro/includes/';
		$has_pro  = is_dir( $pro_path );

		// Core classes always loaded
		$this->safe_require( PEIWM_PLUGIN_PATH . 'includes/class-email-template.php' );
		$this->safe_require( PEIWM_PLUGIN_PATH . 'includes/class-admin-menu.php' );

		$this->safe_require( PEIWM_PLUGIN_PATH . 'includes/class-ajax-handler.php' );
		if ( $has_pro && file_exists( $pro_path . 'class-ajax-handler-pro.php' ) ) {
			require_once $pro_path . 'class-ajax-handler-pro.php';
		}

		// Shared meta export/import pipeline (free + pro post/page handlers and batch processors)
		$this->safe_require( PEIWM_PLUGIN_PATH . 'includes/class-meta-transfer.php' );

		// Encryption of exported password hashes (one-time key file)
		$this->safe_require( PEIWM_PLUGIN_PATH . 'includes/class-password-crypto.php' );

		// Post Tools pro feature UI (free shows a locked demo, pro is live)
		$this->safe_require( PEIWM_PLUGIN_PATH . 'includes/class-post-tools-plus-ui.php' );

		// Rankmira SEO compatibility (shared by free + pro post/page/CPT/MCP export & import)
		$this->safe_require( PEIWM_PLUGIN_PATH . 'includes/class-rankmira-compat.php' );
		// Category / tag / taxonomy SEO (Rankmira, Rank Math, Yoast, SEOPress, AIOSEO, The SEO Framework)
		$this->safe_require( PEIWM_PLUGIN_PATH . 'includes/class-term-seo-compat.php' );

		// Post handler
		require_once PEIWM_PLUGIN_PATH . 'includes/class-post-handler.php';
		if ( $has_pro && file_exists( $pro_path . 'class-post-handler-pro.php' ) ) {
			require_once $pro_path . 'class-post-handler-pro.php';
		}

		// Page handler
		require_once PEIWM_PLUGIN_PATH . 'includes/class-page-handler.php';
		if ( $has_pro && file_exists( $pro_path . 'class-page-handler-pro.php' ) ) {
			require_once $pro_path . 'class-page-handler-pro.php';
		}

		// Media handler
		require_once PEIWM_PLUGIN_PATH . 'includes/class-media-handler.php';
		if ( $has_pro && file_exists( $pro_path . 'class-media-handler-pro.php' ) ) {
			require_once $pro_path . 'class-media-handler-pro.php';
		}

		// User handler
		require_once PEIWM_PLUGIN_PATH . 'includes/class-user-handler.php';
		if ( $has_pro && file_exists( $pro_path . 'class-user-handler-pro.php' ) ) {
			require_once $pro_path . 'class-user-handler-pro.php';
		}

		// Email settings handler
		if ( $has_pro && file_exists( $pro_path . 'class-email-settings-handler-pro.php' ) ) {
			require_once $pro_path . 'class-email-settings-handler-pro.php';
		}

		// CPT & ACF exporter
		if ( $has_pro && file_exists( $pro_path . 'class-cpt-acf-exporter-pro.php' ) ) {
			require_once $pro_path . 'class-cpt-acf-exporter-pro.php';
		}

		// Always needed
		require_once PEIWM_PLUGIN_PATH . 'includes/class-settings-handler.php';
		require_once PEIWM_PLUGIN_PATH . 'includes/class-themes-plugins-handler.php';
		require_once PEIWM_PLUGIN_PATH . 'includes/class-widgets-menus-handler.php';
		require_once PEIWM_PLUGIN_PATH . 'includes/class-admin-download-buttons.php';

		require_once PEIWM_PLUGIN_PATH . 'includes/class-batch-settings.php';
		if ( $has_pro && file_exists( $pro_path . 'class-batch-settings-pro.php' ) ) {
			require_once $pro_path . 'class-batch-settings-pro.php';
		}
		require_once PEIWM_PLUGIN_PATH . 'includes/class-batch-processor.php';
		if ( $has_pro && file_exists( $pro_path . 'class-batch-processor-pro.php' ) ) {
			require_once $pro_path . 'class-batch-processor-pro.php';
		}

		require_once PEIWM_PLUGIN_PATH . 'includes/class-heartbeat-handler.php';
		require_once PEIWM_PLUGIN_PATH . 'includes/class-generic-recommendations.php';

		// Scheduled exports
		require_once PEIWM_PLUGIN_PATH . 'includes/class-scheduled-exports.php';
		if ( $has_pro && file_exists( $pro_path . 'class-scheduled-exports.php' ) ) {
			require_once $pro_path . 'class-scheduled-exports.php';
		}

		// Internal links handler
		require_once PEIWM_PLUGIN_PATH . 'includes/class-internal-links-handler.php';
		if ( $has_pro && file_exists( $pro_path . 'class-internal-links-handler-pro.php' ) ) {
			require_once $pro_path . 'class-internal-links-handler-pro.php';
		}

		// Post compare handler
		require_once PEIWM_PLUGIN_PATH . 'includes/class-post-compare-handler.php';
		if ( $has_pro && file_exists( $pro_path . 'class-post-compare-handler-pro.php' ) ) {
			require_once $pro_path . 'class-post-compare-handler-pro.php';
		}

		// Post cleanup scanner
		require_once PEIWM_PLUGIN_PATH . 'includes/class-cleanup-scanner.php';
		if ( $has_pro && file_exists( $pro_path . 'class-cleanup-scanner-pro.php' ) ) {
			require_once $pro_path . 'class-cleanup-scanner-pro.php';
		}

		// Missing featured image handler 
		if ( $has_pro && file_exists( $pro_path . 'class-featured-image-handler-pro.php' ) ) {
			require_once $pro_path . 'class-featured-image-handler-pro.php';
		}

		// Duplicate detector handler
		require_once PEIWM_PLUGIN_PATH . 'includes/class-duplicate-detector-handler.php';
		if ( $has_pro && file_exists( $pro_path . 'class-duplicate-detector-handler-pro.php' ) ) {
			require_once $pro_path . 'class-duplicate-detector-handler-pro.php';
		}

		// Orphaned posts handler 
		if ( $has_pro && file_exists( $pro_path . 'class-orphaned-posts-handler-pro.php' ) ) {
			require_once $pro_path . 'class-orphaned-posts-handler-pro.php';
		}

		// Post diff handler
		require_once PEIWM_PLUGIN_PATH . 'includes/class-post-diff-handler.php';

		// SEO analysis handler
		if ( $has_pro && file_exists( $pro_path . 'class-seo-analysis-handler-pro.php' ) ) {
			require_once $pro_path . 'class-seo-analysis-handler-pro.php';
		}

		// Post Tools pro features: Undo, AI connection, AI media/SEO, SEO tools, broken links, maintenance
		if ( $has_pro ) {
			foreach ( array( 'class-undo-pro.php', 'class-ai-pro.php', 'class-ai-features-pro.php', 'class-seo-tools-pro.php', 'class-broken-links-pro.php', 'class-maintenance-tools-pro.php' ) as $pro_file ) {
				if ( file_exists( $pro_path . $pro_file ) ) {
					require_once $pro_path . $pro_file;
				}
			}
		}
	}

	/**
	 * Initialize WordPress hooks
	 */
	private function init_hooks() {
		// Initialize components
		add_action( 'init', array( $this, 'init_components' ) );
		
		// Cleanup hooks
		add_action( 'wp_scheduled_delete', array( $this, 'cleanup_temp_files' ) );
		
		// Admin init
		add_action( 'admin_init', array( $this, 'admin_init' ) );
		
		// Register settings
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		
		// Fix wp-editor script conflict
		add_action( 'admin_enqueue_scripts', array( $this, 'fix_script_conflicts' ), 1 );
	}

	/**
	 * Initialize plugin components
	 */
	public function init_components() {
		$is_pro = $this->is_pro_active();

		// Initialize admin menu
		if ( class_exists( 'PEIWM_Admin_Menu' ) ) {
			PEIWM_Admin_Menu::get_instance();
		}
		
		// Initialize AJAX handler
		PEIWM_Ajax_Handler::get_instance();
		if ( $is_pro && class_exists( 'PEIWM_Ajax_Handler_Pro' ) ) {
			PEIWM_Ajax_Handler_Pro::get_instance();
		}
		
		// Initialize post handler
		if ( $is_pro && class_exists( 'PEIWM_Post_Handler_Pro' ) ) {
			PEIWM_Post_Handler_Pro::get_instance();
		}else {
			PEIWM_Post_Handler::get_instance();
		}
		
		// Initialize page handler
		if ( $is_pro && class_exists( 'PEIWM_Page_Handler_Pro' ) ) {
			PEIWM_Page_Handler_Pro::get_instance();
		}else {
			PEIWM_Page_Handler::get_instance();
		}
		
		// Initialize media handler
		if ( $is_pro && class_exists( 'PEIWM_Media_Handler_Pro' ) ) {
			PEIWM_Media_Handler_Pro::get_instance();
		}else {
			PEIWM_Media_Handler::get_instance();
		}
		
		
		// Initialize settings handler
		PEIWM_Settings_Handler::get_instance();

		// Initialize email settings handler
		if ( $is_pro && class_exists( 'PEIWM_Email_Settings_Handler_Pro' ) ) {
			PEIWM_Email_Settings_Handler_Pro::get_instance();
		}
		
		// Initialize themes & plugins handler
		PEIWM_Themes_Plugins_Handler::get_instance();
		
		// Initialize widgets & menus handler
		PEIWM_Widgets_Menus_Handler::get_instance();
		
		// Initialize admin download buttons
		PEIWM_Admin_Download_Buttons::get_instance();

		// Initialize scheduled exports
		PEIWM_Scheduled_Exports::get_instance();
		if ( $is_pro && class_exists( 'PEIWM_Scheduled_Exports_Pro' ) ) {
			PEIWM_Scheduled_Exports_Pro::get_instance();
		}
		
		// Initialize batch settings
		if ( $is_pro && class_exists( 'PEIWM_Batch_Settings_Pro' ) ) {
			PEIWM_Batch_Settings_Pro::get_instance();
		}else {
			PEIWM_Batch_Settings::get_instance();
		}
		
		// Initialize batch processor
		if ( $is_pro && class_exists( 'PEIWM_Batch_Processor_Pro' ) ) {
			PEIWM_Batch_Processor_Pro::get_instance();
		}else {
			PEIWM_Batch_Processor::get_instance();
		}
		
		// Initialize heartbeat handler
		PEIWM_Heartbeat_Handler::get_instance();

		// Initialize CPT & ACF Exporter
		if ( $is_pro && class_exists( 'PEIM_CPT_ACF_Exporter_Pro' ) && method_exists( 'PEIM_CPT_ACF_Exporter_Pro', 'get_instance' ) ) {
			$cpt_exporter = PEIM_CPT_ACF_Exporter_Pro::get_instance();
			if ( is_object( $cpt_exporter ) && method_exists( $cpt_exporter, 'init' ) ) {
				$cpt_exporter->init();
			}
		}
		
		// Initialize user handler
		if ( $is_pro && class_exists( 'PEIWM_User_Handler_Pro' ) ) {
			PEIWM_User_Handler_Pro::get_instance();
		}else {
			PEIWM_User_Handler::get_instance();
		}
		
		// Initialize internal links handler
		if ( class_exists( 'PEIWM_Internal_Links_Handler' ) ) {
			PEIWM_Internal_Links_Handler::get_instance();
		}
		if ( $is_pro && class_exists( 'PEIWM_Internal_Links_Handler_Pro' ) ) {
			PEIWM_Internal_Links_Handler_Pro::get_instance();
		}

		// Initialize post compare handler
		if ( class_exists( 'PEIWM_Post_Compare_Handler' ) ) {
			PEIWM_Post_Compare_Handler::get_instance();
		}
		if ( $is_pro && class_exists( 'PEIWM_Post_Compare_Handler_Pro' ) ) {
			PEIWM_Post_Compare_Handler_Pro::get_instance();
		}

		// Initialize cleanup scanner
		if ( class_exists( 'PEIWM_Cleanup_Scanner' ) ) {
			PEIWM_Cleanup_Scanner::get_instance();
		}
		if ( $is_pro && class_exists( 'PEIWM_Cleanup_Scanner_Pro' ) ) {
			PEIWM_Cleanup_Scanner_Pro::get_instance();
		}

		// Initialize missing media handler (Pro)
		if ( $is_pro && class_exists( 'PEIWM_Featured_Image_Handler_Pro' ) ) {
			PEIWM_Featured_Image_Handler_Pro::get_instance();
		}

		// Initialize duplicate detector handler
		if ( class_exists( 'PEIWM_Duplicate_Detector_Handler' ) ) {
			PEIWM_Duplicate_Detector_Handler::get_instance();
		}
		if ( $is_pro && class_exists( 'PEIWM_Duplicate_Detector_Handler_Pro' ) ) {
			PEIWM_Duplicate_Detector_Handler_Pro::get_instance();
		}

		// Initialize orphaned posts handler (Pro)
		if ( $is_pro && class_exists( 'PEIWM_Orphaned_Posts_Handler_Pro' ) ) {
			PEIWM_Orphaned_Posts_Handler_Pro::get_instance();
		}

		// Initialize post diff handler
		if ( class_exists( 'PEIWM_Post_Diff_Handler' ) ) {
			PEIWM_Post_Diff_Handler::get_instance();
		}

		// Initialize SEO analysis handler (Pro)
		if ( $is_pro && class_exists( 'PEIWM_SEO_Analysis_Handler_Pro' ) ) {
			PEIWM_SEO_Analysis_Handler_Pro::get_instance();
		}

		// Post Tools pro features (endpoints exist only when Pro is active)
		if ( $is_pro ) {
			foreach ( array( 'PEIWM_Undo_Pro', 'PEIWM_AI_Pro', 'PEIWM_AI_Features_Pro', 'PEIWM_SEO_Tools_Pro', 'PEIWM_Broken_Links_Pro', 'PEIWM_Maintenance_Tools_Pro' ) as $pro_class ) {
				if ( class_exists( $pro_class ) ) {
					$pro_class::get_instance();
				}
			}
		}

		// Initialize recommendations
		if ( class_exists( 'Recommendations' ) ) {
			new Recommendations();
		}
	}

	/**
	 * Initialize admin settings
	 */
	public function admin_init() {
		$this->add_capabilities();
	}

	/**
	 * Add custom capabilities
	 */
	private function add_capabilities() {
		$role = get_role( 'administrator' );
		if ( $role && ! $role->has_cap( 'peiwm_manage' ) ) {
			$role->add_cap( 'peiwm_manage' );
		}
	}

	/**
	 * Fix script conflicts
	 *
	 * @param string $hook Current admin page hook
	 */
	public function fix_script_conflicts( $hook ) {
		// Prevent wp-editor script conflict on widgets page
		if ( in_array( $hook, array( 'widgets.php', 'customize.php' ), true ) ) {
			wp_dequeue_script( 'wp-editor' );
		}
	}

	/**
	 * Register plugin settings
	 */
	public function register_settings() {
		register_setting(
			'peiwm_settings',
			'peiwm_enable_admin_download_buttons',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => false,
			)
		);

		register_setting(
			'peiwm_settings',
			'peiwm_user_import_default_password',
			array(
				'type'              => 'string',
				'sanitize_callback' => 'sanitize_text_field',
				'default'           => '',
			)
		);

		register_setting(
			'peiwm_settings',
			'peiwm_user_import_send_email',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => false,
			)
		);

		register_setting(
			'peiwm_settings',
			'peiwm_allowed_media_file_types',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_file_types' ),
				'default'           => 'jpg,jpeg,png,gif,webp,svg,json,pdf,mp4,mp3,wav,doc,docx,txt',
			)
		);

		register_setting(
			'peiwm_settings',
			'peiwm_allow_all_file_types',
			array(
				'type'              => 'boolean',
				'sanitize_callback' => 'rest_sanitize_boolean',
				'default'           => false,
			)
		);

		/**
		 * Media match mode setting for import behavior
		 */
		register_setting(
			'peiwm_settings',
			'peiwm_media_match_mode',
			array(
				'type'              => 'string',
				'sanitize_callback' => array( $this, 'sanitize_media_match_mode' ),
				'default'           => 'match_and_reuse',
			)
		);
	}

	/**
	 * Sanitize media match mode value
	 *
	 * @param string $value Input value
	 * @return string Sanitized value
	 */
	public function sanitize_media_match_mode( $value ) {
		$allowed_modes = array( 'match_and_reuse', 'always_verify', 'always_download' );
		
		if ( ! in_array( $value, $allowed_modes, true ) ) {
			return 'match_and_reuse'; // Default fallback
		}
		
		return $value;
	}

	/**
	 * Sanitize file types input
	 */
	public function sanitize_file_types( $value ) {
		if ( empty( $value ) ) {
			return 'jpg,jpeg,png,gif,webp,svg,json,pdf,mp4,mp3,wav,doc,docx,txt';
		}
		
		// Remove spaces, convert to lowercase, split by comma
		$types = array_map( 'trim', explode( ',', strtolower( $value ) ) );
		
		// Remove empty values and sanitize each extension (only alphanumeric and dash)
		$types = array_filter( array_map( function( $ext ) {
			// Only allow alphanumeric characters, dash, and underscore in extensions
			return preg_replace( '/[^a-z0-9_-]/', '', $ext );
		}, $types ) );
		
		return implode( ',', $types );
	}

	/**
	 * Cleanup temporary files
	 */
	public function cleanup_temp_files() {
		$upload_dir = wp_upload_dir();
		$temp_dir = $upload_dir['basedir'] . '/peiwm-temp/';
		
		if ( is_dir( $temp_dir ) ) {
			$files = glob( $temp_dir . '*' );
			$now = time();
			
			foreach ( $files as $file ) {
				if ( is_file( $file ) && ( $now - filemtime( $file ) ) > 3600 ) { // 1 hour
					wp_delete_file( $file );
				}
			}
		}

		$this->cleanup_orphaned_media_import_dirs( $upload_dir['basedir'] );
	}

	/**
	 * Sweep orphaned per-batch media-import temp directories
	 * (wp-content/uploads/temp_<uuid>/, created by PEIWM_Media_Handler).
	 *
	 * These directories are normally removed by a client-side AJAX call
	 * (peiwm_cleanup_media_batch) once an import finishes. If the admin
	 * closes the tab, loses connection, or the import errors out before
	 * that call fires, the directory — and any extracted file contents —
	 * can otherwise persist indefinitely inside the (usually web-readable)
	 * uploads folder. This sweep guarantees they don't outlive ~1 hour
	 * regardless of what happens in the browser.
	 *
	 * @since 1.13.2
	 * @param string $basedir wp_upload_dir()['basedir'].
	 */
	private function cleanup_orphaned_media_import_dirs( $basedir ) {
		$candidates = glob( $basedir . DIRECTORY_SEPARATOR . 'temp_*', GLOB_ONLYDIR );

		if ( empty( $candidates ) ) {
			return;
		}

		$now = time();

		foreach ( $candidates as $dir ) {
			// Use the directory's own mtime as a "created/last touched" proxy.
			if ( ( $now - filemtime( $dir ) ) <= 3600 ) { // 1 hour grace period
				continue;
			}

			if ( class_exists( 'PEIWM_Media_Handler' ) ) {
				// Reuse the plugin's own recursive, path-safe deleter.
				$handler = PEIWM_Media_Handler::get_instance();
				if ( method_exists( $handler, 'delete_directory_secure_public' ) ) {
					$handler->delete_directory_secure_public( $dir );
					continue;
				}
			}

			// Fallback: best-effort recursive delete if the handler helper
			// isn't available for some reason.
			$this->recursive_delete_fallback( $dir );
		}
	}

	/**
	 * Minimal fallback recursive delete, used only if
	 * PEIWM_Media_Handler::delete_directory_secure_public() is unavailable.
	 *
	 * @since 1.13.2
	 * @param string $dir Absolute directory path to remove.
	 */
	private function recursive_delete_fallback( $dir ) {
		if ( ! is_dir( $dir ) ) {
			return;
		}

		$items = new RecursiveIteratorIterator(
			new RecursiveDirectoryIterator( $dir, RecursiveDirectoryIterator::SKIP_DOTS ),
			RecursiveIteratorIterator::CHILD_FIRST
		);

		foreach ( $items as $item ) {
			if ( $item->isDir() ) {
				@rmdir( $item->getRealPath() ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			} else {
				wp_delete_file( $item->getRealPath() );
			}
		}

		@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
	}
}