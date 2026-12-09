<?php
/**
 * Markup of the Post Tools pro features (AI, Undo, broken links, Find & Replace plus,
 * SEO compare, DB cleanup, auto featured images, duplicate winner, SEO bulk editor,
 * migration SEO check, Media ALT Editor AI toolbar).
 *
 * Free: the same UI renders with sample data, a PRO lock and the premium modal on click.
 * Pro:  the UI is live; behaviour lives in pro `assets/js/pro-tools-plus.js`.
 *
 * @package Post_Export_Import_With_Media
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * PEIWM_Post_Tools_Plus_UI class.
 */
class PEIWM_Post_Tools_Plus_UI {

	/**
	 * Inline SVG icon (same stroke style as the rest of the plugin UI).
	 *
	 * @param string $name Icon name.
	 * @param int    $size Size in px.
	 * @return string
	 */
	public static function icon( $name, $size = 16 ) {
		$paths = array(
			'sparkles' => '<path d="M12 3l1.9 5.8L20 10l-6.1 1.2L12 17l-1.9-5.8L4 10l6.1-1.2z"/><path d="M19 15l.7 2.1L22 18l-2.3.9L19 21l-.7-2.1L16 18l2.3-.9z"/>',
			'zap'      => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
			'undo'     => '<path d="M3 7v6h6"/><path d="M21 17a9 9 0 0 0-15-6.7L3 13"/>',
			'link'     => '<path d="M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71"/><path d="M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71"/>',
			'filter'   => '<polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>',
			'database' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
			'image'    => '<rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/>',
			'award'    => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
			'edit'     => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
			'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/>',
			'chart'    => '<line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/>',
			'refresh'  => '<polyline points="23 4 23 10 17 10"/><path d="M20.49 15a9 9 0 1 1-2.12-9.36L23 10"/>',
			'alert'    => '<path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>',
			'check'    => '<polyline points="20 6 9 17 4 12"/>',
			'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
			'key'      => '<path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.78 7.78 5.5 5.5 0 0 1 7.78-7.78zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/>',
			'external' => '<path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/>',
			'upload'   => '<path d="M12 3v12M7 8l5-5 5 5"/><path d="M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2"/>',
		);
		return '<svg class="peiwm-px-icon" viewBox="0 0 24 24" width="' . (int) $size . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align: -3px; flex-shrink: 0;">' . ( $paths[ $name ] ?? '' ) . '</svg>';
	}

	/**
	 * Echo an icon (static markup only).
	 *
	 * @param string $name Icon name.
	 * @param int    $size Size.
	 * @return void
	 */
	private static function i( $name, $size = 16 ) {
		echo self::icon( $name, $size ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
	}

	/**
	 * Section header.
	 *
	 * @param string $title Title.
	 * @param string $desc  Description.
	 * @param string $icon   Icon name.
	 * @param bool   $is_pro Pro active (the PRO badge is shown only in the free version).
	 * @return void
	 */
	private static function head( $title, $desc, $icon, $is_pro = false ) {
		?>
		<div class="panel-head">
			<div class="panel-title">
				<div class="panel-icon posts" style="background: rgba(99, 102, 241, 0.1); color: #4f46e5;"><?php self::i( $icon, 22 ); ?></div>
				<div>
					<h3 style="margin: 0; font-size: 17px; font-weight: 600; color: #1e293b; display: flex; align-items: center; gap: 8px;">
						<?php echo esc_html( $title ); ?>
						<?php if ( ! $is_pro ) : ?>
							<span style="font-size: 10.5px; font-weight: 700; padding: 2px 7px; border-radius: 10px; background: linear-gradient(135deg,#6366f1,#8b5cf6); color: #fff;">PRO</span>
						<?php endif; ?>
					</h3>
					<span style="font-size: 13px; color: #64748b;"><?php echo esc_html( $desc ); ?></span>
				</div>
			</div>
		</div>
		<?php
	}

	/**
	 * Open the body wrapper (locked overlay for free).
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	private static function body_open( $is_pro ) {
		echo '<div class="peiwm-px-body ' . ( $is_pro ? '' : 'peiwm-locked-section' ) . '" style="position: relative; padding: 20px 24px;">';
		if ( ! $is_pro ) {
			echo '<button type="button" class="peiwm-pro-upgrade-overlay peiwm-open-premium-modal"><span class="peiwm-pro-upgrade-badge">' . self::icon( 'lock', 12 ) . ' ' . esc_html__( 'PRO', 'post-export-import-with-media' ) . '</span></button>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG.
		}
	}

	/**
	 * Button classes (locked for free).
	 *
	 * @param bool   $is_pro Pro active.
	 * @param string $base   Base classes.
	 * @return string
	 */
	private static function btn( $is_pro, $base = 'btn btn-primary' ) {
		return $base . ' peiwm-px-btn' . ( $is_pro ? '' : ' peiwm-locked-btn peiwm-open-premium-modal' );
	}

	/**
	 * Public post types (no attachments).
	 *
	 * @return array name => label
	 */
	private static function post_types() {
		$out = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $name => $obj ) {
			if ( 'attachment' !== $name ) {
				$out[ $name ] = $obj->labels->name;
			}
		}
		return $out;
	}

	/**
	 * Render one section inside an existing tab.
	 *
	 * @param string $section Section key.
	 * @param bool   $is_pro  Pro active.
	 * @return void
	 */
	public static function render( $section, $is_pro ) {
		$method = 'section_' . str_replace( '-', '_', $section );
		if ( method_exists( __CLASS__, $method ) ) {
			echo '<div class="peiwm-section peiwm-px-section" id="peiwm-px-section-' . esc_attr( $section ) . '" style="margin-bottom: 24px;">';
			self::$method( (bool) $is_pro );
			echo '</div>';
		}
	}

	// =========================================================================
	// NEW TABS
	// =========================================================================

	/**
	 * Tab buttons for AI and Undo History.
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	public static function tab_buttons( $is_pro ) {
		$lock = $is_pro ? '' : '<span class="peiwm-pro-lock">' . self::icon( 'lock', 10 ) . 'PRO</span>';
		?>
		<button type="button" class="peiwm-pt-tab-btn" data-tab="ai">
			<?php echo str_replace( 'class="peiwm-px-icon"', 'class="peiwm-pt-tab-icon"', self::icon( 'sparkles' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			<?php echo esc_html__( 'AI', 'post-export-import-with-media' ); ?>
			<?php echo $lock; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?>
		</button>
		<button type="button" class="peiwm-pt-tab-btn" data-tab="undo-history">
			<?php echo str_replace( 'class="peiwm-px-icon"', 'class="peiwm-pt-tab-icon"', self::icon( 'undo' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
			<?php echo esc_html__( 'Undo History', 'post-export-import-with-media' ); ?>
			<?php echo $lock; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static markup. ?>
		</button>
		<?php
	}

	/**
	 * New tab panes (AI, Undo History).
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	public static function tab_panes( $is_pro ) {
		echo '<div class="peiwm-pt-tab-pane" id="peiwm-pane-ai" style="display: none;"><div class="peiwm-section" style="margin-bottom: 24px;">';
		self::pane_ai( (bool) $is_pro );
		echo '</div></div>';
		echo '<div class="peiwm-pt-tab-pane" id="peiwm-pane-undo-history" style="display: none;"><div class="peiwm-section" style="margin-bottom: 24px;">';
		self::pane_undo( (bool) $is_pro );
		echo '</div></div>';
	}

	/**
	 * AI connection pane.
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	private static function pane_ai( $is_pro ) {
		$providers = array(
			'openai'     => 'OpenAI',
			'anthropic'  => 'Anthropic Claude',
			'gemini'     => 'Google Gemini',
			'openrouter' => 'OpenRouter',
			'mistral'    => 'Mistral AI',
			'groq'       => 'Groq',
			'deepseek'   => 'DeepSeek',
			'xai'        => 'xAI Grok',
			'ollama'     => 'Ollama (local)',
			'lmstudio'   => 'LM Studio (local)',
			'custom'     => 'Custom (OpenAI-compatible)',
		);
		self::head( __( 'AI Connection', 'post-export-import-with-media' ), __( 'Connect your own AI provider once — used by Media ALT Editor (titles & ALT text) and SEO Analysis (titles & descriptions).', 'post-export-import-with-media' ), 'sparkles', $is_pro );
		self::body_open( $is_pro );
		$field = 'padding: 7px 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 13px; background: #fff; width: 100%; box-sizing: border-box;';
		$label = 'display:block; font-size: 12.5px; font-weight: 600; color: #334155; margin-bottom: 5px;';
		$hint  = 'font-size: 12px; color: #64748b; margin-top: 4px;';
		?>
		<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 16px 20px; max-width: 980px;">
			<div>
				<label for="peiwm-px-ai-provider" style="<?php echo esc_attr( $label ); ?>"><?php echo esc_html__( 'Provider', 'post-export-import-with-media' ); ?></label>
				<select id="peiwm-px-ai-provider" style="<?php echo esc_attr( $field ); ?>">
					<?php foreach ( $providers as $id => $name ) : ?>
						<option value="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $name ); ?></option>
					<?php endforeach; ?>
				</select>
				<a id="peiwm-px-ai-keylink" href="https://platform.openai.com/api-keys" target="_blank" rel="noopener" style="font-size: 12px; display: inline-flex; align-items: center; gap: 4px; margin-top: 4px;"><?php echo esc_html__( 'Get an API key', 'post-export-import-with-media' ); ?> <?php self::i( 'external', 12 ); ?></a>
			</div>
			<div id="peiwm-px-ai-key-wrap">
				<label for="peiwm-px-ai-key" style="<?php echo esc_attr( $label ); ?>"><?php echo esc_html__( 'API key', 'post-export-import-with-media' ); ?></label>
				<input type="password" id="peiwm-px-ai-key" autocomplete="off" placeholder="<?php echo esc_attr__( 'Paste your API key', 'post-export-import-with-media' ); ?>" style="<?php echo esc_attr( $field ); ?>">
				<div style="<?php echo esc_attr( $hint ); ?>">
					<span id="peiwm-px-ai-key-saved"><?php echo $is_pro ? '' : esc_html__( 'Saved: ••••••••7f3a', 'post-export-import-with-media' ); ?></span>
					<a href="#" id="peiwm-px-ai-key-remove" style="margin-left: 8px; display: none;"><?php echo esc_html__( 'Remove', 'post-export-import-with-media' ); ?></a>
				</div>
			</div>
			<div id="peiwm-px-ai-base-wrap" style="display: none;">
				<label for="peiwm-px-ai-base" style="<?php echo esc_attr( $label ); ?>"><?php echo esc_html__( 'API base URL', 'post-export-import-with-media' ); ?></label>
				<input type="url" id="peiwm-px-ai-base" placeholder="http://localhost:11434/v1" style="<?php echo esc_attr( $field ); ?>">
			</div>
			<div>
				<label for="peiwm-px-ai-model-select" style="<?php echo esc_attr( $label ); ?>"><?php echo esc_html__( 'Model', 'post-export-import-with-media' ); ?></label>
				<div style="display: flex; gap: 6px;">
					<select id="peiwm-px-ai-model-select" class="peiwm-px-model-select" data-target="#peiwm-px-ai-model" style="<?php echo esc_attr( $field ); ?>">
						<?php if ( ! $is_pro ) : ?>
							<option>gpt-6-luna — vision</option><option>gpt-6.2-astra — vision</option><option>gpt-6.1-terra — vision</option>
						<?php endif; ?>
					</select>
					<button type="button" id="peiwm-px-ai-load-models" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" title="<?php echo esc_attr__( 'Reload the model list from your provider', 'post-export-import-with-media' ); ?>" style="padding: 6px 10px;"><?php self::i( 'refresh', 15 ); ?></button>
				</div>
				<input type="text" id="peiwm-px-ai-model" placeholder="<?php echo esc_attr__( 'Enter the model ID, e.g. gpt-6-luna', 'post-export-import-with-media' ); ?>" style="<?php echo esc_attr( $field ); ?> margin-top: 6px; display: none;">
				<div id="peiwm-px-ai-model-hint" style="<?php echo esc_attr( $hint ); ?>"><?php echo esc_html__( 'Choose from the list, or pick "Other model…" to add one.', 'post-export-import-with-media' ); ?></div>
				<div class="peiwm-px-add-model">
					<label for="peiwm-px-ai-add-model" style="<?php echo esc_attr( $label ); ?> margin-top: 10px;"><?php echo esc_html__( 'Add a model', 'post-export-import-with-media' ); ?></label>
					<div style="display: flex; gap: 6px;">
						<input type="text" id="peiwm-px-ai-add-model" maxlength="128" autocomplete="off" spellcheck="false" placeholder="<?php echo esc_attr__( 'New model ID, e.g. gpt-6.2-astra', 'post-export-import-with-media' ); ?>" style="<?php echo esc_attr( $field ); ?>"<?php echo $is_pro ? '' : ' disabled'; ?>>
						<button type="button" id="peiwm-px-ai-add-model-btn" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" style="white-space: nowrap;"><?php echo esc_html__( 'Add', 'post-export-import-with-media' ); ?></button>
					</div>
					<div style="<?php echo esc_attr( $hint ); ?>"><?php echo esc_html__( 'A new model came out? Type its ID exactly as your provider lists it. It is saved for this provider and added to both model lists.', 'post-export-import-with-media' ); ?></div>
					<div id="peiwm-px-ai-custom-list" class="peiwm-px-model-chips" style="display: none;"></div>
				</div>
				<style>
					.peiwm-px-model-chips { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
					.peiwm-px-model-chip { display: inline-flex; align-items: center; gap: 4px; padding: 3px 4px 3px 10px; border: 1px solid #cbd5e1; border-radius: 999px; background: #f8fafc; font-size: 12px; color: #1e293b; font-family: ui-monospace, SFMono-Regular, Menlo, Consolas, monospace; }
					.peiwm-px-model-chip-x { border: 0; background: transparent; color: #64748b; cursor: pointer; font-size: 15px; line-height: 1; padding: 0 5px; border-radius: 50%; }
					.peiwm-px-model-chip-x:hover, .peiwm-px-model-chip-x:focus { color: #b91c1c; background: #fee2e2; }
				</style>
			</div>
			<div>
				<label for="peiwm-px-ai-vision-select" style="<?php echo esc_attr( $label ); ?>"><?php echo esc_html__( 'Model for images (ALT text)', 'post-export-import-with-media' ); ?></label>
				<select id="peiwm-px-ai-vision-select" class="peiwm-px-model-select" data-target="#peiwm-px-ai-vision-model" data-empty="1" style="<?php echo esc_attr( $field ); ?>">
					<?php if ( ! $is_pro ) : ?>
						<option><?php echo esc_html__( 'Same as Model', 'post-export-import-with-media' ); ?></option>
					<?php endif; ?>
				</select>
				<input type="text" id="peiwm-px-ai-vision-model" placeholder="<?php echo esc_attr__( 'Enter a model ID that can read images', 'post-export-import-with-media' ); ?>" style="<?php echo esc_attr( $field ); ?> margin-top: 6px; display: none;">
				<div style="<?php echo esc_attr( $hint ); ?>"><?php echo esc_html__( 'Models marked "vision" can read images.', 'post-export-import-with-media' ); ?></div>
			</div>
			<div>
				<label for="peiwm-px-ai-limit" style="<?php echo esc_attr( $label ); ?>"><?php echo esc_html__( 'Daily request limit', 'post-export-import-with-media' ); ?></label>
				<input type="number" id="peiwm-px-ai-limit" min="0" max="100000" value="500" style="<?php echo esc_attr( $field ); ?>">
				<div style="<?php echo esc_attr( $hint ); ?>"><?php echo esc_html__( 'Protects your AI bill. 0 = no limit.', 'post-export-import-with-media' ); ?> <span id="peiwm-px-ai-usage"></span></div>
			</div>
			<div>
				<label for="peiwm-px-ai-max-tokens" style="<?php echo esc_attr( $label ); ?>"><?php echo esc_html__( 'Max tokens per request', 'post-export-import-with-media' ); ?></label>
				<input type="number" id="peiwm-px-ai-max-tokens" min="100" max="8000" value="800" style="<?php echo esc_attr( $field ); ?>">
			</div>
			<div>
				<label for="peiwm-px-ai-language" style="<?php echo esc_attr( $label ); ?>"><?php echo esc_html__( 'Output language', 'post-export-import-with-media' ); ?></label>
				<input type="text" id="peiwm-px-ai-language" placeholder="<?php echo esc_attr( sprintf( /* translators: %s: locale */ __( 'Site language (%s)', 'post-export-import-with-media' ), get_locale() ) ); ?>" style="<?php echo esc_attr( $field ); ?>">
			</div>
		</div>

		<div style="display: flex; gap: 10px; margin-top: 18px; flex-wrap: wrap; align-items: center;">
			<button type="button" id="peiwm-px-ai-save" class="<?php echo esc_attr( self::btn( $is_pro ) ); ?>"><?php echo esc_html__( 'Save settings', 'post-export-import-with-media' ); ?></button>
			<button type="button" id="peiwm-px-ai-test" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>"><?php echo esc_html__( 'Test connection', 'post-export-import-with-media' ); ?></button>
			<span id="peiwm-px-ai-status" style="font-size: 13px;"><?php echo $is_pro ? '' : '<span style="color:#047857;font-weight:600;">' . self::icon( 'check', 14 ) . ' ' . esc_html__( 'Connected to gpt-4.1-mini in 640 ms', 'post-export-import-with-media' ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG + escaped text. ?></span>
		</div>
		<div id="peiwm-px-ai-result" style="display: none; margin-top: 12px; padding: 10px 12px; border-radius: 6px; font-size: 13px;"></div>

		<div style="margin-top: 20px; padding: 12px 14px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; font-size: 12.5px; color: #475569; line-height: 1.7;">
			<strong><?php echo esc_html__( 'Where AI is used', 'post-export-import-with-media' ); ?></strong><br>
			<?php self::i( 'image', 14 ); ?> <?php echo esc_html__( 'Media ALT Editor — suggest or auto-fix image ALT text and file-name titles (uses the image itself).', 'post-export-import-with-media' ); ?><br>
			<?php self::i( 'edit', 14 ); ?> <?php echo esc_html__( 'SEO Analysis → Bulk SEO Meta Editor — generate SEO titles and meta descriptions.', 'post-export-import-with-media' ); ?><br>
			<?php self::i( 'lock', 14 ); ?> <?php echo esc_html__( 'Your API key is stored encrypted and never shown again. Content and images are sent to the provider you choose.', 'post-export-import-with-media' ); ?>
		</div>
		</div>
		<?php
	}

	/**
	 * Undo History pane.
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	private static function pane_undo( $is_pro ) {
		self::head( __( 'Undo History', 'post-export-import-with-media' ), __( 'Every bulk change made with Post Tools (Find & Replace, fixes, AI, trash, SEO edits) can be rolled back here for 30 days.', 'post-export-import-with-media' ), 'undo', $is_pro );
		self::body_open( $is_pro );
		$undo_btn = '<button type="button" class="btn btn-secondary peiwm-locked-btn peiwm-open-premium-modal" style="font-size:12px;padding:4px 10px;">' . self::icon( 'undo', 13 ) . ' ' . esc_html__( 'Undo', 'post-export-import-with-media' ) . '</button>';
		?>
		<div style="display: flex; justify-content: flex-end; margin-bottom: 12px;">
			<button type="button" id="peiwm-px-undo-refresh" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" style="font-size: 12.5px; padding: 6px 14px;"><?php self::i( 'refresh', 14 ); ?> <?php echo esc_html__( 'Refresh', 'post-export-import-with-media' ); ?></button>
		</div>
		<div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 8px;">
			<table class="widefat striped peiwm-table" style="margin: 0;">
				<thead><tr>
					<th><?php echo esc_html__( 'When', 'post-export-import-with-media' ); ?></th>
					<th><?php echo esc_html__( 'Action', 'post-export-import-with-media' ); ?></th>
					<th><?php echo esc_html__( 'Items', 'post-export-import-with-media' ); ?></th>
					<th><?php echo esc_html__( 'By', 'post-export-import-with-media' ); ?></th>
					<th style="width: 120px;"></th>
				</tr></thead>
				<tbody id="peiwm-px-undo-tbody">
					<?php if ( ! $is_pro ) : ?>
						<tr><td>2 min ago</td><td>Find &amp; Replace: "http://old.site" → "https://new.site"</td><td>184</td><td>admin</td><td><?php echo $undo_btn; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
						<tr><td>1 hour ago</td><td>AI: fill missing ALT text</td><td>312</td><td>admin</td><td><?php echo $undo_btn; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
						<tr><td>Yesterday</td><td>Duplicates: trashed redundant posts</td><td>27</td><td>editor</td><td><span style="color:#64748b;font-size:12px;"><?php echo esc_html__( 'Undone', 'post-export-import-with-media' ); ?></span></td></tr>
					<?php else : ?>
						<tr><td colspan="5" style="text-align:center;padding:20px;color:#64748b;"><?php echo esc_html__( 'Loading…', 'post-export-import-with-media' ); ?></td></tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<p style="font-size: 12px; color: #64748b; margin: 10px 0 0;"><?php echo esc_html__( 'Undo restores the posts exactly as they were before that action. Database cleanup and permanent deletes cannot be undone.', 'post-export-import-with-media' ); ?></p>
		</div>
		<?php
	}

	// =========================================================================
	// SECTIONS IN EXISTING TABS
	// =========================================================================

	/**
	 * Internal Links: broken link finder.
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	private static function section_broken_links( $is_pro ) {
		self::head( __( 'Broken Internal Link Finder', 'post-export-import-with-media' ), __( 'Find links to deleted, trashed, unpublished or renamed posts and missing files — and fix them with a suggested replacement.', 'post-export-import-with-media' ), 'link', $is_pro );
		self::body_open( $is_pro );
		?>
		<div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap; margin-bottom: 14px; padding: 12px 16px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px;">
			<span style="font-size: 13px; font-weight: 600; color: #334155;"><?php echo esc_html__( 'Scan:', 'post-export-import-with-media' ); ?></span>
			<?php foreach ( self::post_types() as $name => $label ) : ?>
				<label style="font-size: 13px;"><input type="checkbox" class="peiwm-px-bl-type" value="<?php echo esc_attr( $name ); ?>" <?php checked( in_array( $name, array( 'post', 'page' ), true ) ); ?>> <?php echo esc_html( $label ); ?></label>
			<?php endforeach; ?>
			<button type="button" id="peiwm-px-bl-scan" class="<?php echo esc_attr( self::btn( $is_pro ) ); ?>" style="margin-left: auto;"><?php echo esc_html__( 'Find Broken Links', 'post-export-import-with-media' ); ?></button>
		</div>
		<div id="peiwm-px-bl-progress" style="display: none; font-size: 13px; color: #334155; margin-bottom: 10px;"></div>
		<div id="peiwm-px-bl-results" style="<?php echo $is_pro ? 'display: none;' : ''; ?>">
			<div style="display: flex; gap: 8px; margin-bottom: 10px; align-items: center; flex-wrap: wrap;">
				<strong id="peiwm-px-bl-count" style="font-size: 13px;"><?php echo $is_pro ? '' : esc_html__( '3 broken links in 2 posts', 'post-export-import-with-media' ); ?></strong>
				<button type="button" id="peiwm-px-bl-fix" class="<?php echo esc_attr( self::btn( $is_pro ) ); ?>" style="margin-left: auto; font-size: 12.5px; padding: 6px 14px;"><?php echo esc_html__( 'Fix selected', 'post-export-import-with-media' ); ?></button>
			</div>
			<div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 8px;">
				<table class="widefat striped peiwm-table" style="margin: 0;">
					<thead><tr>
						<th style="width: 28px;"><input type="checkbox" id="peiwm-px-bl-all" checked></th>
						<th><?php echo esc_html__( 'Post', 'post-export-import-with-media' ); ?></th>
						<th><?php echo esc_html__( 'Broken link', 'post-export-import-with-media' ); ?></th>
						<th><?php echo esc_html__( 'Problem', 'post-export-import-with-media' ); ?></th>
						<th style="min-width: 260px;"><?php echo esc_html__( 'Replace with (empty = remove link, keep text)', 'post-export-import-with-media' ); ?></th>
					</tr></thead>
					<tbody id="peiwm-px-bl-tbody">
						<?php if ( ! $is_pro ) : ?>
							<tr><td><input type="checkbox" checked disabled></td><td>How to brew coffee</td><td><code>/coffee-guide-2021/</code></td><td>Renamed</td><td><input type="text" value="https://example.com/coffee-guide/" style="width:100%;" disabled></td></tr>
							<tr><td><input type="checkbox" checked disabled></td><td>How to brew coffee</td><td><code>/old-grinder-review/</code></td><td>In trash</td><td><input type="text" value="" placeholder="(remove link, keep text)" style="width:100%;" disabled></td></tr>
							<tr><td><input type="checkbox" checked disabled></td><td>Best beans 2024</td><td><code>/wp-content/uploads/2019/beans.pdf</code></td><td>Missing file</td><td><input type="text" value="" style="width:100%;" disabled></td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		</div>
		<?php
	}

	/**
	 * Find & Replace: filters, custom post types, saved rule sets.
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	private static function section_fr_plus( $is_pro ) {
		self::head( __( 'Advanced Filters & Saved Rule Sets', 'post-export-import-with-media' ), __( 'Narrow the replacement to exactly the posts you mean, include custom post types, and save multi-rule sets you can run again. Page-builder data (Elementor JSON) is replaced safely.', 'post-export-import-with-media' ), 'filter', $is_pro );
		self::body_open( $is_pro );
		$field = 'padding: 6px 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 13px; background: #fff;';
		$extra = array_diff_key( self::post_types(), array( 'post' => 1, 'page' => 1 ) );
		?>
		<div style="display: flex; flex-wrap: wrap; gap: 12px 16px; align-items: flex-end; margin-bottom: 14px;">
			<label style="font-size: 12.5px; font-weight: 600;"><?php echo esc_html__( 'Category', 'post-export-import-with-media' ); ?><br>
				<?php
				wp_dropdown_categories(
					array(
						'id'              => 'peiwm-px-fr-category',
						'name'            => 'peiwm_px_fr_category',
						'show_option_all' => __( 'Any', 'post-export-import-with-media' ),
						'hide_empty'      => false,
						'hierarchical'    => true,
					)
				);
				?>
			</label>
			<label style="font-size: 12.5px; font-weight: 600;"><?php echo esc_html__( 'Tag', 'post-export-import-with-media' ); ?><br>
				<select id="peiwm-px-fr-tag" style="<?php echo esc_attr( $field ); ?>">
					<option value="0"><?php echo esc_html__( 'Any', 'post-export-import-with-media' ); ?></option>
					<?php foreach ( get_tags( array( 'hide_empty' => false, 'number' => 300 ) ) as $tag ) : ?>
						<option value="<?php echo esc_attr( $tag->term_id ); ?>"><?php echo esc_html( $tag->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label style="font-size: 12.5px; font-weight: 600;"><?php echo esc_html__( 'Author', 'post-export-import-with-media' ); ?><br>
				<select id="peiwm-px-fr-author" style="<?php echo esc_attr( $field ); ?>">
					<option value="0"><?php echo esc_html__( 'Any', 'post-export-import-with-media' ); ?></option>
					<?php foreach ( get_users( array( 'capability' => array( 'edit_posts' ), 'fields' => array( 'ID', 'display_name' ), 'number' => 200 ) ) as $u ) : ?>
						<option value="<?php echo esc_attr( $u->ID ); ?>"><?php echo esc_html( $u->display_name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
			<label style="font-size: 12.5px; font-weight: 600;"><?php echo esc_html__( 'Status', 'post-export-import-with-media' ); ?><br>
				<select id="peiwm-px-fr-status" style="<?php echo esc_attr( $field ); ?>">
					<option value=""><?php echo esc_html__( 'Any', 'post-export-import-with-media' ); ?></option>
					<option value="publish"><?php echo esc_html__( 'Published', 'post-export-import-with-media' ); ?></option>
					<option value="draft"><?php echo esc_html__( 'Draft', 'post-export-import-with-media' ); ?></option>
					<option value="pending"><?php echo esc_html__( 'Pending', 'post-export-import-with-media' ); ?></option>
					<option value="private"><?php echo esc_html__( 'Private', 'post-export-import-with-media' ); ?></option>
					<option value="future"><?php echo esc_html__( 'Scheduled', 'post-export-import-with-media' ); ?></option>
				</select>
			</label>
			<label style="font-size: 12.5px; font-weight: 600;"><?php echo esc_html__( 'From', 'post-export-import-with-media' ); ?><br><input type="date" id="peiwm-px-fr-from" style="<?php echo esc_attr( $field ); ?>"></label>
			<label style="font-size: 12.5px; font-weight: 600;"><?php echo esc_html__( 'To', 'post-export-import-with-media' ); ?><br><input type="date" id="peiwm-px-fr-to" style="<?php echo esc_attr( $field ); ?>"></label>
			<label style="font-size: 12.5px; font-weight: 600;"><?php echo esc_html__( 'Only these meta keys', 'post-export-import-with-media' ); ?><br><input type="text" id="peiwm-px-fr-meta-keys" placeholder="_elementor_data, my_field" style="<?php echo esc_attr( $field ); ?> min-width: 200px;"></label>
		</div>
		<?php if ( $extra ) : ?>
			<div style="font-size: 13px; margin-bottom: 14px; display: flex; gap: 14px; flex-wrap: wrap; align-items: center;">
				<strong style="font-size: 12.5px;"><?php echo esc_html__( 'Also include:', 'post-export-import-with-media' ); ?></strong>
				<?php foreach ( $extra as $name => $label ) : ?>
					<label><input type="checkbox" class="<?php echo $is_pro ? 'peiwm-fr-type' : ''; ?>" value="<?php echo esc_attr( $name ); ?>" <?php disabled( ! $is_pro ); ?>> <?php echo esc_html( $label ); ?></label>
				<?php endforeach; ?>
			</div>
		<?php endif; ?>

		<div style="border-top: 1px solid #e2e8f0; padding-top: 14px;">
			<strong style="font-size: 13px;"><?php echo esc_html__( 'Saved rule sets', 'post-export-import-with-media' ); ?></strong>
			<div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center; margin: 8px 0;">
				<select id="peiwm-px-fr-set" style="<?php echo esc_attr( $field ); ?> min-width: 200px;"><option value=""><?php echo $is_pro ? esc_html__( '— New rule set —', 'post-export-import-with-media' ) : 'Domain move (3 rules)'; ?></option></select>
				<input type="text" id="peiwm-px-fr-set-name" placeholder="<?php echo esc_attr__( 'Rule set name', 'post-export-import-with-media' ); ?>" style="<?php echo esc_attr( $field ); ?>">
				<button type="button" id="peiwm-px-fr-set-save" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" style="font-size: 12.5px; padding: 6px 12px;"><?php echo esc_html__( 'Save set', 'post-export-import-with-media' ); ?></button>
				<button type="button" id="peiwm-px-fr-set-delete" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" style="font-size: 12.5px; padding: 6px 12px;"><?php echo esc_html__( 'Delete', 'post-export-import-with-media' ); ?></button>
				<button type="button" id="peiwm-px-fr-set-run" class="<?php echo esc_attr( self::btn( $is_pro ) ); ?>" style="font-size: 12.5px; padding: 6px 14px;"><?php echo esc_html__( 'Run all rules', 'post-export-import-with-media' ); ?></button>
			</div>
			<textarea id="peiwm-px-fr-rules" rows="4" placeholder="<?php echo esc_attr__( "One rule per line:  find => replace\nhttp://old-site.com => https://new-site.com\nOld Brand => New Brand", 'post-export-import-with-media' ); ?>" style="width: 100%; max-width: 760px; font-family: monospace; font-size: 12.5px; border: 1px solid #cbd5e1; border-radius: 6px; padding: 8px;"><?php echo $is_pro ? '' : "http://old-site.com => https://new-site.com\nOld Brand => New Brand\n© 2023 => © 2024"; ?></textarea>
			<p style="font-size: 12px; color: #64748b; margin: 6px 0 0;"><?php echo esc_html__( 'Rules use the fields, post types, filters and options selected above. Each rule runs as its own undoable step.', 'post-export-import-with-media' ); ?></p>
			<div id="peiwm-px-fr-set-log" style="display: none; margin-top: 10px; font-size: 12.5px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; padding: 10px;"></div>
		</div>
		</div>
		<?php
	}

	/**
	 * Compare Posts: SEO comparison block INSIDE the comparison results (shown after "Compare").
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	public static function compare_seo_block( $is_pro ) {
		?>
		<div id="peiwm-px-seo-compare" style="border: 1px solid #e2e8f0; border-radius: 8px; overflow: hidden; background: #fff; margin-top: 24px;">
			<div style="background: #f1f5f9; padding: 12px 18px; font-weight: 700; font-size: 14px; color: #1e293b; border-bottom: 1px solid #e2e8f0; display: flex; align-items: center; gap: 8px;">
				<?php self::i( 'chart', 16 ); ?>
				<span><?php echo esc_html__( 'SEO Comparison', 'post-export-import-with-media' ); ?></span>
				<?php if ( ! $is_pro ) : ?>
					<span style="font-size: 10.5px; font-weight: 700; padding: 2px 7px; border-radius: 10px; background: linear-gradient(135deg,#6366f1,#8b5cf6); color: #fff;">PRO</span>
				<?php endif; ?>
			</div>
			<div class="<?php echo ! $is_pro ? 'peiwm-locked-section' : ''; ?>" style="position: relative; padding: 0; min-height: 80px;">
				<?php if ( ! $is_pro ) : ?>
					<button type="button" class="peiwm-pro-upgrade-overlay peiwm-open-premium-modal"><span class="peiwm-pro-upgrade-badge"><?php self::i( 'lock', 12 ); ?> <?php echo esc_html__( 'PRO', 'post-export-import-with-media' ); ?></span></button>
				<?php endif; ?>
				<table class="widefat striped peiwm-table" style="margin: 0; border: none;">
					<thead><tr><th style="width: 28%;"><?php echo esc_html__( 'Factor', 'post-export-import-with-media' ); ?></th><th id="peiwm-px-sc-a"><?php echo esc_html__( 'Post A', 'post-export-import-with-media' ); ?></th><th id="peiwm-px-sc-b"><?php echo esc_html__( 'Post B', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'Difference', 'post-export-import-with-media' ); ?></th></tr></thead>
					<tbody id="peiwm-px-seo-compare-tbody">
						<?php if ( ! $is_pro ) : ?>
							<tr><td>Overall SEO Score</td><td>62 / 100</td><td>84 / 100</td><td style="color:#047857;">+22 pts</td></tr>
							<tr><td>Focus Keyword</td><td>coffee</td><td>coffee brewing</td><td>Different</td></tr>
							<tr><td>Word Count</td><td>480 words</td><td>1,240 words</td><td style="color:#047857;">+760 words</td></tr>
							<tr><td>Images with ALT</td><td>2 / 5</td><td>5 / 5</td><td style="color:#047857;">Fixed missing</td></tr>
						<?php else : ?>
							<tr><td colspan="4" style="color:#64748b; font-size: 13px; padding: 14px 18px;"><?php echo esc_html__( 'Loading SEO comparison…', 'post-export-import-with-media' ); ?></td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		<?php
	}

	/**
	 * Health & Cleanup: database cleanup.
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	private static function section_db_cleanup( $is_pro ) {
		self::head( __( 'Database Cleanup', 'post-export-import-with-media' ), __( 'Remove old revisions, auto-drafts, old trash, orphaned meta and expired transients — a smaller, faster database.', 'post-export-import-with-media' ), 'database', $is_pro );
		self::body_open( $is_pro );
		$field = 'padding: 5px 8px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 13px; width: 70px;';
		$items = array(
			'revisions'   => array( __( 'Old revisions', 'post-export-import-with-media' ), '1,284' ),
			'auto_drafts' => array( __( 'Auto-drafts older than 7 days', 'post-export-import-with-media' ), '37' ),
			'trash'       => array( __( 'Trashed posts older than the limit', 'post-export-import-with-media' ), '12' ),
			'postmeta'    => array( __( 'Orphaned post meta', 'post-export-import-with-media' ), '2,906' ),
			'termmeta'    => array( __( 'Orphaned term meta', 'post-export-import-with-media' ), '4' ),
			'transients'  => array( __( 'Expired transients', 'post-export-import-with-media' ), '158' ),
		);
		?>
		<div style="display: flex; gap: 16px; flex-wrap: wrap; align-items: center; margin-bottom: 14px; font-size: 13px;">
			<label><?php echo esc_html__( 'Keep the newest', 'post-export-import-with-media' ); ?> <input type="number" id="peiwm-px-db-keep" min="0" max="50" value="5" style="<?php echo esc_attr( $field ); ?>"> <?php echo esc_html__( 'revisions per post', 'post-export-import-with-media' ); ?></label>
			<label><?php echo esc_html__( 'Delete trash older than', 'post-export-import-with-media' ); ?> <input type="number" id="peiwm-px-db-trash-days" min="0" max="3650" value="30" style="<?php echo esc_attr( $field ); ?>"> <?php echo esc_html__( 'days', 'post-export-import-with-media' ); ?></label>
			<button type="button" id="peiwm-px-db-scan" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" style="margin-left: auto;"><?php echo esc_html__( 'Scan Database', 'post-export-import-with-media' ); ?></button>
		</div>
		<table class="widefat striped peiwm-table" style="margin: 0;">
			<tbody>
				<?php foreach ( $items as $key => $it ) : ?>
					<tr data-item="<?php echo esc_attr( $key ); ?>">
						<td style="width: 26px;"><input type="checkbox" class="peiwm-px-db-item" value="<?php echo esc_attr( $key ); ?>" checked <?php disabled( ! $is_pro ); ?>></td>
						<td><?php echo esc_html( $it[0] ); ?></td>
						<td class="peiwm-px-db-count" style="text-align: right; font-weight: 600;"><?php echo $is_pro ? '—' : esc_html( $it[1] ); ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		<div style="display: flex; align-items: center; gap: 12px; margin-top: 12px; flex-wrap: wrap;">
			<span style="font-size: 12.5px; color: #b45309; display: inline-flex; align-items: center; gap: 6px;"><?php self::i( 'alert', 14 ); ?> <?php echo esc_html__( 'Permanent — cannot be undone. Take a backup first.', 'post-export-import-with-media' ); ?></span>
			<button type="button" id="peiwm-px-db-run" class="<?php echo esc_attr( self::btn( $is_pro ) ); ?>" style="margin-left: auto;"><?php echo esc_html__( 'Clean selected', 'post-export-import-with-media' ); ?></button>
		</div>
		<div id="peiwm-px-db-log" style="display: none; margin-top: 10px; font-size: 12.5px;"></div>
		</div>
		<?php
	}

	/**
	 * Missing Media: auto-assign featured images.
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	private static function section_auto_featured( $is_pro ) {
		self::head( __( 'Auto-Assign Featured Images', 'post-export-import-with-media' ), __( 'Give every post without a featured image one in a single click — from its first content image, an attached image, or your default image.', 'post-export-import-with-media' ), 'image', $is_pro );
		self::body_open( $is_pro );
		$field = 'padding: 6px 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 13px; background: #fff;';
		?>
		<div style="display: flex; gap: 14px; flex-wrap: wrap; align-items: center; margin-bottom: 14px; font-size: 13px;">
			<select id="peiwm-px-af-type" style="<?php echo esc_attr( $field ); ?>">
				<option value="all"><?php echo esc_html__( 'All post types', 'post-export-import-with-media' ); ?></option>
				<?php foreach ( self::post_types() as $name => $label ) : ?>
					<option value="<?php echo esc_attr( $name ); ?>" <?php selected( 'post', $name ); ?>><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<label><input type="checkbox" class="peiwm-px-af-src" value="content" checked> <?php echo esc_html__( 'First image in content', 'post-export-import-with-media' ); ?></label>
			<label><input type="checkbox" class="peiwm-px-af-src" value="attached" checked> <?php echo esc_html__( 'Attached image', 'post-export-import-with-media' ); ?></label>
			<label><input type="checkbox" class="peiwm-px-af-src" value="default" id="peiwm-px-af-use-default"> <?php echo esc_html__( 'Default image:', 'post-export-import-with-media' ); ?></label>
			<button type="button" id="peiwm-px-af-pick" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" style="font-size: 12px; padding: 4px 10px;"><?php echo esc_html__( 'Choose…', 'post-export-import-with-media' ); ?></button>
			<span id="peiwm-px-af-default-preview"></span>
			<input type="hidden" id="peiwm-px-af-default" value="0">
			<button type="button" id="peiwm-px-af-preview" class="<?php echo esc_attr( self::btn( $is_pro ) ); ?>" style="margin-left: auto;"><?php echo esc_html__( 'Preview', 'post-export-import-with-media' ); ?></button>
		</div>
		<div id="peiwm-px-af-results" style="<?php echo $is_pro ? 'display: none;' : ''; ?>">
			<div style="display: flex; align-items: center; margin-bottom: 10px; gap: 10px;">
				<strong id="peiwm-px-af-summary" style="font-size: 13px;"><?php echo $is_pro ? '' : esc_html__( '46 posts can get a featured image', 'post-export-import-with-media' ); ?></strong>
				<button type="button" id="peiwm-px-af-apply" class="<?php echo esc_attr( self::btn( $is_pro ) ); ?>" style="margin-left: auto; font-size: 12.5px; padding: 6px 14px;"><?php echo esc_html__( 'Apply to selected', 'post-export-import-with-media' ); ?></button>
			</div>
			<div style="max-height: 420px; overflow: auto; border: 1px solid #e2e8f0; border-radius: 8px;">
				<table class="widefat striped peiwm-table" style="margin: 0;">
					<thead><tr><th style="width: 28px;"><input type="checkbox" id="peiwm-px-af-all" checked></th><th><?php echo esc_html__( 'Post', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'Image', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'From', 'post-export-import-with-media' ); ?></th></tr></thead>
					<tbody id="peiwm-px-af-tbody">
						<?php if ( ! $is_pro ) : ?>
							<tr><td><input type="checkbox" checked disabled></td><td>Spring garden ideas</td><td><span style="display:inline-block;width:44px;height:30px;background:#d1fae5;border-radius:4px;"></span></td><td>First content image</td></tr>
							<tr><td><input type="checkbox" checked disabled></td><td>Team update March</td><td><span style="display:inline-block;width:44px;height:30px;background:#e0e7ff;border-radius:4px;"></span></td><td>Default image</td></tr>
						<?php endif; ?>
					</tbody>
				</table>
			</div>
		</div>
		</div>
		<?php
	}

	/**
	 * Duplicates: keep the best version.
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	private static function section_dup_winner( $is_pro ) {
		self::head( __( 'Keep the Best Version', 'post-export-import-with-media' ), __( 'Instead of oldest/newest, keep the duplicate with the best SEO score, the most internal links pointing to it, or the most content — the rest go to trash (undoable).', 'post-export-import-with-media' ), 'award', $is_pro );
		self::body_open( $is_pro );
		$btn = 'font-size: 12.5px; padding: 6px 14px; display: inline-flex; align-items: center; gap: 6px;';
		?>
		<div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
			<span style="font-size: 13px; color: #334155;"><?php echo esc_html__( 'Run a duplicate scan above, then keep per group:', 'post-export-import-with-media' ); ?></span>
			<button type="button" class="peiwm-px-dup-keep <?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" data-strategy="seo_score" style="<?php echo esc_attr( $btn ); ?>"><?php self::i( 'award', 14 ); ?> <?php echo esc_html__( 'Highest SEO score', 'post-export-import-with-media' ); ?></button>
			<button type="button" class="peiwm-px-dup-keep <?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" data-strategy="inbound_links" style="<?php echo esc_attr( $btn ); ?>"><?php self::i( 'link', 14 ); ?> <?php echo esc_html__( 'Most internal links', 'post-export-import-with-media' ); ?></button>
			<button type="button" class="peiwm-px-dup-keep <?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" data-strategy="words" style="<?php echo esc_attr( $btn ); ?>"><?php self::i( 'edit', 14 ); ?> <?php echo esc_html__( 'Most content', 'post-export-import-with-media' ); ?></button>
		</div>
		</div>
		<?php
	}

	/**
	 * SEO: bulk meta editor.
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	private static function section_seo_editor( $is_pro ) {
		self::head( __( 'Bulk SEO Meta Editor', 'post-export-import-with-media' ), __( 'Edit SEO titles, meta descriptions and focus keywords of many posts in one grid — saved to your active SEO plugin. Generate missing ones with AI.', 'post-export-import-with-media' ), 'edit', $is_pro );
		self::body_open( $is_pro );
		$field = 'padding: 6px 10px; border-radius: 6px; border: 1px solid #cbd5e1; font-size: 13px; background: #fff;';
		$ai    = '<button type="button" class="button" disabled style="display:inline-flex;align-items:center;gap:4px;">' . self::icon( 'sparkles', 14 ) . ' AI</button>';
		?>
		<div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 12px;">
			<input type="search" id="peiwm-px-se-search" placeholder="<?php echo esc_attr__( 'Search title, slug, SEO title or keyword…', 'post-export-import-with-media' ); ?>" style="<?php echo esc_attr( $field ); ?> min-width: 260px;">
			<select id="peiwm-px-se-type" style="<?php echo esc_attr( $field ); ?>">
				<option value="all"><?php echo esc_html__( 'All types', 'post-export-import-with-media' ); ?></option>
				<?php foreach ( self::post_types() as $name => $label ) : ?>
					<option value="<?php echo esc_attr( $name ); ?>"><?php echo esc_html( $label ); ?></option>
				<?php endforeach; ?>
			</select>
			<select id="peiwm-px-se-filter" style="<?php echo esc_attr( $field ); ?>">
				<option value="all"><?php echo esc_html__( 'All posts', 'post-export-import-with-media' ); ?></option>
				<option value="missing_title"><?php echo esc_html__( 'Missing SEO title', 'post-export-import-with-media' ); ?></option>
				<option value="missing_desc"><?php echo esc_html__( 'Missing meta description', 'post-export-import-with-media' ); ?></option>
				<option value="missing_kw"><?php echo esc_html__( 'Missing focus keyword', 'post-export-import-with-media' ); ?></option>
			</select>
			<span id="peiwm-px-se-writes" style="font-size: 12px; color: #64748b;"><?php echo $is_pro ? '' : esc_html__( 'Saves to: Rankmira', 'post-export-import-with-media' ); ?></span>
			<span style="margin-left: auto; display: flex; gap: 8px;">
				<button type="button" id="peiwm-px-se-generate" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" title="<?php echo esc_attr__( 'Fill empty titles/descriptions on this page', 'post-export-import-with-media' ); ?>" style="display: inline-flex; align-items: center; gap: 6px;"><?php self::i( 'sparkles', 15 ); ?> <?php echo esc_html__( 'Generate missing', 'post-export-import-with-media' ); ?></button>
				<button type="button" id="peiwm-px-se-save" class="<?php echo esc_attr( self::btn( $is_pro ) ); ?>"><?php echo esc_html__( 'Save changes', 'post-export-import-with-media' ); ?></button>
			</span>
		</div>
		<div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 8px;">
			<table class="widefat striped peiwm-table" style="margin: 0;">
				<thead><tr>
					<th style="min-width: 160px;"><?php echo esc_html__( 'Post', 'post-export-import-with-media' ); ?></th>
					<th style="min-width: 240px;"><?php echo esc_html__( 'SEO title', 'post-export-import-with-media' ); ?></th>
					<th style="min-width: 300px;"><?php echo esc_html__( 'Meta description', 'post-export-import-with-media' ); ?></th>
					<th style="min-width: 130px;"><?php echo esc_html__( 'Focus keyword', 'post-export-import-with-media' ); ?></th>
					<th style="width: 64px;"></th>
				</tr></thead>
				<tbody id="peiwm-px-se-tbody">
					<?php if ( ! $is_pro ) : ?>
						<tr><td>How to brew coffee</td><td><input type="text" value="How to Brew Coffee at Home: 7 Easy Methods" style="width:100%;" disabled><small style="color:#047857;">43 / 60</small></td><td><textarea rows="2" style="width:100%;" disabled>Learn seven simple ways to brew great coffee at home — from French press to pour-over — with tips on grind size and water.</textarea><small style="color:#047857;">131 / 160</small></td><td><input type="text" value="brew coffee" style="width:100%;" disabled></td><td><?php echo $ai; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
						<tr><td>Best beans 2024</td><td><input type="text" value="" placeholder="(empty)" style="width:100%;" disabled><small style="color:#b45309;">0 / 60</small></td><td><textarea rows="2" style="width:100%;" disabled></textarea><small style="color:#b45309;">0 / 160</small></td><td><input type="text" value="" style="width:100%;" disabled></td><td><?php echo $ai; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td></tr>
					<?php else : ?>
						<tr><td colspan="5" style="text-align:center;padding:18px;color:#64748b;"><?php echo esc_html__( 'Loading…', 'post-export-import-with-media' ); ?></td></tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		<div style="display: flex; justify-content: space-between; align-items: center; margin-top: 10px; font-size: 12.5px; color: #64748b;">
			<span id="peiwm-px-se-info"></span>
			<span><button type="button" id="peiwm-px-se-prev" class="button" disabled>‹</button> <span id="peiwm-px-se-page"></span> <button type="button" id="peiwm-px-se-next" class="button" disabled>›</button></span>
		</div>
		</div>
		<?php
	}

	/**
	 * SEO: migration check.
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	private static function section_seo_migration( $is_pro ) {
		self::head( __( 'Migration SEO Check', 'post-export-import-with-media' ), __( 'Upload the export file you imported from — see any post whose SEO title, description, keyword, robots or canonical did not arrive, and restore it in one click.', 'post-export-import-with-media' ), 'shield', $is_pro );
		self::body_open( $is_pro );
		?>
		<div class="button-container" style="max-width: 560px;">
			<input type="file" id="peiwm-px-mc-file" accept=".json,application/json" multiple style="display: none;" <?php disabled( ! $is_pro ); ?>>
			<div class="drop-zone" id="peiwm-px-mc-zone">
				<?php echo self::icon( 'upload', 24 ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static SVG. ?>
				<b><?php echo esc_html__( 'Drop your posts / pages export JSON here', 'post-export-import-with-media' ); ?></b>
				<span><?php echo esc_html__( 'or click to browse — the file you imported from', 'post-export-import-with-media' ); ?></span>
			</div>
			<button type="button" id="peiwm-px-mc-run" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-primary btn-block' ) ); ?>" style="<?php echo $is_pro ? 'display: none;' : ''; ?>"><?php self::i( 'shield', 16 ); ?> <?php echo esc_html__( 'Check SEO', 'post-export-import-with-media' ); ?></button>
		</div>
		<div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin: 14px 0 8px;">
			<span id="peiwm-px-mc-summary" style="font-size: 13px;"><?php echo $is_pro ? '' : '<strong>412</strong> posts checked · <span style="color:#047857;">398 match</span> · <span style="color:#b45309;">14 lost SEO data</span> · 0 not found'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- static demo markup. ?></span>
			<span id="peiwm-px-mc-progress" style="font-size: 13px; color: #334155;"></span>
			<button type="button" id="peiwm-px-mc-restore-all" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" style="margin-left: auto; <?php echo $is_pro ? 'display:none;' : ''; ?>"><?php echo esc_html__( 'Restore all from file', 'post-export-import-with-media' ); ?></button>
		</div>
		<div style="overflow-x: auto; border: 1px solid #e2e8f0; border-radius: 8px; <?php echo $is_pro ? 'display:none;' : ''; ?>" id="peiwm-px-mc-table-wrap">
			<table class="widefat striped peiwm-table" style="margin: 0;">
				<thead><tr><th><?php echo esc_html__( 'Post', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'Field', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'In export file', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'On this site', 'post-export-import-with-media' ); ?></th><th style="width: 90px;"></th></tr></thead>
				<tbody id="peiwm-px-mc-tbody">
					<?php if ( ! $is_pro ) : ?>
						<tr><td>How to brew coffee</td><td><code>_yoast_wpseo_metadesc</code></td><td>Learn seven simple ways to brew…</td><td style="color:#b45309;">(missing)</td><td><button type="button" class="btn btn-secondary peiwm-locked-btn peiwm-open-premium-modal" style="font-size:12px;padding:3px 10px;">Restore</button></td></tr>
						<tr><td>Best beans 2024</td><td><code>rank_math_title</code></td><td>Best Coffee Beans of 2024</td><td>Best beans 2024 - My Blog</td><td><button type="button" class="btn btn-secondary peiwm-locked-btn peiwm-open-premium-modal" style="font-size:12px;padding:3px 10px;">Restore</button></td></tr>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
		</div>
		<?php
	}

	/**
	 * Media ALT Editor: AI toolbar (rendered in both the free demo page and the pro page).
	 *
	 * @param bool $is_pro Pro active.
	 * @return void
	 */
	public static function media_ai_toolbar( $is_pro ) {
		$field = 'padding: 6px 10px; border-radius: 6px; border: 1px solid #c7d2fe; font-size: 13px; background: #fff;';
		$btn   = 'display: inline-flex; align-items: center; gap: 6px;';
		?>
		<div id="peiwm-px-media-ai" class="<?php echo $is_pro ? '' : 'peiwm-locked-section'; ?>" style="position: relative; margin-bottom: 18px; padding: 14px 16px; border-radius: 10px; background: linear-gradient(135deg, #eef2ff, #f5f3ff); border: 1px solid #c7d2fe;">
			<?php if ( ! $is_pro ) : ?>
				<button type="button" class="peiwm-pro-upgrade-overlay peiwm-open-premium-modal"><span class="peiwm-pro-upgrade-badge"><?php self::i( 'lock', 12 ); ?> <?php echo esc_html__( 'PRO', 'post-export-import-with-media' ); ?></span></button>
			<?php endif; ?>
			<div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
				<strong style="font-size: 14px; color: #3730a3; display: inline-flex; align-items: center; gap: 6px;"><?php self::i( 'sparkles', 16 ); ?> <?php echo esc_html__( 'AI Title & ALT', 'post-export-import-with-media' ); ?></strong>
				<span id="peiwm-px-media-ai-status" style="font-size: 12.5px; color: #475569;"><?php echo $is_pro ? '' : esc_html__( 'Connected: OpenAI · gpt-4.1-mini · 312 images missing ALT', 'post-export-import-with-media' ); ?></span>
				<span style="margin-left: auto; display: flex; gap: 8px; flex-wrap: wrap; align-items: center;">
					<button type="button" id="peiwm-px-media-ai-page" class="<?php echo esc_attr( self::btn( $is_pro, 'btn btn-secondary' ) ); ?>" style="<?php echo esc_attr( $btn ); ?>" title="<?php echo esc_attr__( 'Suggest ALT (and titles) for empty rows on this page — review, then Save All Changes', 'post-export-import-with-media' ); ?>"><?php self::i( 'sparkles', 15 ); ?> <?php echo esc_html__( 'Suggest for this page', 'post-export-import-with-media' ); ?></button>
					<select id="peiwm-px-media-ai-mode" style="<?php echo esc_attr( $field ); ?>" <?php disabled( ! $is_pro ); ?>>
						<option value="missing_alt"><?php echo esc_html__( 'Fill missing ALT', 'post-export-import-with-media' ); ?></option>
						<option value="missing_alt_titles"><?php echo esc_html__( 'Fill missing ALT + fix file-name titles', 'post-export-import-with-media' ); ?></option>
						<option value="improve_all"><?php echo esc_html__( 'Rewrite ALT + titles of all images', 'post-export-import-with-media' ); ?></option>
					</select>
					<button type="button" id="peiwm-px-media-ai-library" class="<?php echo esc_attr( self::btn( $is_pro ) ); ?>" style="<?php echo esc_attr( $btn ); ?>"><?php self::i( 'zap', 15 ); ?> <?php echo esc_html__( 'Auto-fix whole library', 'post-export-import-with-media' ); ?></button>
				</span>
			</div>
			<div id="peiwm-px-media-ai-progress" style="display: none; margin-top: 10px; font-size: 12.5px; color: #334155;"></div>
		</div>
		<?php
	}
}
