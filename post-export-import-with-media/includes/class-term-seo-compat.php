<?php
/**
 * Term (category / tag / custom taxonomy archive) SEO export & import.
 *
 * Each exported term entry gets an `seo` block. After the importer has created or matched the
 * terms, import_terms() finds each term by taxonomy + slug and restores its SEO data.
 *
 * Storage per SEO plugin:
 *   Rankmira            term meta `_rankmira_*` (title, description, canonical, robots)
 *   Rank Math           term meta `rank_math_*`
 *   SEOPress            term meta `_seopress_*`
 *   The SEO Framework   term meta `autodescription-term-settings` (one array)
 *   Yoast SEO           option `wpseo_taxonomy_meta` [taxonomy][term_id][key] + indexables table
 *   AIOSEO (Pro)        table `{prefix}aioseo_terms`
 *
 * Import policy: FILL ONLY EMPTY values. A term that already has SEO data on the target keeps
 * it, so re-importing never overwrites SEO someone edited on the target site.
 *
 * @package Post_Export_Import_With_Media
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'PEIWM_Term_SEO_Compat' ) ) {
	return;
}

/**
 * PEIWM_Term_SEO_Compat class.
 */
class PEIWM_Term_SEO_Compat {

	/**
	 * Payload format version.
	 */
	const PAYLOAD_VERSION = 1;

	/**
	 * Term meta prefixes owned by SEO plugins.
	 *
	 * @var string[]
	 */
	private static $meta_prefixes = array(
		'_rankmira_', // Rankmira.
		'rank_math_', // Rank Math.
		'_seopress_', // SEOPress.
	);

	/**
	 * Exact term meta keys owned by SEO plugins.
	 *
	 * @var string[]
	 */
	private static $meta_exact = array(
		'autodescription-term-settings', // The SEO Framework.
	);

	/**
	 * Yoast keys holding attachment IDs (not portable; the URL sibling is kept).
	 *
	 * @var string[]
	 */
	private static $yoast_skip = array( 'wpseo_opengraph-image-id', 'wpseo_twitter-image-id' );

	/**
	 * AIOSEO columns never copied.
	 *
	 * @var string[]
	 */
	private static $aioseo_skip = array( 'id', 'term_id', 'created', 'updated' );

	/**
	 * Cache of AIOSEO table columns (false = no table).
	 *
	 * @var array|false|null
	 */
	private static $aioseo_columns = null;

	// =========================================================================
	// EXPORT
	// =========================================================================

	/**
	 * Build the `seo` block for one term.
	 *
	 * @param int    $term_id  Term ID.
	 * @param string $taxonomy Taxonomy.
	 * @return array|null Null when the term has no SEO data.
	 */
	public static function export_term( $term_id, $taxonomy ) {
		$term_id = absint( $term_id );
		if ( ! $term_id || ! $taxonomy ) {
			return null;
		}

		$block = array(
			'version'    => self::PAYLOAD_VERSION,
			'source_url' => home_url(),
		);

		// 1. Term meta based plugins.
		$meta = array();
		$all  = get_term_meta( $term_id );
		if ( is_array( $all ) ) {
			foreach ( array_keys( $all ) as $key ) {
				if ( ! self::is_seo_term_meta_key( $key ) || self::is_attachment_id_key( $key ) ) {
					continue;
				}
				$value = get_term_meta( $term_id, $key, true ); // Unserializes our own DB value.
				if ( is_object( $value ) || '' === $value || array() === $value ) {
					continue;
				}
				$meta[ $key ] = $value;
			}
		}
		if ( $meta ) {
			$block['meta'] = $meta;
		}

		// 2. Yoast SEO (option based, readable even when Yoast is inactive).
		$tax_meta = get_option( 'wpseo_taxonomy_meta' );
		if ( is_array( $tax_meta ) && ! empty( $tax_meta[ $taxonomy ][ $term_id ] ) && is_array( $tax_meta[ $taxonomy ][ $term_id ] ) ) {
			$yoast = array();
			foreach ( $tax_meta[ $taxonomy ][ $term_id ] as $key => $value ) {
				if ( 0 !== strpos( (string) $key, 'wpseo_' ) || in_array( $key, self::$yoast_skip, true ) || ! is_scalar( $value ) || '' === (string) $value ) {
					continue;
				}
				$yoast[ $key ] = (string) $value;
			}
			if ( $yoast ) {
				$block['yoast'] = $yoast;
			}
		}

		// 3. AIOSEO (own table, AIOSEO Pro only).
		if ( self::aioseo_columns() ) {
			global $wpdb;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$row = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->prefix}aioseo_terms WHERE term_id = %d", $term_id ), ARRAY_A );
			if ( $row ) {
				$aioseo = array();
				foreach ( $row as $col => $value ) {
					if ( in_array( $col, self::$aioseo_skip, true ) || self::is_attachment_id_key( $col ) || null === $value || '' === $value ) {
						continue;
					}
					$aioseo[ $col ] = $value;
				}
				if ( $aioseo ) {
					$block['aioseo'] = $aioseo;
				}
			}
		}

		return ( isset( $block['meta'] ) || isset( $block['yoast'] ) || isset( $block['aioseo'] ) ) ? $block : null;
	}

	// =========================================================================
	// IMPORT
	// =========================================================================

	/**
	 * Restore SEO for a list of exported term entries (call AFTER the terms were imported).
	 *
	 * @param array       $terms      Exported entries: { slug, name, seo, [taxonomy] }.
	 * @param string|null $taxonomy   Taxonomy for all entries, or null to read each entry's `taxonomy`.
	 * @param string      $source_url Source site URL (falls back to the block's own source_url).
	 * @return int Number of terms that received SEO data.
	 */
	public static function import_terms( $terms, $taxonomy = null, $source_url = '' ) {
		if ( ! is_array( $terms ) ) {
			return 0;
		}

		$done = 0;
		foreach ( $terms as $entry ) {
			if ( ! is_array( $entry ) || empty( $entry['seo'] ) || ! is_array( $entry['seo'] ) ) {
				continue;
			}
			$tax = $taxonomy ? $taxonomy : sanitize_key( (string) ( $entry['taxonomy'] ?? '' ) );
			if ( ! $tax || ! taxonomy_exists( $tax ) ) {
				continue;
			}

			$term = null;
			if ( ! empty( $entry['slug'] ) ) {
				$term = get_term_by( 'slug', sanitize_title( (string) $entry['slug'] ), $tax );
			}
			if ( ! $term && ! empty( $entry['name'] ) ) {
				$term = get_term_by( 'name', sanitize_text_field( (string) $entry['name'] ), $tax );
			}
			if ( ! $term || is_wp_error( $term ) ) {
				continue;
			}

			if ( self::import_term( (int) $term->term_id, $tax, $entry['seo'], $source_url ) ) {
				$done++;
			}
		}
		return $done;
	}

	/**
	 * Restore one term's SEO block (fill-only-empty).
	 *
	 * @param int    $term_id    Target term ID.
	 * @param string $taxonomy   Taxonomy.
	 * @param array  $seo        The `seo` block (untrusted).
	 * @param string $source_url Source site URL.
	 * @return bool True when anything was written.
	 */
	public static function import_term( $term_id, $taxonomy, $seo, $source_url = '' ) {
		if ( ! $term_id || ! is_array( $seo ) ) {
			return false;
		}
		if ( empty( $source_url ) && ! empty( $seo['source_url'] ) && is_string( $seo['source_url'] ) ) {
			$source_url = $seo['source_url'];
		}
		$source_url = $source_url ? untrailingslashit( esc_url_raw( $source_url ) ) : '';

		$wrote = false;

		// 1. Term meta.
		if ( ! empty( $seo['meta'] ) && is_array( $seo['meta'] ) ) {
			foreach ( $seo['meta'] as $key => $value ) {
				$key = is_string( $key ) ? $key : '';
				if ( ! self::is_seo_term_meta_key( $key ) || self::is_attachment_id_key( $key ) || ! preg_match( '/^[A-Za-z0-9_\-]+$/', $key ) ) {
					continue;
				}
				if ( ! self::is_empty_value( get_term_meta( $term_id, $key, true ) ) ) {
					continue; // Keep the target's own value.
				}
				$clean = self::sanitize_meta_value( $key, $value, $source_url );
				if ( null === $clean || self::is_empty_value( $clean ) ) {
					continue;
				}
				update_term_meta( $term_id, $key, wp_slash( $clean ) );
				$wrote = true;
			}
		}

		// 2. Yoast.
		if ( ! empty( $seo['yoast'] ) && is_array( $seo['yoast'] ) && self::import_yoast( $term_id, $taxonomy, $seo['yoast'], $source_url ) ) {
			$wrote = true;
		}

		// 3. AIOSEO.
		if ( ! empty( $seo['aioseo'] ) && is_array( $seo['aioseo'] ) && self::import_aioseo( $term_id, $seo['aioseo'], $source_url ) ) {
			$wrote = true;
		}

		if ( $wrote ) {
			clean_term_cache( $term_id, $taxonomy );
		}
		return $wrote;
	}

	/**
	 * Yoast term SEO: merge into wpseo_taxonomy_meta and rebuild the term indexable.
	 *
	 * @param int    $term_id    Term ID.
	 * @param string $taxonomy   Taxonomy.
	 * @param array  $values     Exported Yoast values.
	 * @param string $source_url Source URL.
	 * @return bool
	 */
	private static function import_yoast( $term_id, $taxonomy, array $values, $source_url ) {
		$tax_meta = get_option( 'wpseo_taxonomy_meta' );
		$tax_meta = is_array( $tax_meta ) ? $tax_meta : array();
		$current  = isset( $tax_meta[ $taxonomy ][ $term_id ] ) && is_array( $tax_meta[ $taxonomy ][ $term_id ] ) ? $tax_meta[ $taxonomy ][ $term_id ] : array();

		$merged  = $current;
		$changed = false;
		foreach ( $values as $key => $value ) {
			$key = is_string( $key ) ? $key : '';
			if ( 0 !== strpos( $key, 'wpseo_' ) || in_array( $key, self::$yoast_skip, true ) || ! is_scalar( $value ) ) {
				continue;
			}
			$existing = isset( $current[ $key ] ) ? (string) $current[ $key ] : '';
			if ( '' !== $existing && 'default' !== $existing && '[]' !== $existing && ! ( 'wpseo_is_cornerstone' === $key && '0' === $existing ) ) {
				continue; // Keep the target's own value.
			}
			$clean = self::sanitize_yoast_value( $key, (string) $value, $source_url );
			if ( null === $clean || '' === $clean ) {
				continue;
			}
			$merged[ $key ] = $clean;
			$changed        = true;
		}

		if ( ! $changed ) {
			return false;
		}

		if ( class_exists( 'WPSEO_Taxonomy_Meta' ) && method_exists( 'WPSEO_Taxonomy_Meta', 'set_values' ) ) {
			// Pass the FULL set: Yoast's validator drops keys missing from the input.
			WPSEO_Taxonomy_Meta::set_values( $term_id, $taxonomy, $merged );
			self::rebuild_yoast_indexable( $term_id );
		} else {
			// Yoast inactive: write the option directly so the data is there when it is activated.
			$tax_meta[ $taxonomy ][ $term_id ]   = $merged;
			$tax_meta['wpseo_already_validated'] = true;
			update_option( 'wpseo_taxonomy_meta', $tax_meta );
		}
		return true;
	}

	/**
	 * Yoast caches term SEO in its indexables table; rebuild it after writing the option.
	 *
	 * @param int $term_id Term ID.
	 * @return void
	 */
	private static function rebuild_yoast_indexable( $term_id ) {
		$watcher = 'Yoast\WP\SEO\Integrations\Watchers\Indexable_Term_Watcher';
		if ( ! function_exists( 'YoastSEO' ) || ! class_exists( $watcher ) ) {
			return;
		}
		try {
			$instance = YoastSEO()->classes->get( $watcher );
			if ( $instance && method_exists( $instance, 'build_indexable' ) ) {
				$instance->build_indexable( $term_id );
			}
		} catch ( \Throwable $e ) {
			// Indexable is rebuilt the next time the term is saved; never break the import.
			unset( $e );
		}
	}

	/**
	 * AIOSEO term SEO: fill empty columns in {prefix}aioseo_terms.
	 *
	 * @param int    $term_id    Term ID.
	 * @param array  $values     Exported row values.
	 * @param string $source_url Source URL.
	 * @return bool
	 */
	private static function import_aioseo( $term_id, array $values, $source_url ) {
		$columns = self::aioseo_columns();
		if ( ! $columns ) {
			return false;
		}

		global $wpdb;
		$table = $wpdb->prefix . 'aioseo_terms';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		$existing = $wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$table} WHERE term_id = %d", $term_id ), ARRAY_A );

		$data = array();
		foreach ( $values as $col => $value ) {
			if ( ! is_string( $col ) || ! in_array( $col, $columns, true ) || in_array( $col, self::$aioseo_skip, true ) || self::is_attachment_id_key( $col ) ) {
				continue;
			}
			if ( $existing && isset( $existing[ $col ] ) && '' !== (string) $existing[ $col ] ) {
				continue; // Keep the target's own value.
			}
			if ( ! is_scalar( $value ) ) {
				continue;
			}
			$data[ $col ] = self::sanitize_loose_string( self::remap( (string) $value, $source_url ) );
		}

		if ( ! $data ) {
			return false;
		}

		$now = current_time( 'mysql' );
		if ( in_array( 'updated', $columns, true ) ) {
			$data['updated'] = $now;
		}
		if ( $existing ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->update( $table, $data, array( 'term_id' => $term_id ) );
		} else {
			$data['term_id'] = $term_id;
			if ( in_array( 'created', $columns, true ) ) {
				$data['created'] = $now;
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			$wpdb->insert( $table, $data );
		}
		return true;
	}

	// =========================================================================
	// HELPERS
	// =========================================================================

	/**
	 * Whether a term meta key belongs to a supported SEO plugin.
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	public static function is_seo_term_meta_key( $key ) {
		if ( ! is_string( $key ) || '' === $key ) {
			return false;
		}
		if ( in_array( $key, self::$meta_exact, true ) ) {
			return true;
		}
		foreach ( self::$meta_prefixes as $prefix ) {
			if ( 0 === strpos( $key, $prefix ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Keys holding attachment IDs are not portable between sites (the URL sibling is kept).
	 *
	 * @param string $key Key / column.
	 * @return bool
	 */
	private static function is_attachment_id_key( $key ) {
		return (bool) preg_match( '/(image|img)[_\-](attachment[_\-])?id$/i', (string) $key );
	}

	/**
	 * Whether a stored value counts as "not set".
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	private static function is_empty_value( $value ) {
		return null === $value || '' === $value || false === $value || array() === $value;
	}

	/**
	 * Sanitize a term meta value from an untrusted file.
	 *
	 * @param string $key        Meta key.
	 * @param mixed  $value      Raw value.
	 * @param string $source_url Source URL.
	 * @return mixed|null
	 */
	private static function sanitize_meta_value( $key, $value, $source_url ) {
		// Never unserialize untrusted strings (CWE-502); arrays travel as JSON arrays.
		if ( is_object( $value ) || ( is_string( $value ) && is_serialized( $value ) ) ) {
			return null;
		}

		// Rankmira: same rules as its register_term_meta() callbacks.
		if ( 0 === strpos( $key, '_rankmira_' ) && class_exists( 'PEIWM_Rankmira_Compat' ) ) {
			return PEIWM_Rankmira_Compat::sanitize_value( $key, $value, $source_url );
		}

		if ( is_array( $value ) ) {
			return self::sanitize_array( $value, $source_url );
		}
		if ( ! is_scalar( $value ) ) {
			return null;
		}

		$value = self::remap( (string) $value, $source_url );
		if ( self::is_url_key( $key ) ) {
			return esc_url_raw( $value );
		}
		return self::sanitize_loose_string( $value );
	}

	/**
	 * Sanitize a Yoast term value.
	 *
	 * @param string $key        Key.
	 * @param string $value      Raw value.
	 * @param string $source_url Source URL.
	 * @return string|null
	 */
	private static function sanitize_yoast_value( $key, $value, $source_url ) {
		if ( is_serialized( $value ) ) {
			return null;
		}
		switch ( $key ) {
			case 'wpseo_noindex':
				return in_array( $value, array( 'default', 'index', 'noindex' ), true ) ? $value : null;
			case 'wpseo_is_cornerstone':
				return '1' === $value ? '1' : '0';
			case 'wpseo_linkdex':
			case 'wpseo_content_score':
			case 'wpseo_inclusive_language_score':
				return is_numeric( $value ) ? (string) (int) $value : null;
			case 'wpseo_focuskeywords':
			case 'wpseo_keywordsynonyms':
				$decoded = json_decode( $value, true );
				return is_array( $decoded ) ? wp_json_encode( self::sanitize_array( $decoded, '' ) ) : null;
		}
		$value = self::remap( $value, $source_url );
		if ( self::is_url_key( $key ) ) {
			return esc_url_raw( $value );
		}
		return self::sanitize_loose_string( $value );
	}

	/**
	 * Whether a key holds a URL.
	 *
	 * @param string $key Key.
	 * @return bool
	 */
	private static function is_url_key( $key ) {
		return (bool) preg_match( '/(canonical|_url$|-url$|image$|_img$|_image_url$)/i', (string) $key );
	}

	/**
	 * Strip tags but keep `&`, `%variables%` and line breaks (sanitize_text_field() would drop
	 * `%ca`/`%da` sequences and break SEO title variables such as %category% or %date%).
	 *
	 * @param string $value Raw string.
	 * @return string
	 */
	private static function sanitize_loose_string( $value ) {
		$value = wp_check_invalid_utf8( (string) $value );
		// JSON blobs (AIOSEO / SEOPress schema): sanitize the decoded structure instead.
		$trim = ltrim( $value );
		if ( '' !== $trim && ( '{' === $trim[0] || '[' === $trim[0] ) ) {
			$decoded = json_decode( $value, true );
			if ( is_array( $decoded ) ) {
				return wp_json_encode( self::sanitize_array( $decoded, '' ) );
			}
		}
		return wp_strip_all_tags( $value );
	}

	/**
	 * Recursively sanitize an array of scalars.
	 *
	 * @param array  $value      Raw array.
	 * @param string $source_url Source URL.
	 * @param int    $depth      Depth.
	 * @return array
	 */
	private static function sanitize_array( array $value, $source_url, $depth = 0 ) {
		$out = array();
		if ( $depth > 6 ) {
			return $out;
		}
		foreach ( $value as $k => $v ) {
			$k = is_int( $k ) ? $k : sanitize_text_field( (string) $k );
			if ( is_array( $v ) ) {
				$out[ $k ] = self::sanitize_array( $v, $source_url, $depth + 1 );
			} elseif ( is_string( $v ) ) {
				$v         = self::remap( $v, $source_url );
				$out[ $k ] = self::is_url_key( (string) $k ) ? esc_url_raw( $v ) : wp_strip_all_tags( wp_check_invalid_utf8( $v ) );
			} elseif ( is_scalar( $v ) || null === $v ) {
				$out[ $k ] = $v;
			}
		}
		return $out;
	}

	/**
	 * Replace the source-site base URL (plain and JSON-escaped) with this site's URL.
	 *
	 * @param string $value      Text.
	 * @param string $source_url Source URL.
	 * @return string
	 */
	private static function remap( $value, $source_url ) {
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
	 * Columns of the AIOSEO terms table, or false when it does not exist.
	 *
	 * @return array|false
	 */
	private static function aioseo_columns() {
		if ( null === self::$aioseo_columns ) {
			global $wpdb;
			$table = $wpdb->prefix . 'aioseo_terms';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery
			if ( $table === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
				self::$aioseo_columns = $wpdb->get_col( "SHOW COLUMNS FROM {$table}" );
			} else {
				self::$aioseo_columns = false;
			}
		}
		return self::$aioseo_columns;
	}
}
