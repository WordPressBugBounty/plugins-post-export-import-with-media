<?php
/**
 * Encryption of exported password hashes.
 *
 * Exported password hashes are encrypted with a random one-time key (AES-256-GCM). The key is
 * NEVER stored in the export JSON: the admin downloads it as a separate .txt "password key file"
 * and uploads it again on import. The JSON alone therefore cannot be used to attack the hashes.
 *
 * Format of an encrypted value:  peiwm-enc:v1:<base64( iv[12] . tag[16] . ciphertext )>
 * Values without the prefix are legacy plain hashes and keep working exactly as before.
 *
 * The user login is bound as GCM associated data, so an encrypted hash cannot be moved from one
 * user to another inside the file (decryption fails).
 *
 * @package Post_Export_Import_With_Media
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( class_exists( 'PEIWM_Password_Crypto' ) ) {
	return;
}

/**
 * PEIWM_Password_Crypto class.
 */
class PEIWM_Password_Crypto {

	/**
	 * Marker of an encrypted value (versioned so the format can evolve).
	 */
	const PREFIX = 'peiwm-enc:v1:';

	/**
	 * Cipher.
	 */
	const CIPHER = 'aes-256-gcm';

	/**
	 * Resolution statuses returned by resolve().
	 */
	const STATUS_NONE        = 'none';        // No hash in the file.
	const STATUS_PLAIN       = 'plain';       // Legacy un-encrypted hash (old exports).
	const STATUS_DECRYPTED   = 'decrypted';   // Encrypted + correct key.
	const STATUS_MISSING_KEY = 'missing_key'; // Encrypted, no key file uploaded.
	const STATUS_BAD_KEY     = 'bad_key';     // Encrypted, key does not match.
	const STATUS_INVALID     = 'invalid';     // Not a recognised hash.

	/**
	 * Whether this server can encrypt/decrypt (OpenSSL with AES-256-GCM).
	 *
	 * @return bool
	 */
	public static function is_available() {
		static $ok = null;
		if ( null === $ok ) {
			$ok = function_exists( 'openssl_encrypt' ) && function_exists( 'openssl_get_cipher_methods' )
				&& in_array( self::CIPHER, array_map( 'strtolower', openssl_get_cipher_methods() ), true );
		}
		return $ok;
	}

	/**
	 * Whether a value looks like a WordPress password hash (same check the importers used before).
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function is_wp_hash( $value ) {
		return is_string( $value ) && (bool) preg_match( '/^\$(?:P\$|wp\$|2y\$)/', $value );
	}

	/**
	 * Whether a value is an encrypted hash produced by this class.
	 *
	 * @param mixed $value Value.
	 * @return bool
	 */
	public static function is_encrypted( $value ) {
		return is_string( $value ) && 0 === strpos( $value, self::PREFIX );
	}

	/**
	 * New random 256-bit key (binary).
	 *
	 * @return string
	 */
	public static function generate_key() {
		return random_bytes( 32 );
	}

	/**
	 * Read a key from a request value or key-file contents.
	 *
	 * Accepts the whole .txt key file (looks for the "Key:" line) or the bare base64 key.
	 *
	 * @param mixed $text Raw text.
	 * @return string Binary 32-byte key, or '' when no valid key was found.
	 */
	public static function parse_key( $text ) {
		if ( ! is_string( $text ) || '' === trim( $text ) ) {
			return '';
		}
		$candidates = array();
		if ( preg_match( '/^\s*Key:\s*([A-Za-z0-9+\/=]+)\s*$/mi', $text, $m ) ) {
			$candidates[] = $m[1];
		}
		if ( preg_match_all( '/[A-Za-z0-9+\/]{43}=/', $text, $all ) ) {
			$candidates = array_merge( $candidates, $all[0] );
		}
		foreach ( $candidates as $candidate ) {
			$bin = base64_decode( $candidate, true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			if ( false !== $bin && 32 === strlen( $bin ) ) {
				return $bin;
			}
		}
		return '';
	}

	/**
	 * Base64 form of a binary key (what goes into the key file / requests).
	 *
	 * @param string $key Binary key.
	 * @return string
	 */
	public static function key_to_text( $key ) {
		return base64_encode( $key ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Short, non-secret fingerprint of a key (lets the admin match a key file to an export).
	 *
	 * @param string $key Binary key.
	 * @return string
	 */
	public static function fingerprint( $key ) {
		return strtoupper( substr( hash( 'sha256', 'peiwm-key-id|' . $key ), 0, 12 ) );
	}

	/**
	 * Encrypt one password hash.
	 *
	 * @param string $hash  Password hash from wp_users.user_pass.
	 * @param string $key   Binary 32-byte key.
	 * @param string $login User login written next to it in the export (bound as associated data).
	 * @return string|null Encrypted value, or null when it cannot be encrypted (hash is then omitted).
	 */
	public static function encrypt( $hash, $key, $login ) {
		if ( ! self::is_available() || 32 !== strlen( (string) $key ) || ! is_string( $hash ) || '' === $hash ) {
			return null;
		}
		$iv  = random_bytes( 12 );
		$tag = '';
		$ct  = openssl_encrypt( $hash, self::CIPHER, $key, OPENSSL_RAW_DATA, $iv, $tag, self::aad( $login ), 16 );
		if ( false === $ct || 16 !== strlen( $tag ) ) {
			return null;
		}
		return self::PREFIX . base64_encode( $iv . $tag . $ct ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	/**
	 * Decrypt one value.
	 *
	 * @param string $value Encrypted value.
	 * @param string $key   Binary key.
	 * @param string $login User login from the same file entry.
	 * @return string|false Plain hash, or false (wrong key, tampered value, wrong user).
	 */
	public static function decrypt( $value, $key, $login ) {
		if ( ! self::is_available() || ! self::is_encrypted( $value ) || 32 !== strlen( (string) $key ) ) {
			return false;
		}
		$raw = base64_decode( substr( $value, strlen( self::PREFIX ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $raw || strlen( $raw ) < 29 ) {
			return false;
		}
		$plain = openssl_decrypt( substr( $raw, 28 ), self::CIPHER, $key, OPENSSL_RAW_DATA, substr( $raw, 0, 12 ), substr( $raw, 12, 16 ), self::aad( $login ) );
		return ( false !== $plain && self::is_wp_hash( $plain ) ) ? $plain : false;
	}

	/**
	 * Turn the `user_pass_hash` value of an import file into a usable hash.
	 *
	 * @param mixed  $value  Value from the file.
	 * @param string $key    Binary key ('' when no key file was uploaded).
	 * @param string $login  User login from the same entry.
	 * @param string $status Set to one of the STATUS_* constants.
	 * @return string Hash to apply, or '' when none can be applied.
	 */
	public static function resolve( $value, $key, $login, &$status = null ) {
		if ( empty( $value ) || ! is_string( $value ) ) {
			$status = self::STATUS_NONE;
			return '';
		}
		if ( self::is_encrypted( $value ) ) {
			if ( '' === (string) $key ) {
				$status = self::STATUS_MISSING_KEY;
				return '';
			}
			$plain  = self::decrypt( $value, $key, $login );
			$status = false === $plain ? self::STATUS_BAD_KEY : self::STATUS_DECRYPTED;
			return false === $plain ? '' : $plain;
		}
		if ( self::is_wp_hash( $value ) ) {
			$status = self::STATUS_PLAIN;
			return $value;
		}
		$status = self::STATUS_INVALID;
		return '';
	}

	/**
	 * Contents of the downloadable key file.
	 *
	 * @param string $key     Binary key.
	 * @param string $context What was exported (e.g. "Users export").
	 * @return string
	 */
	public static function key_file_contents( $key, $context ) {
		return implode(
			"\n",
			array(
				'PEIWM PASSWORD KEY FILE (v1)',
				'============================',
				'Key: ' . self::key_to_text( $key ),
				'Key ID: ' . self::fingerprint( $key ),
				'For: ' . $context,
				'Created: ' . gmdate( 'Y-m-d H:i:s' ) . ' UTC',
				'Source site: ' . home_url(),
				'',
				'This key decrypts the password hashes in the matching export JSON file.',
				'Upload it together with the JSON on the destination site to keep users\' current passwords.',
				'Without this key, users are still imported but get the "Default password for imported users"',
				'(Post Tools > Settings) or a new secure random password.',
				'',
				'Keep this file separate from the JSON (never send both together).',
				'Delete both files after the import is finished.',
				'',
			)
		);
	}

	/**
	 * Key for a post/page export request, or '' when the admin did not opt in to exporting
	 * author passwords (`export_author_passwords=1` + a valid `password_key`).
	 *
	 * @return string Binary key or ''.
	 */
	public static function request_export_key() {
		static $key = null;
		if ( null === $key ) {
			$key = '';
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- callers verify the nonce first.
			if ( isset( $_POST['export_author_passwords'] ) && '1' === $_POST['export_author_passwords'] && self::is_available() ) {
				// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated by parse_key().
				$key = self::parse_key( isset( $_POST['password_key'] ) ? wp_unslash( $_POST['password_key'] ) : '' );
			}
			// phpcs:enable WordPress.Security.NonceVerification.Missing
		}
		return $key;
	}

	/**
	 * Key uploaded with an import request (password key file), or ''.
	 *
	 * @return string Binary key or ''.
	 */
	public static function request_import_key() {
		static $key = null;
		if ( null === $key ) {
			// phpcs:disable WordPress.Security.NonceVerification.Missing -- callers verify the nonce first.
			// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- validated by parse_key().
			$key = self::parse_key( isset( $_POST['password_key'] ) ? wp_unslash( $_POST['password_key'] ) : '' );
			// phpcs:enable WordPress.Security.NonceVerification.Missing
		}
		return $key;
	}

	/**
	 * Key file text for the current post export request ('' when author passwords are not exported).
	 * Returned in the export responses so the browser can download it once at the end.
	 *
	 * @return string
	 */
	public static function export_key_file_text() {
		$key = self::request_export_key();
		return '' === $key ? '' : self::key_file_contents( $key, 'Posts export (author passwords)' );
	}

	/**
	 * Encrypted password hash of a post author for a post/page export, or null when the admin
	 * did not opt in (then no hash is read at all — one query less per post).
	 *
	 * @param int    $user_id User ID.
	 * @param string $login   Login written next to it in `post_author_data`.
	 * @return string|null
	 */
	public static function export_user_hash( $user_id, $login ) {
		$key = self::request_export_key();
		if ( '' === $key ) {
			return null;
		}
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$hash = $wpdb->get_var( $wpdb->prepare( "SELECT user_pass FROM {$wpdb->users} WHERE ID = %d", absint( $user_id ) ) );
		return $hash ? self::encrypt( $hash, $key, $login ) : null;
	}

	/**
	 * Associated data binding a ciphertext to its user.
	 *
	 * @param string $login User login.
	 * @return string
	 */
	private static function aad( $login ) {
		return 'peiwm-user|' . strtolower( sanitize_user( (string) $login ) );
	}
}
