<?php
/**
 * Shared post/page meta export & import pipeline.
 *
 * One implementation used by the free and pro post handlers, page handlers and batch
 * processors, so every path exports and imports custom fields and SEO meta the same way.
 *
 * Fixes over the previous per-handler copies:
 *  - Export keeps the raw DB value. Running wp_kses on export turned `&` into `&amp;` and, on
 *    serialized strings (ACF repeaters...), changed the string length so the whole value was
 *    rejected on import.
 *  - Import never calls maybe_unserialize() on file data (CWE-502). Serialized arrays are
 *    parsed with allowed_classes => false, and objects are rejected.
 *  - Plain text (no HTML tag) is stored verbatim, so `Tips & Tricks`, `5 < 10` and `%category%`
 *    survive. Strings that contain an HTML tag still go through wp_kses as before.
 *  - Values are wp_slash()ed before add_post_meta(), which unslashes, so backslashes survive.
 *  - Array-valued SEO meta is imported (it used to be dropped or double-serialized).
 *
 * Export file format is unchanged: { meta_key: [ raw_value, ... ] }.
 *
 * @package Post_Export_Import_With_Media
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'PEIWM_Meta_Transfer' ) ) {
	return;
}

/**
 * PEIWM_Meta_Transfer class.
 */
class PEIWM_Meta_Transfer {

	/**
	 * SEO plugin meta prefixes exported even though they start with an underscore.
	 * (Rank Math's `rank_math_*` keys are public, so they travel as normal meta.
	 *  Rankmira `_rankmira_*` is handled by PEIWM_Rankmira_Compat.)
	 *
	 * @var string[]
	 */
	private static $seo_prefixes = array(
		'_yoast_wpseo_', // Yoast SEO.
		'_rank_math_',   // Rank Math (underscore variants).
		'_aioseo_',      // All In One SEO.
		'_seopress_',    // SEOPress.
		'_genesis_',     // Genesis SEO.
		'_aioseop_',     // AIOSEO legacy.
	);

	/**
	 * HTML allowed inside SEO meta strings that really contain markup.
	 *
	 * @var array
	 */
	private static $seo_allowed_html = array(
		'a'      => array(
			'href'  => array(),
			'title' => array(),
		),
		'em'     => array(),
		'strong' => array(),
	);

	/**
	 * Whether a meta key belongs to a known SEO plugin.
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	public static function is_seo_meta_key( $key ) {
		if ( ! is_string( $key ) ) {
			return false;
		}
		foreach ( self::$seo_prefixes as $prefix ) {
			if ( 0 === strpos( $key, $prefix ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Internal WordPress keys that are never exported or imported.
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	public static function is_internal_meta_key( $key ) {
		static $blocked = array(
			'_edit_lock'              => 1,
			'_edit_last'              => 1,
			'_wp_trash_meta_time'     => 1,
			'_wp_trash_meta_status'   => 1,
			'_wp_old_slug'            => 1,
			'_wp_old_date'            => 1,
			'_encloseme'              => 1,
			'_pingme'                 => 1,
			'_thumbnail_id'           => 1, // Handled separately via featured_image.
			'_wp_attached_file'       => 1,
			'_wp_attachment_metadata' => 1,
			'_wp_page_template'       => 1, // Handled separately via page_template.
		);
		return isset( $blocked[ $key ] ) || 0 === strpos( $key, '_transient_' ) || 0 === strpos( $key, '_site_transient_' );
	}

	/**
	 * Whether a key should travel in the `meta` block: public keys + SEO plugin keys.
	 *
	 * @param string $key Meta key.
	 * @return bool
	 */
	public static function is_transferable_key( $key ) {
		if ( ! is_string( $key ) || '' === $key || self::is_internal_meta_key( $key ) ) {
			return false;
		}
		return '_' !== $key[0] || self::is_seo_meta_key( $key );
	}

	// =========================================================================
	// EXPORT
	// =========================================================================

	/**
	 * Export all transferable meta of a post, keeping raw DB values (serialized strings stay
	 * serialized, text stays byte-for-byte). Keys keep their exact case.
	 *
	 * @param int $post_id Post ID.
	 * @return array { meta_key => [ raw_value, ... ] }
	 */
	public static function export_post_meta( $post_id ) {
		$meta = get_post_meta( $post_id ); // Raw values; no unserialize, no extra queries.
		$out  = array();
		if ( ! is_array( $meta ) ) {
			return $out;
		}
		foreach ( $meta as $key => $values ) {
			if ( self::is_transferable_key( $key ) ) {
				$out[ $key ] = array_values( (array) $values );
			}
		}
		return $out;
	}

	// =========================================================================
	// IMPORT
	// =========================================================================

	/**
	 * First-pass filter for the `meta` block of an import file: valid keys only, serialized
	 * PHP objects dropped before anything else touches them.
	 *
	 * @param mixed $meta_data Raw meta block.
	 * @return array
	 */
	public static function sanitize_input( $meta_data ) {
		if ( ! is_array( $meta_data ) ) {
			return array();
		}
		$sanitized = array();
		foreach ( $meta_data as $key => $values ) {
			if ( ! is_scalar( $key ) ) {
				continue;
			}
			$clean_key = self::clean_key( (string) $key );
			if ( '' === $clean_key ) {
				continue;
			}
			$clean_values = array();
			foreach ( (array) $values as $val ) {
				if ( is_object( $val ) || ( is_string( $val ) && self::contains_serialized_object( $val ) ) ) {
					continue;
				}
				$clean_values[] = $val;
			}
			if ( $clean_values ) {
				$sanitized[ $clean_key ] = $clean_values;
			}
		}
		return $sanitized;
	}

	/**
	 * Write the `meta` block to a post: public keys + SEO keys only, internal keys never.
	 * Existing values of each imported key are replaced (same as before).
	 *
	 * @param int   $post_id   Post ID.
	 * @param array $meta_data Meta block (after sanitize_input()).
	 * @return void
	 */
	public static function import_post_meta( $post_id, $meta_data ) {
		if ( ! is_array( $meta_data ) ) {
			return;
		}
		foreach ( $meta_data as $key => $values ) {
			$key = self::clean_key( (string) $key );
			if ( ! self::is_transferable_key( $key ) ) {
				continue;
			}

			$is_seo = self::is_seo_meta_key( $key );
			$clean  = array();
			foreach ( (array) $values as $value ) {
				$v = self::sanitize_value( $value, $is_seo );
				if ( null !== $v ) {
					$clean[] = $v;
				}
			}
			if ( ! $clean ) {
				continue; // Nothing valid: keep whatever the post already has.
			}

			delete_post_meta( $post_id, $key );
			foreach ( $clean as $v ) {
				// add_post_meta() runs wp_unslash(); slash so backslashes are stored intact.
				add_post_meta( $post_id, $key, wp_slash( $v ) );
			}
		}
	}

	/**
	 * Sanitize one meta value from an untrusted file.
	 *
	 * @param mixed $value  Raw value (string, scalar or JSON-decoded array).
	 * @param bool  $is_seo Whether the key belongs to an SEO plugin (stricter HTML set).
	 * @return mixed|null Null to drop the value.
	 */
	public static function sanitize_value( $value, $is_seo = false ) {
		if ( is_array( $value ) ) {
			return self::sanitize_array( $value, $is_seo );
		}
		if ( ! is_string( $value ) ) {
			return ( is_scalar( $value ) || null === $value ) ? $value : null;
		}

		if ( is_serialized( $value ) ) {
			// SECURITY (CWE-502): never instantiate objects from import data.
			if ( self::contains_serialized_object( $value ) ) {
				return null;
			}
			$parsed = @unserialize( trim( $value ), array( 'allowed_classes' => false ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors, WordPress.PHP.DiscouragedPHPFunctions.serialize_unserialize
			if ( false === $parsed && 'b:0;' !== trim( $value ) ) {
				return null; // Corrupt serialized data.
			}
			if ( is_array( $parsed ) ) {
				return self::sanitize_array( $parsed, $is_seo );
			}
			if ( is_string( $parsed ) ) {
				return self::clean_string( $parsed, $is_seo );
			}
			return is_scalar( $parsed ) ? $parsed : null;
		}

		return self::clean_string( $value, $is_seo );
	}

	/**
	 * Clean a string while keeping plain text byte-for-byte.
	 *
	 * A string with no HTML tag opener (`<` followed by a letter, `/`, `!` or `?`) cannot form
	 * markup, so it is stored as is: `&`, `<` before a digit/space, quotes, `%vars%`, backslashes
	 * all survive. Strings that do contain markup are filtered with wp_kses as before.
	 *
	 * @param string $value  String.
	 * @param bool   $is_seo SEO meta (small allowed-tag set) or regular meta (post HTML).
	 * @return string
	 */
	public static function clean_string( $value, $is_seo = false ) {
		$value = str_replace( "\0", '', (string) $value );
		if ( ! preg_match( '/<[a-zA-Z\/!?]/', $value ) ) {
			return $value;
		}
		return $is_seo ? wp_kses( $value, self::$seo_allowed_html ) : wp_kses_post( $value );
	}

	/**
	 * Recursively sanitize an array (keys + values).
	 *
	 * @param array $value  Array.
	 * @param bool  $is_seo SEO meta.
	 * @param int   $depth  Depth guard.
	 * @return array
	 */
	private static function sanitize_array( array $value, $is_seo, $depth = 0 ) {
		$out = array();
		if ( $depth > 32 ) {
			return $out;
		}
		foreach ( $value as $k => $v ) {
			$k = is_string( $k ) ? sanitize_text_field( $k ) : $k;
			if ( is_array( $v ) ) {
				$out[ $k ] = self::sanitize_array( $v, $is_seo, $depth + 1 );
			} elseif ( is_string( $v ) ) {
				$out[ $k ] = self::clean_string( $v, $is_seo );
			} elseif ( is_scalar( $v ) || null === $v ) {
				$out[ $k ] = $v;
			}
		}
		return $out;
	}

	/**
	 * Clean a meta key without changing its case or underscores.
	 *
	 * @param string $key Raw key.
	 * @return string
	 */
	public static function clean_key( $key ) {
		$key = sanitize_text_field( $key );
		return strlen( $key ) > 255 ? '' : $key;
	}

	/**
	 * Free the in-memory object cache during long export/import loops WITHOUT wiping the
	 * site's persistent cache (Redis / Memcached). wp_cache_flush() emptied the whole shared
	 * cache after every post, slowing the live site for every visitor during a migration.
	 *
	 * - Cache backend supports runtime flush (core default cache, Redis Object Cache, ...):
	 *   wp_cache_flush_runtime() — memory only.
	 * - No persistent cache: wp_cache_flush() is memory-only anyway (same as before).
	 * - Persistent cache without runtime-flush support: do nothing rather than wipe it;
	 *   wp_suspend_cache_addition( true ) in the export loops already limits growth.
	 *
	 * @return void
	 */
	public static function flush_runtime_cache() {
		if ( function_exists( 'wp_cache_supports' ) && function_exists( 'wp_cache_flush_runtime' ) && wp_cache_supports( 'flush_runtime' ) ) {
			wp_cache_flush_runtime();
			return;
		}
		if ( ! wp_using_ext_object_cache() ) {
			wp_cache_flush();
		}
	}

	/**
	 * Whether a string contains a serialized PHP object (O: / C: tokens).
	 *
	 * @param string $value String.
	 * @return bool
	 */
	private static function contains_serialized_object( $value ) {
		return (bool) preg_match( '/(^|[;{])[OC]:\+?[0-9]+:"/i', $value );
	}
}
