<?php
/**
 * More Tools — plugin ecosystem showcase.
 *
 * Fetches WordPress.org metadata for every plugin in the ecosystem (cached),
 * then renders install-aware cards on each request so status is always live.
 *
 * @package Recommendations
 * @version 3.0.0
 */

// If direct access than exit the file.
defined( 'ABSPATH' ) || exit;

/**
 * Recommendations / More Tools class.
 */
class Recommendations {

	/**
	 * Transient cache key for raw WordPress.org metadata.
	 */
	const CACHE_KEY = 'peiwm_ecosystem_meta_v3';

	/**
	 * Cache duration when every plugin was fetched (10 days).
	 */
	const CACHE_DURATION = 10 * DAY_IN_SECONDS;

	/**
	 * Slug of this plugin (marked "You're here").
	 */
	const CURRENT_SLUG = 'post-export-import-with-media';

	/**
	 * Author profile on WordPress.org.
	 */
	const AUTHOR_PROFILE = 'https://profiles.wordpress.org/wpazleen/';

	/**
	 * Filter categories.
	 *
	 * @return array
	 */
	public static function get_categories() {
		return array(
			'content'    => __( 'Content & SEO', 'post-export-import-with-media' ),
			'commerce'   => __( 'WooCommerce', 'post-export-import-with-media' ),
			'security'   => __( 'Security', 'post-export-import-with-media' ),
			'engagement' => __( 'Engagement', 'post-export-import-with-media' ),
		);
	}

	/**
	 * The ecosystem catalogue, in display order.
	 *
	 * @return array
	 */
	public static function get_plugins_data() {
		return array(
			self::CURRENT_SLUG                         => array(
				'name'     => 'Post Export Import with Media',
				'tagline'  => __( 'Migrate content with real media files', 'post-export-import-with-media' ),
				'desc'     => __( 'Move posts, pages, users, menus, widgets, themes and settings between sites, with every image and attachment carried along. No broken links, no missing thumbnails.', 'post-export-import-with-media' ),
				'category' => 'content',
				'accent'   => '#f97316',
				'benefits' => array(
					__( 'Media-safe export & import', 'post-export-import-with-media' ),
					__( 'Site-to-site transfers', 'post-export-import-with-media' ),
					__( 'Post tools & media audit', 'post-export-import-with-media' ),
				),
			),
			'rankmira'                                 => array(
				'name'     => 'Rankmira',
				'tagline'  => __( 'AI SEO with schema, sitemap & Search Console', 'post-export-import-with-media' ),
				'desc'     => __( 'Live SEO scoring as you write, AI-generated titles and meta descriptions, schema markup, XML sitemaps, redirects and Google Search Console, all in one place.', 'post-export-import-with-media' ),
				'category' => 'content',
				'accent'   => '#10b981',
				'benefits' => array(
					__( 'Live SEO score', 'post-export-import-with-media' ),
					__( 'AI titles & meta', 'post-export-import-with-media' ),
					__( 'Schema, sitemap & redirects', 'post-export-import-with-media' ),
				),
			),
			'postloom-ai-post-generator-and-publisher' => array(
				'name'     => 'Postloom',
				'tagline'  => __( 'AI post generator & autonomous publisher', 'post-export-import-with-media' ),
				'desc'     => __( 'AI writes, illustrates, schedules and publishes your WordPress posts on autopilot, then shares each one to your social media channels.', 'post-export-import-with-media' ),
				'category' => 'content',
				'accent'   => '#8b5cf6',
				'benefits' => array(
					__( 'AI writing & images', 'post-export-import-with-media' ),
					__( 'Scheduled auto-publishing', 'post-export-import-with-media' ),
					__( 'Social media sharing', 'post-export-import-with-media' ),
				),
			),
			'notifier-to-slack'                        => array(
				'name'     => 'Activity Guard',
				'tagline'  => __( 'Security, activity log & store analytics', 'post-export-import-with-media' ),
				'desc'     => __( 'Track every action on your site, get instant alerts about suspicious activity and follow WooCommerce performance from a single dashboard.', 'post-export-import-with-media' ),
				'category' => 'security',
				'accent'   => '#e11d48',
				'benefits' => array(
					__( 'Complete activity log', 'post-export-import-with-media' ),
					__( 'Real-time threat alerts', 'post-export-import-with-media' ),
					__( 'WooCommerce analytics', 'post-export-import-with-media' ),
				),
			),
			'simple-form'                              => array(
				'name'     => 'Simple Forms',
				'tagline'  => __( 'Drag & drop forms, quizzes and polls', 'post-export-import-with-media' ),
				'desc'     => __( 'Build contact forms, surveys, quizzes and polls in minutes, with instant notifications to Telegram, WhatsApp and Mailchimp.', 'post-export-import-with-media' ),
				'category' => 'engagement',
				'accent'   => '#3b82f6',
				'benefits' => array(
					__( 'Visual form builder', 'post-export-import-with-media' ),
					__( 'Quizzes & polls', 'post-export-import-with-media' ),
					__( 'Marketing integrations', 'post-export-import-with-media' ),
				),
			),
			'askany'                                   => array(
				'name'     => 'AskAny',
				'tagline'  => __( 'AI chat assistant for your visitors', 'post-export-import-with-media' ),
				'desc'     => __( 'Answer visitor questions instantly, around the clock, with an AI assistant that boosts engagement and turns more visitors into customers.', 'post-export-import-with-media' ),
				'category' => 'engagement',
				'accent'   => '#06b6d4',
				'benefits' => array(
					__( 'AI-powered answers', 'post-export-import-with-media' ),
					__( '24/7 availability', 'post-export-import-with-media' ),
					__( 'Easy setup', 'post-export-import-with-media' ),
				),
			),
			'shop-explorer'                            => array(
				'name'     => 'Shop Explorer',
				'tagline'  => __( 'Speed booster & bulk tools for WooCommerce', 'post-export-import-with-media' ),
				'desc'     => __( 'Manage thousands of products effortlessly with powerful bulk editing, advanced filters and performance optimizations that keep your store fast.', 'post-export-import-with-media' ),
				'category' => 'commerce',
				'accent'   => '#f59e0b',
				'benefits' => array(
					__( 'Bulk product management', 'post-export-import-with-media' ),
					__( 'Store speed boost', 'post-export-import-with-media' ),
					__( 'Advanced filtering', 'post-export-import-with-media' ),
				),
			),
			'product-display'                          => array(
				'name'     => 'Product Display',
				'tagline'  => __( 'Beautiful product layouts for WooCommerce', 'post-export-import-with-media' ),
				'desc'     => __( 'Showcase products in stunning, customizable layouts that look great on every device and are built to turn browsers into buyers.', 'post-export-import-with-media' ),
				'category' => 'commerce',
				'accent'   => '#ec4899',
				'benefits' => array(
					__( 'Customizable layouts', 'post-export-import-with-media' ),
					__( 'Mobile responsive', 'post-export-import-with-media' ),
					__( 'Conversion focused', 'post-export-import-with-media' ),
				),
			),
		);
	}

	/**
	 * Class constructor.
	 */
	public function __construct() {
		if ( has_action( 'wp_ajax_fetch_recommendations', array( __CLASS__, 'ajax_fetch' ) ) ) {
			return; // Already hooked by another instance.
		}
		add_action( 'wp_ajax_fetch_recommendations', array( __CLASS__, 'ajax_fetch' ) );
	}

	/**
	 * AJAX: return rendered cards.
	 */
	public static function ajax_fetch() {
		if ( ! isset( $_POST['nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['nonce'] ) ), 'peiwm_recommendations_nonce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Security check failed', 'post-export-import-with-media' ) ) );
		}

		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied', 'post-export-import-with-media' ) ) );
		}

		$force = isset( $_POST['force_refresh'] ) && '1' === $_POST['force_refresh'];
		$meta  = self::get_meta( $force );

		$plugins   = self::get_plugins_data();
		$installed = 0;
		$icons     = array();

		ob_start();
		$index = 0;
		foreach ( $plugins as $slug => $info ) {
			$api    = isset( $meta[ $slug ] ) ? $meta[ $slug ] : array();
			$status = self::render_card( $slug, $info, $api, $index++ );
			if ( 'not_installed' !== $status ) {
				++$installed;
			}
			$icons[] = array(
				'slug'    => $slug,
				'name'    => $info['name'],
				'icon'    => self::icon_url( $slug, $api ),
				'accent'  => $info['accent'],
				'current' => self::CURRENT_SLUG === $slug,
			);
		}
		self::render_team_card( count( $plugins ), $index );
		$html = ob_get_clean();

		wp_send_json_success(
			array(
				'html'      => $html,
				'icons'     => $icons,
				'installed' => $installed,
				'total'     => count( $plugins ),
			)
		);
	}

	/**
	 * Raw WordPress.org metadata per slug (cached).
	 *
	 * @param bool $force Bypass cache.
	 * @return array
	 */
	private static function get_meta( $force = false ) {
		if ( ! $force ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';

		$meta   = array();
		$failed = false;

		foreach ( array_keys( self::get_plugins_data() ) as $slug ) {
			$data = plugins_api(
				'plugin_information',
				array(
					'slug'   => $slug,
					'fields' => array(
						'short_description' => false,
						'sections'          => false,
						'icons'             => true,
						'reviews'           => false,
						'versions'          => false,
						'screenshots'       => false,
						'banners'           => false,
						'tags'              => false,
						'contributors'      => false,
					),
				)
			);

			if ( $data && ! is_wp_error( $data ) ) {
				$data          = (array) $data;
				$meta[ $slug ] = array(
					'version'         => isset( $data['version'] ) ? (string) $data['version'] : '',
					'last_updated'    => isset( $data['last_updated'] ) ? (string) $data['last_updated'] : '',
					'requires'        => isset( $data['requires'] ) ? $data['requires'] : false,
					'requires_php'    => isset( $data['requires_php'] ) ? $data['requires_php'] : false,
					'active_installs' => isset( $data['active_installs'] ) ? (int) $data['active_installs'] : 0,
					'rating'          => isset( $data['rating'] ) ? (int) $data['rating'] : 0,
					'num_ratings'     => isset( $data['num_ratings'] ) ? (int) $data['num_ratings'] : 0,
					'icons'           => isset( $data['icons'] ) ? (array) $data['icons'] : array(),
				);
			} else {
				$failed = true;
			}
		}

		// Retry sooner if WordPress.org was unreachable for any plugin.
		set_transient( self::CACHE_KEY, $meta, $failed ? HOUR_IN_SECONDS : self::CACHE_DURATION );

		return $meta;
	}

	/**
	 * Best icon URL for a plugin.
	 *
	 * @param string $slug Slug.
	 * @param array  $api  Metadata.
	 * @return string
	 */
	private static function icon_url( $slug, $api ) {
		$icons = isset( $api['icons'] ) ? $api['icons'] : array();
		foreach ( array( 'svg', '2x', '1x', 'default' ) as $key ) {
			if ( ! empty( $icons[ $key ] ) ) {
				return $icons[ $key ];
			}
		}
		return 'https://s.w.org/plugins/geopattern-icon/' . rawurlencode( $slug ) . '.svg';
	}

	/**
	 * Render one plugin card.
	 *
	 * @param string $slug  Slug.
	 * @param array  $info  Catalogue entry.
	 * @param array  $api   WordPress.org metadata (may be empty).
	 * @param int    $index Position, for staggered entrance.
	 * @return string Install state: active | installed | not_installed.
	 */
	private static function render_card( $slug, $info, $api, $index ) {
		$is_current  = self::CURRENT_SLUG === $slug;
		$categories  = self::get_categories();
		$cat_label   = isset( $categories[ $info['category'] ] ) ? $categories[ $info['category'] ] : '';
		$version     = isset( $api['version'] ) ? $api['version'] : '';
		$details_url = self_admin_url( 'plugin-install.php?tab=plugin-information&plugin=' . rawurlencode( $slug ) . '&TB_iframe=true&width=772&height=600' );

		list( $action_html, $state ) = self::get_action( $slug, $info, $api, $is_current );

		$classes = array( 'plugin-card', 'plugin-card-' . sanitize_html_class( $slug ), 'peiwm-eco-card' );
		if ( $is_current ) {
			$classes[] = 'is-current';
		}
		if ( 'active' === $state ) {
			$classes[] = 'is-active';
		}
		?>
		<article class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>" data-cat="<?php echo esc_attr( $info['category'] ); ?>" style="--accent: <?php echo esc_attr( $info['accent'] ); ?>; --i: <?php echo (int) $index; ?>;">
			<?php if ( $is_current ) : ?>
				<span class="peiwm-eco-ribbon"><?php esc_html_e( "You're here", 'post-export-import-with-media' ); ?></span>
			<?php endif; ?>

			<div class="peiwm-eco-card__head">
				<a href="<?php echo esc_url( $details_url ); ?>" class="thickbox open-plugin-details-modal peiwm-eco-card__icon" aria-label="<?php echo esc_attr( sprintf( /* translators: %s plugin name */ __( 'More information about %s', 'post-export-import-with-media' ), $info['name'] ) ); ?>">
					<img src="<?php echo esc_url( self::icon_url( $slug, $api ) ); ?>" alt="" loading="lazy" width="64" height="64" />
				</a>
				<div class="peiwm-eco-card__pills">
					<span class="peiwm-eco-pill peiwm-eco-pill--cat"><?php echo esc_html( $cat_label ); ?></span>
					<span class="peiwm-eco-pill peiwm-eco-pill--free"><?php esc_html_e( 'Free', 'post-export-import-with-media' ); ?></span>
				</div>
			</div>

			<h3 class="peiwm-eco-card__title">
				<a href="<?php echo esc_url( $details_url ); ?>" class="thickbox open-plugin-details-modal"><?php echo esc_html( $info['name'] ); ?></a>
			</h3>
			<p class="peiwm-eco-card__tagline"><?php echo esc_html( $info['tagline'] ); ?></p>
			<p class="peiwm-eco-card__desc"><?php echo esc_html( $info['desc'] ); ?></p>

			<ul class="peiwm-eco-card__benefits">
				<?php foreach ( $info['benefits'] as $benefit ) : ?>
					<li><?php echo esc_html( $benefit ); ?></li>
				<?php endforeach; ?>
			</ul>

			<div class="peiwm-eco-card__foot">
				<div class="peiwm-eco-card__meta">
					<?php if ( $version ) : ?>
						<span>v<?php echo esc_html( $version ); ?></span>
					<?php endif; ?>
					<?php if ( ! empty( $api['last_updated'] ) && strtotime( $api['last_updated'] ) ) : ?>
						<span>
							<?php
							/* translators: %s human time diff */
							printf( esc_html__( 'Updated %s ago', 'post-export-import-with-media' ), esc_html( human_time_diff( strtotime( $api['last_updated'] ) ) ) );
							?>
						</span>
					<?php endif; ?>
				</div>
				<div class="peiwm-eco-card__actions">
					<?php echo $action_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped in get_action(). ?>
					<a href="<?php echo esc_url( $details_url ); ?>" class="thickbox open-plugin-details-modal peiwm-eco-details" data-title="<?php echo esc_attr( $info['name'] ); ?>"><?php esc_html_e( 'Details', 'post-export-import-with-media' ); ?></a>
				</div>
			</div>
		</article>
		<?php
		return $state;
	}

	/**
	 * Primary action button + install state.
	 *
	 * Keeps WordPress core class names (install-now, activate-now, update-now)
	 * so wp.updates can install in place without leaving the page.
	 *
	 * @param string $slug       Slug.
	 * @param array  $info       Catalogue entry.
	 * @param array  $api        Metadata.
	 * @param bool   $is_current Is this plugin.
	 * @return array [ html, state ]
	 */
	private static function get_action( $slug, $info, $api, $is_current ) {
		if ( $is_current ) {
			return array( '<span class="button peiwm-eco-btn peiwm-eco-btn--here" aria-disabled="true">' . esc_html__( 'In use', 'post-export-import-with-media' ) . '</span>', 'active' );
		}

		require_once ABSPATH . 'wp-admin/includes/plugin-install.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$plugin = array(
			'slug'    => $slug,
			'name'    => $info['name'],
			'version' => isset( $api['version'] ) ? $api['version'] : '',
		);
		$status = install_plugin_install_status( $plugin );
		$name   = $info['name'];

		$compatible = is_php_version_compatible( isset( $api['requires_php'] ) ? $api['requires_php'] : null )
			&& is_wp_version_compatible( isset( $api['requires'] ) ? $api['requires'] : null );

		$file = isset( $status['file'] ) ? $status['file'] : '';

		if ( $file && is_plugin_active( $file ) ) {
			return array( '<span class="button peiwm-eco-btn peiwm-eco-btn--active" aria-disabled="true">' . esc_html__( 'Active', 'post-export-import-with-media' ) . '</span>', 'active' );
		}

		switch ( $status['status'] ) {
			case 'install':
				if ( ! current_user_can( 'install_plugins' ) || empty( $status['url'] ) ) {
					return array( '', 'not_installed' );
				}
				if ( ! $compatible ) {
					return array( '<button type="button" class="button peiwm-eco-btn button-disabled" disabled>' . esc_html__( 'Incompatible', 'post-export-import-with-media' ) . '</button>', 'not_installed' );
				}
				return array(
					sprintf(
						'<a class="install-now button peiwm-eco-btn" data-slug="%1$s" href="%2$s" aria-label="%3$s" data-name="%4$s">%5$s</a>',
						esc_attr( $slug ),
						esc_url( $status['url'] ),
						/* translators: %s plugin name */
						esc_attr( sprintf( __( 'Install %s now', 'post-export-import-with-media' ), $name ) ),
						esc_attr( $name ),
						esc_html__( 'Install Now', 'post-export-import-with-media' )
					),
					'not_installed',
				);

			case 'update_available':
				if ( current_user_can( 'update_plugins' ) && ! empty( $status['url'] ) && $compatible ) {
					return array(
						sprintf(
							'<a class="update-now button peiwm-eco-btn" data-plugin="%1$s" data-slug="%2$s" href="%3$s" data-name="%4$s">%5$s</a>',
							esc_attr( $file ),
							esc_attr( $slug ),
							esc_url( $status['url'] ),
							esc_attr( $name ),
							esc_html__( 'Update Now', 'post-export-import-with-media' )
						),
						'installed',
					);
				}
				// Fall through to activate when update isn't possible.

			default:
				if ( $file && current_user_can( 'activate_plugin', $file ) ) {
					$url = add_query_arg(
						array(
							'_wpnonce' => wp_create_nonce( 'activate-plugin_' . $file ),
							'action'   => 'activate',
							'plugin'   => $file,
						),
						network_admin_url( 'plugins.php' )
					);
					return array(
						sprintf(
							'<a href="%1$s" class="activate-now button peiwm-eco-btn" aria-label="%2$s">%3$s</a>',
							esc_url( $url ),
							/* translators: %s plugin name */
							esc_attr( sprintf( __( 'Activate %s', 'post-export-import-with-media' ), $name ) ),
							esc_html__( 'Activate', 'post-export-import-with-media' )
						),
						'installed',
					);
				}
				return array( '<span class="button peiwm-eco-btn peiwm-eco-btn--active" aria-disabled="true">' . esc_html__( 'Installed', 'post-export-import-with-media' ) . '</span>', 'installed' );
		}
	}

	/**
	 * Closing tile of the 3×3 grid.
	 *
	 * @param int $total Plugin count.
	 * @param int $index Position.
	 */
	private static function render_team_card( $total, $index ) {
		?>
		<article class="peiwm-eco-card peiwm-eco-team" data-cat="all" style="--i: <?php echo (int) $index; ?>;">
			<div class="peiwm-eco-team__glow" aria-hidden="true"></div>
			<span class="peiwm-eco-team__num"><?php echo (int) $total; ?></span>
			<h3 class="peiwm-eco-team__title"><?php esc_html_e( 'Plugins. One team.', 'post-export-import-with-media' ); ?></h3>
			<p class="peiwm-eco-team__text"><?php esc_html_e( 'Built and supported by the same people, designed to work beautifully side by side. Every plugin is free to start on WordPress.org.', 'post-export-import-with-media' ); ?></p>
			<a class="peiwm-eco-team__link" href="<?php echo esc_url( self::AUTHOR_PROFILE ); ?>" target="_blank" rel="noopener noreferrer">
				<?php esc_html_e( 'View all on WordPress.org', 'post-export-import-with-media' ); ?>
				<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
			</a>
		</article>
		<?php
	}

	/**
	 * Clear cache.
	 */
	public static function clear_cache() {
		delete_transient( self::CACHE_KEY );
		delete_transient( 'peiwm_recommendations_data_v2' );
		delete_transient( 'peiwm_recommendations_data' );
	}
}

// Initialize the class.
new Recommendations();
