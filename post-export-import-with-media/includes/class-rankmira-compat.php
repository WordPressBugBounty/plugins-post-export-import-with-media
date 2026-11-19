<?php
/**
 * Rankmira SEO compatibility for Post / Page export & import.
 *
 * Rankmira stores per-post SEO data in two places:
 *   1. Post meta with the `_rankmira_` prefix (title, description, focus keyword, robots,
 *      schema, social, score, analysis JSON, primary terms, redirect, ...).
 *   2. The `{$wpdb->prefix}rankmira_index` table (score, readability, word count, pillar,
 *      focus keyword, last analyzed) which powers Rankmira's dashboards and list columns.
 *
 * Because every key starts with an underscore, the generic meta exporters skip them, and a
 * plain meta copy would still leave the index table empty, primary-term IDs pointing at
 * source-site terms and URLs pointing at the source domain. This class exports a dedicated
 * `rankmira` block per post and restores it on import so the SEO data AND score match the
 * source site exactly.
 *
 * Works whether or not Rankmira is active on either site: meta is always read/written, the
 * index table is used only when it exists. See rankmira-table-guide.md for the full storage map.
 *
 * @package Post_Export_Import_With_Media
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'PEIWM_Rankmira_Compat' ) ) {
	return;
}

/**
 * PEIWM_Rankmira_Compat class.
 */
class PEIWM_Rankmira_Compat {

	/**
	 * Export payload format version (bump if the shape changes).
	 */
	const PAYLOAD_VERSION = 1;

	/**
	 * Post meta prefix used by Rankmira.
	 */
	const META_PREFIX = '_rankmira_';

	/**
	 * Primary term meta prefix (`_rankmira_primary_{taxonomy}` => term ID).
	 */
	const PRIMARY_PREFIX = '_rankmira_primary_';

	/**
	 * Index table name without the WP prefix.
	 */
	const INDEX_TABLE = 'rankmira_index';

	/**
	 * Keys that are tied to the source site and must never be copied.
	 *
	 * - redirect_id:   row ID in the source site's rankmira_redirects table. Rankmira recreates
	 *                  the rule itself when `_rankmira_redirect_url/type` are written.
	 * - indexing_last: timestamp of the last IndexNow / Google Indexing submission on the source.
	 * - ai_source:     WooCommerce AI-revenue attribution (order data, not post SEO).
	 *
	 * @var string[]
	 */
	private static $skip_keys = array(
		'_rankmira_redirect_id',
		'_rankmira_indexing_last',
		'_rankmira_ai_source',
	);

	/**
	 * Keys written last, in this order. The redirect pair triggers Rankmira's
	 * PostRedirect::sync(), so the type must already be present when the URL lands.
	 * The score/analysis are written after everything else so nothing overwrites them.
	 *
	 * @var string[]
	 */
	private static $write_last = array(
		'_rankmira_redirect_type',
		'_rankmira_redirect_url',
		'_rankmira_analysis',
		'_rankmira_score',
	);

	/**
	 * Cached result of the index-table existence check.
	 *
	 * @var bool|null
	 */
	private static $index_table_exists = null;

	// =========================================================================
	// DETECTION
	// =========================================================================

	/**
	 * Whether the Rankmira plugin is loaded on this site.
	 *
	 * @return bool
	 */
	public static function is_active() {
		return defined( 'RANKMIRA_VERSION' ) || class_exists( '\Rankmira\Meta\PostMeta' );
	}

	/**
	 * Nesting depth of suspend_rescoring() calls.
	 *
	 * @var int
	 */
	private static $suspend_depth = 0;

	/**
	 * Whether suspend_rescoring() actually removed Rankmira's hook.
	 *
	 * @var bool
	 */
	private static $hook_removed = false;

	/**
	 * Temporarily stop Rankmira from re-analyzing posts on save_post.
	 *
	 * Use around post-import passes that call wp_update_post() AFTER the Rankmira data was
	 * restored (e.g. URL / parent remapping), so the imported score is not overwritten.
	 * Always pair with resume_rescoring() (try/finally).
	 *
	 * @return void
	 */
	public static function suspend_rescoring() {
		self::$suspend_depth++;
		if ( 1 !== self::$suspend_depth ) {
			return;
		}
		// No leading backslash: WP keys the hook by the class string Rankmira passed (__CLASS__).
		$callback = array( 'Rankmira\Analysis\Engine', 'on_save_post' );
		if ( class_exists( 'Rankmira\Analysis\Engine' ) && false !== has_action( 'save_post', $callback ) ) {
			remove_action( 'save_post', $callback, 20 );
			self::$hook_removed = true;
		}
	}

	/**
	 * Undo suspend_rescoring().
	 *
	 * @return void
	 */
	public static function resume_rescoring() {
		if ( self::$suspend_depth < 1 ) {
			return;
		}
		self::$suspend_depth--;
		if ( 0 === self::$suspend_depth && self::$hook_removed ) {
			add_action( 'save_post', array( 'Rankmira\Analysis\Engine', 'on_save_post' ), 20, 2 );
			self::$hook_removed = false;
		}
	}

	/**
	 * Re-run Rankmira's analyzer for a post (refreshes `_rankmira_score`, `_rankmira_analysis`
	 * and the index row). Use after editing Rankmira SEO fields directly with update_post_meta().
	 *
	 * @param int $post_id Post ID.
	 * @return bool True when Rankmira re-scored the post.
	 */
	public static function rescore( $post_id ) {
		if ( ! self::is_active() || ! class_exists( 'Rankmira\Analysis\Engine' ) || ! method_exists( 'Rankmira\Analysis\Engine', 'analyze_post' ) ) {
			return false;
		}
		$modules = get_option( 'rankmira_modules', array() );
		if ( is_array( $modules ) && isset( $modules['analyzer'] ) && ! $modules['analyzer'] ) {
			return false; // Analyzer module switched off in Rankmira.
		}
		return null !== \Rankmira\Analysis\Engine::analyze_post( absint( $post_id ) );
	}

	/**
	 * Whether a meta key belongs to Rankmira.
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	public static function is_rankmira_meta_key( $key ) {
		return is_string( $key ) && 0 === strpos( $key, self::META_PREFIX );
	}

	/**
	 * Whether the Rankmira index table exists on this site.
	 *
	 * @return bool
	 */
	public static function index_table_exists() {
		if ( null === self::$index_table_exists ) {
			global $wpdb;
			$table = $wpdb->prefix . self::INDEX_TABLE;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			self::$index_table_exists = ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) );
		}
		return self::$index_table_exists;
	}

	// =========================================================================
	// EXPORT
	// =========================================================================

	/**
	 * Build the `rankmira` export block for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null Null when the post has no Rankmira data (keeps export files small).
	 */
	public static function export_post( $post_id ) {
		$post_id = absint( $post_id );
		if ( ! $post_id ) {
			return null;
		}

		$all_meta      = get_post_meta( $post_id );
		$meta          = array();
		$primary_terms = array();

		if ( is_array( $all_meta ) ) {
			foreach ( $all_meta as $key => $unused ) {
				if ( ! self::is_rankmira_meta_key( $key ) || in_array( $key, self::$skip_keys, true ) ) {
					continue;
				}

				// Single-value read: WordPress unserializes our own DB value (trusted source).
				$value = get_post_meta( $post_id, $key, true );

				// Primary term: export the term slug, the numeric ID is meaningless on the target.
				if ( 0 === strpos( $key, self::PRIMARY_PREFIX ) ) {
					$taxonomy = substr( $key, strlen( self::PRIMARY_PREFIX ) );
					$term     = $taxonomy && taxonomy_exists( $taxonomy ) ? get_term( absint( $value ), $taxonomy ) : null;
					if ( $term && ! is_wp_error( $term ) ) {
						$primary_terms[ $taxonomy ] = array(
							'slug' => $term->slug,
							'name' => $term->name,
						);
					}
					continue;
				}

				if ( is_object( $value ) ) {
					continue; // Never export objects.
				}

				$meta[ $key ] = $value;
			}
		}

		$index = self::get_index_row( $post_id );

		if ( empty( $meta ) && empty( $primary_terms ) && empty( $index ) ) {
			return null;
		}

		return array(
			'version'          => self::PAYLOAD_VERSION,
			'rankmira_version' => defined( 'RANKMIRA_VERSION' ) ? RANKMIRA_VERSION : '',
			'source_url'       => home_url(),
			'meta'             => $meta,
			'primary_terms'    => $primary_terms,
			'index'            => $index,
		);
	}

	/**
	 * Read the post's row from the Rankmira index table.
	 *
	 * @param int $post_id Post ID.
	 * @return array|null
	 */
	private static function get_index_row( $post_id ) {
		if ( ! self::index_table_exists() ) {
			return null;
		}

		global $wpdb;
		$table = $wpdb->prefix . self::INDEX_TABLE;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$row = $wpdb->get_row( $wpdb->prepare( "SELECT score, readability_score, focus_keyword, word_count, is_pillar, last_analyzed FROM {$table} WHERE post_id = %d", $post_id ), ARRAY_A );

		return $row ? $row : null;
	}

	// =========================================================================
	// IMPORT
	// =========================================================================

	/**
	 * Remove `_rankmira_*` keys from a raw meta map.
	 *
	 * Importers that copy ALL meta verbatim (CPT exporter, MCP transfer) call this when a
	 * `rankmira` block is present, so source-only values (redirect rule ID, primary-term IDs,
	 * source-domain URLs) are never written and import_post() is the single writer.
	 *
	 * @param array $meta Raw meta map (key => values).
	 * @return array
	 */
	public static function strip_meta( $meta ) {
		if ( ! is_array( $meta ) ) {
			return array();
		}
		foreach ( array_keys( $meta ) as $key ) {
			if ( self::is_rankmira_meta_key( $key ) ) {
				unset( $meta[ $key ] );
			}
		}
		return $meta;
	}

	/**
	 * Restore the `rankmira` block onto an imported post.
	 *
	 * MUST be called as the LAST step of an import — after every wp_insert_post /
	 * wp_update_post — because Rankmira re-analyzes on save_post and would otherwise
	 * overwrite the restored score.
	 *
	 * @param int    $post_id    Target post ID.
	 * @param mixed  $payload    The `rankmira` block from the export file (untrusted).
	 * @param string $source_url Source site home URL (for URL remapping). Optional.
	 * @return bool True when anything was restored.
	 */
	public static function import_post( $post_id, $payload, $source_url = '' ) {
		$post_id = absint( $post_id );
		if ( ! $post_id || ! is_array( $payload ) || ! get_post( $post_id ) ) {
			return false;
		}

		// The payload carries its own source URL so callers without one (CPT, MCP) still remap.
		if ( empty( $source_url ) && ! empty( $payload['source_url'] ) && is_string( $payload['source_url'] ) ) {
			$source_url = $payload['source_url'];
		}
		$source_url = $source_url ? esc_url_raw( $source_url ) : '';

		$meta = isset( $payload['meta'] ) && is_array( $payload['meta'] ) ? $payload['meta'] : array();

		// 1. Meta — regular keys first, ordered keys last.
		$ordered = array();
		foreach ( self::$write_last as $key ) {
			if ( array_key_exists( $key, $meta ) ) {
				$ordered[ $key ] = $meta[ $key ];
				unset( $meta[ $key ] );
			}
		}

		foreach ( $meta + $ordered as $key => $value ) {
			$key = is_string( $key ) ? $key : '';
			if ( ! self::is_rankmira_meta_key( $key )
				|| in_array( $key, self::$skip_keys, true )
				|| 0 === strpos( $key, self::PRIMARY_PREFIX ) // Handled below via slug.
				|| ! preg_match( '/^_rankmira_[a-z0-9_\-]+$/', $key ) ) {
				continue;
			}

			$clean = self::sanitize_value( $key, $value, $source_url );
			if ( null === $clean ) {
				continue;
			}

			// update_post_meta() unslashes, so slash to store the value byte-for-byte.
			update_post_meta( $post_id, $key, wp_slash( $clean ) );
		}

		// 2. Primary terms — resolve by slug on this site.
		if ( ! empty( $payload['primary_terms'] ) && is_array( $payload['primary_terms'] ) ) {
			foreach ( $payload['primary_terms'] as $taxonomy => $term_data ) {
				$taxonomy = sanitize_key( (string) $taxonomy );
				$slug     = is_array( $term_data ) && isset( $term_data['slug'] ) ? sanitize_title( (string) $term_data['slug'] ) : '';
				if ( ! $taxonomy || ! $slug || ! taxonomy_exists( $taxonomy ) ) {
					continue;
				}
				$term = get_term_by( 'slug', $slug, $taxonomy );
				if ( $term && ! is_wp_error( $term ) ) {
					update_post_meta( $post_id, self::PRIMARY_PREFIX . $taxonomy, (int) $term->term_id );
				}
			}
		}

		// 3. Score index table.
		$index = isset( $payload['index'] ) && is_array( $payload['index'] ) ? $payload['index'] : null;
		self::restore_index_row( $post_id, $index );

		return true;
	}

	/**
	 * Write the post's row into the Rankmira index table so dashboards show the same score.
	 *
	 * Falls back to values derived from the restored meta when the export carried no row,
	 * and to a fresh Rankmira analysis when there is no stored score at all.
	 *
	 * @param int        $post_id Post ID.
	 * @param array|null $index   Exported index row (untrusted).
	 * @return void
	 */
	private static function restore_index_row( $post_id, $index ) {
		$score = get_post_meta( $post_id, '_rankmira_score', true );

		// No exported score anywhere: let Rankmira compute one if it is running here.
		if ( '' === $score && empty( $index ) ) {
			if ( self::is_active() && class_exists( '\Rankmira\Analysis\Engine' ) && method_exists( '\Rankmira\Analysis\Engine', 'analyze_post' ) ) {
				\Rankmira\Analysis\Engine::analyze_post( $post_id );
			}
			return;
		}

		if ( ! self::index_table_exists() ) {
			return; // Rankmira not installed here; the meta alone is enough until it is.
		}

		// Derive missing values from the restored meta / analysis JSON.
		$analysis = json_decode( (string) get_post_meta( $post_id, '_rankmira_analysis', true ), true );
		$analysis = is_array( $analysis ) ? $analysis : array();

		$row = array(
			'post_id'           => $post_id,
			'score'             => isset( $index['score'] ) ? (int) $index['score'] : (int) $score,
			'readability_score' => isset( $index['readability_score'] ) ? (int) $index['readability_score'] : (int) ( $analysis['tests']['readability_score']['score'] ?? 0 ),
			'focus_keyword'     => isset( $index['focus_keyword'] ) ? sanitize_text_field( (string) $index['focus_keyword'] ) : sanitize_text_field( (string) get_post_meta( $post_id, '_rankmira_focus_keyword', true ) ),
			'word_count'        => isset( $index['word_count'] ) ? absint( $index['word_count'] ) : absint( $analysis['summary']['word_count'] ?? 0 ),
			'is_pillar'         => isset( $index['is_pillar'] ) ? ( $index['is_pillar'] ? 1 : 0 ) : ( get_post_meta( $post_id, '_rankmira_is_pillar', true ) ? 1 : 0 ),
			'last_analyzed'     => self::sanitize_mysql_datetime( $index['last_analyzed'] ?? '' ),
		);

		$row['score']             = max( 0, min( 100, $row['score'] ) );
		$row['readability_score'] = max( 0, min( 100, $row['readability_score'] ) );

		// Keep the meta score (read by list columns / editor) in step with the index row.
		if ( '' === $score ) {
			update_post_meta( $post_id, '_rankmira_score', $row['score'] );
		}

		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->replace(
			$wpdb->prefix . self::INDEX_TABLE,
			$row,
			array( '%d', '%d', '%d', '%s', '%d', '%d', '%s' )
		);
	}

	// =========================================================================
	// SANITIZATION (mirrors Rankmira\Meta\PostMeta so data is valid even when
	// Rankmira is inactive on the target and its register_post_meta() callbacks do not run)
	// =========================================================================

	/**
	 * Sanitize one Rankmira meta value from an untrusted export file.
	 *
	 * @param string $key        Meta key.
	 * @param mixed  $value      Raw value.
	 * @param string $source_url Source site URL for remapping.
	 * @return mixed|null Null to skip the key.
	 */
	public static function sanitize_value( $key, $value, $source_url = '' ) {
		$short = substr( $key, strlen( self::META_PREFIX ) );

		// Never unserialize untrusted strings (CWE-502). Arrays travel as JSON arrays.
		if ( is_string( $value ) && is_serialized( $value ) ) {
			return null;
		}
		if ( is_object( $value ) ) {
			return null;
		}

		switch ( $short ) {
			// Plain text.
			case 'title':
			case 'focus_keyword':
			case 'breadcrumb_title':
			case 'og_title':
			case 'twitter_title':
				return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : null;

			// Multi-line text.
			case 'description':
			case 'og_description':
			case 'twitter_description':
				return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : null;

			// URLs that may point at the source site.
			case 'canonical':
			case 'og_image':
			case 'twitter_image':
				return is_scalar( $value ) ? esc_url_raw( self::remap_url( (string) $value, $source_url ) ) : null;

			case 'redirect_url':
				if ( ! is_scalar( $value ) ) {
					return null;
				}
				$value = trim( self::remap_url( (string) $value, $source_url ) );
				if ( '' === $value ) {
					return '';
				}
				return ( 0 === strpos( $value, '/' ) && 0 !== strpos( $value, '//' ) ) ? sanitize_text_field( $value ) : esc_url_raw( $value );

			case 'redirect_type':
				$value = is_scalar( $value ) ? (string) absint( $value ) : '';
				return in_array( $value, array( '301', '302', '307', '410', '451' ), true ) ? $value : '';

			// JSON blobs (schema properties / custom JSON-LD / analysis diagnostics).
			case 'schema_data':
			case 'custom_schema':
				if ( ! is_scalar( $value ) ) {
					return null;
				}
				return sanitize_textarea_field( self::remap_json_urls( (string) $value, $source_url ) );

			case 'analysis':
				return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : null;

			case 'schema_type':
				return is_scalar( $value ) ? sanitize_text_field( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $value ) ) : null;

			// Numbers.
			case 'score':
				return is_scalar( $value ) ? max( 0, min( 100, absint( $value ) ) ) : null;

			case 'internal_links_count':
			case 'outbound_links_count':
			case 'incoming_links_count':
			case 'robots_noindex':
				return is_scalar( $value ) ? absint( $value ) : null;

			// Booleans (stored as '1' / '').
			case 'is_pillar':
			case 'pillar':
			case 'sitemap_exclude':
			case 'llms_exclude':
			case 'ai_autofilled':
				return is_scalar( $value ) && rest_sanitize_boolean( $value ) ? '1' : '';

			// Enumerations.
			case 'max_snippet':
			case 'max_video_preview':
				$value = is_scalar( $value ) ? trim( (string) $value ) : '';
				if ( '' === $value || ! preg_match( '/^-?\d+$/', $value ) ) {
					return '';
				}
				return (string) ( (int) $value < 0 ? -1 : min( (int) $value, 100000 ) );

			case 'max_image_preview':
				$value = is_scalar( $value ) ? sanitize_key( (string) $value ) : '';
				return in_array( $value, array( 'none', 'standard', 'large' ), true ) ? $value : '';

			case 'search_intent':
				$value = is_scalar( $value ) ? sanitize_key( (string) $value ) : '';
				return in_array( $value, array( 'informational', 'commercial', 'transactional', 'navigational' ), true ) ? $value : '';

			// Arrays.
			case 'robots':
				if ( ! is_array( $value ) ) {
					return array();
				}
				$allowed = array( 'index', 'noindex', 'nofollow', 'noarchive', 'noimageindex', 'nosnippet' );
				$clean   = array_values( array_unique( array_intersect( array_map( 'sanitize_key', array_filter( $value, 'is_scalar' ) ), $allowed ) ) );
				if ( in_array( 'noindex', $clean, true ) ) {
					$clean = array_values( array_diff( $clean, array( 'index' ) ) );
				}
				return $clean;

			case 'secondary_keywords':
				if ( ! is_array( $value ) ) {
					return array();
				}
				$clean = array_filter( array_map( 'trim', array_map( 'sanitize_text_field', array_filter( $value, 'is_scalar' ) ) ) );
				return array_slice( array_values( array_unique( $clean ) ), 0, 4 );

			case 'schema_templates':
				return is_array( $value ) ? array_values( array_map( 'sanitize_text_field', array_filter( $value, 'is_scalar' ) ) ) : array();
		}

		// Unknown / future key (e.g. `_rankmira_location_*`): conservative generic sanitizing.
		if ( is_array( $value ) ) {
			return self::sanitize_array_recursive( $value );
		}
		return is_scalar( $value ) ? sanitize_textarea_field( (string) $value ) : null;
	}

	/**
	 * Recursively sanitize an array of scalars.
	 *
	 * @param array $value Raw array.
	 * @param int   $depth Current depth.
	 * @return array
	 */
	private static function sanitize_array_recursive( array $value, $depth = 0 ) {
		$out = array();
		if ( $depth > 5 ) {
			return $out;
		}
		foreach ( $value as $k => $v ) {
			$k = is_int( $k ) ? $k : sanitize_text_field( (string) $k );
			if ( is_array( $v ) ) {
				$out[ $k ] = self::sanitize_array_recursive( $v, $depth + 1 );
			} elseif ( is_scalar( $v ) || null === $v ) {
				$out[ $k ] = is_string( $v ) ? sanitize_textarea_field( $v ) : $v;
			}
		}
		return $out;
	}

	/**
	 * Replace the source-site base URL with this site's URL.
	 *
	 * @param string $value      URL or text.
	 * @param string $source_url Source home URL.
	 * @return string
	 */
	private static function remap_url( $value, $source_url ) {
		$source = untrailingslashit( (string) $source_url );
		$dest   = untrailingslashit( home_url() );
		if ( '' === $value || '' === $source || $source === $dest ) {
			return $value;
		}
		return str_replace( $source, $dest, $value );
	}

	/**
	 * Replace source URLs inside a JSON string, including JSON-escaped slashes.
	 *
	 * @param string $value      JSON string.
	 * @param string $source_url Source home URL.
	 * @return string
	 */
	private static function remap_json_urls( $value, $source_url ) {
		$source = untrailingslashit( (string) $source_url );
		$dest   = untrailingslashit( home_url() );
		if ( '' === $value || '' === $source || $source === $dest ) {
			return $value;
		}
		return str_replace(
			array( $source, str_replace( '/', '\/', $source ) ),
			array( $dest, str_replace( '/', '\/', $dest ) ),
			$value
		);
	}

	/**
	 * Validate a MySQL DATETIME string, defaulting to now.
	 *
	 * @param mixed $value Raw value.
	 * @return string
	 */
	private static function sanitize_mysql_datetime( $value ) {
		$value = is_string( $value ) ? trim( $value ) : '';
		if ( preg_match( '/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $value ) && '0000-00-00 00:00:00' !== $value ) {
			return $value;
		}
		return current_time( 'mysql' );
	}
}
