<?php
/**
 * Remote Sync page template (live and locked preview).
 *
 * Expects $peiwm_rs_locked (bool). In live mode the containers are filled by assets/js/remote-sync.js.
 *
 * @package Post_Export_Import_With_Media
 */

defined( 'ABSPATH' ) || exit;

$peiwm_rs_locked = ! empty( $peiwm_rs_locked );
// Every interactive element in locked mode opens the premium modal.
$lk  = $peiwm_rs_locked ? ' peiwm-open-premium-modal' : '';
$dis = $peiwm_rs_locked ? ' aria-disabled="true"' : '';

$demo_sites = array(
	array(
		'name'     => __( 'Local Dev', 'post-export-import-with-media' ),
		'url'      => 'mysite.local',
		'mode'     => __( 'Two-way', 'post-export-import-with-media' ),
		'delivery' => __( 'Polling', 'post-export-import-with-media' ),
		'sync'     => __( '2 minutes ago', 'post-export-import-with-media' ),
		'pending'  => 0,
		'status'   => 'ok',
	),
	array(
		'name'     => __( 'Production', 'post-export-import-with-media' ),
		'url'      => 'example.com',
		'mode'     => __( 'Two-way', 'post-export-import-with-media' ),
		'delivery' => __( 'Real-time push', 'post-export-import-with-media' ),
		'sync'     => __( 'Just now', 'post-export-import-with-media' ),
		'pending'  => 3,
		'status'   => 'ok',
	),
);

$demo_posts = array(
	array( __( 'Spring Collection Launch', 'post-export-import-with-media' ), 'post', __( 'Published', 'post-export-import-with-media' ), true ),
	array( __( 'About Our Team', 'post-export-import-with-media' ), 'page', __( 'Published', 'post-export-import-with-media' ), true ),
	array( __( '10 Tips for Faster WordPress Sites', 'post-export-import-with-media' ), 'post', __( 'Draft', 'post-export-import-with-media' ), false ),
	array( __( 'Pricing', 'post-export-import-with-media' ), 'page', __( 'Published', 'post-export-import-with-media' ), false ),
	array( __( 'Customer Story: Acme Co.', 'post-export-import-with-media' ), 'post', __( 'Published', 'post-export-import-with-media' ), false ),
);

$demo_log = array(
	array( 'ok', __( 'Out', 'post-export-import-with-media' ), __( 'Spring Collection Launch', 'post-export-import-with-media' ), __( 'Updated', 'post-export-import-with-media' ), __( 'Production', 'post-export-import-with-media' ), __( '1 minute ago', 'post-export-import-with-media' ) ),
	array( 'ok', __( 'In', 'post-export-import-with-media' ), __( 'About Our Team', 'post-export-import-with-media' ), __( 'Created', 'post-export-import-with-media' ), __( 'Local Dev', 'post-export-import-with-media' ), __( '4 minutes ago', 'post-export-import-with-media' ) ),
	array( 'ok', __( 'Out', 'post-export-import-with-media' ), __( 'hero-banner.jpg', 'post-export-import-with-media' ), __( 'Media', 'post-export-import-with-media' ), __( 'Production', 'post-export-import-with-media' ), __( '9 minutes ago', 'post-export-import-with-media' ) ),
	array( 'skipped', __( 'In', 'post-export-import-with-media' ), __( 'Pricing', 'post-export-import-with-media' ), __( 'Skipped', 'post-export-import-with-media' ), __( 'Local Dev', 'post-export-import-with-media' ), __( '12 minutes ago', 'post-export-import-with-media' ) ),
	array( 'error', __( 'Out', 'post-export-import-with-media' ), __( 'Customer Story: Acme Co.', 'post-export-import-with-media' ), __( 'Failed', 'post-export-import-with-media' ), __( 'Production', 'post-export-import-with-media' ), __( '20 minutes ago', 'post-export-import-with-media' ) ),
);

$demo_delays = array(
	0    => __( 'Instant', 'post-export-import-with-media' ),
	60   => __( '1 min', 'post-export-import-with-media' ),
	120  => __( '2 min', 'post-export-import-with-media' ),
	300  => __( '5 min', 'post-export-import-with-media' ),
	600  => __( '10 min', 'post-export-import-with-media' ),
	900  => __( '15 min', 'post-export-import-with-media' ),
	1800 => __( '30 min', 'post-export-import-with-media' ),
	3600 => __( '60 min', 'post-export-import-with-media' ),
);

$demo_queue = array(
	array( __( 'Spring Collection Launch', 'post-export-import-with-media' ), __( 'Updated', 'post-export-import-with-media' ), '4:52' ),
	array( __( 'About Our Team', 'post-export-import-with-media' ), __( 'Updated', 'post-export-import-with-media' ), '2:10' ),
	array( __( 'Pricing', 'post-export-import-with-media' ), __( 'Trashed', 'post-export-import-with-media' ), '0:35' ),
);

$tabs = array(
	'sites'    => __( 'Connected Sites', 'post-export-import-with-media' ),
	'transfer' => __( 'Import & Push', 'post-export-import-with-media' ),
	'activity' => __( 'Activity', 'post-export-import-with-media' ),
	'how'      => __( 'How it works', 'post-export-import-with-media' ),
);
?>
<div class="wrap peiwm-admin peiwm-rs-wrap<?php echo $peiwm_rs_locked ? ' peiwm-rs-locked' : ' peiwm-rs-live'; ?>" id="peiwm-rs-app">

	<div class="page-header peiwm-rs-page-header">
		<div>
			<div class="crumb">
				<svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
					<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z" />
				</svg><?php echo esc_html__( 'Export/Import', 'post-export-import-with-media' ); ?> <span class="crumb-sep">/</span> <?php echo esc_html__( 'Remote Sync', 'post-export-import-with-media' ); ?>
			</div>
			<h1 class="heading-admin peiwm-rs-heading">
				<?php echo esc_html__( 'Remote Sync', 'post-export-import-with-media' ); ?>
				<a href="https://www.youtube.com/watch?v=ecoNG8aA_JY&list=PLWeDkVnCRHAbCh6CvoUi-NTNI1GgFiPqV" target="_blank" rel="noopener noreferrer" class="peiwm-help-icon" title="<?php echo esc_attr__( 'Watch video tutorials', 'post-export-import-with-media' ); ?>">
					<span class="dashicons dashicons-video-alt3"></span>
				</a>
				<?php if ( $peiwm_rs_locked ) : ?>
					<span class="peiwm-rs-pro-pill"><?php echo esc_html( '🔒 PRO' ); ?></span>
				<?php endif; ?>
			</h1>
			<p class="sub"><?php echo esc_html__( 'Keep posts, pages, SEO data and media in step across your WordPress sites, automatically, with no passwords to share.', 'post-export-import-with-media' ); ?></p>
			<div class="peiwm-rs-site-chip" id="peiwm-rs-site-chip">
				<?php if ( $peiwm_rs_locked ) : ?>
					<span class="peiwm-rs-chip"><strong><?php echo esc_html__( 'This site', 'post-export-import-with-media' ); ?>:</strong> <?php echo esc_html( get_bloginfo( 'name' ) ); ?></span>
					<span class="peiwm-rs-chip peiwm-rs-mono"><?php echo esc_html( home_url() ); ?></span>
					<span class="peiwm-rs-chip peiwm-rs-mono"><?php echo esc_html__( 'Site ID', 'post-export-import-with-media' ); ?>: 3f9c1a7e</span>
				<?php endif; ?>
			</div>
		</div>
		<div class="header-actions">
			<button type="button" class="btn btn-primary peiwm-rs-btn<?php echo esc_attr( $lk ); ?>" id="peiwm-rs-sync-now"><?php echo esc_html__( 'Sync now', 'post-export-import-with-media' ); ?></button>
		</div>
	</div>

	<!-- JOURNEY SECTION -->
	<?php
	$peiwm_rs_steps = array(
		array( 'sites', __( '1. Connect your sites', 'post-export-import-with-media' ), __( 'Generate a key on one site and paste it on the other.', 'post-export-import-with-media' ) ),
		array( 'sites', __( '2. Choose what syncs', 'post-export-import-with-media' ), __( 'Pick post types, media, deletes and the live sync delay.', 'post-export-import-with-media' ) ),
		array( 'transfer', __( '3. Import & Push', 'post-export-import-with-media' ), __( 'Bring existing posts across in one click.', 'post-export-import-with-media' ) ),
		array( 'activity', __( '4. Edit anywhere', 'post-export-import-with-media' ), __( 'Changes follow automatically. Track them in Activity.', 'post-export-import-with-media' ) ),
	);
	?>
	<section class="journey peiwm-rs-journey">
		<div class="journey-head">
			<div>
				<h2><?php echo esc_html__( 'Your sync journey', 'post-export-import-with-media' ); ?></h2>
				<p><?php echo esc_html__( 'Set it up once, then every edit follows to your connected sites.', 'post-export-import-with-media' ); ?></p>
			</div>
			<span class="journey-badge"><?php echo esc_html__( 'Recommended order', 'post-export-import-with-media' ); ?></span>
		</div>
		<div class="steps">
			<?php foreach ( $peiwm_rs_steps as $peiwm_rs_i => $peiwm_rs_step ) : ?>
				<button type="button" class="step<?php echo 0 === $peiwm_rs_i ? ' active' : ''; ?>" data-rs-goto="<?php echo esc_attr( $peiwm_rs_step[0] ); ?>">
					<div class="step-connector"></div>
					<div class="step-top">
						<div class="step-num"><?php echo (int) ( $peiwm_rs_i + 1 ); ?></div>
						<span class="step-title"><?php echo esc_html( $peiwm_rs_step[1] ); ?></span>
					</div>
					<p class="step-desc"><?php echo esc_html( $peiwm_rs_step[2] ); ?></p>
				</button>
			<?php endforeach; ?>
		</div>
	</section>

	<?php if ( $peiwm_rs_locked ) : ?>
		<div class="peiwm-rs-cta">
			<div>
				<strong><?php echo esc_html__( 'Unlock Remote Sync with PRO', 'post-export-import-with-media' ); ?></strong>
				<span><?php echo esc_html__( 'Connect your local and live sites once, then every edit, trash, delete and media upload follows automatically. The preview below shows sample data.', 'post-export-import-with-media' ); ?></span>
			</div>
			<button type="button" class="btn btn-primary peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Unlock Remote Sync with PRO', 'post-export-import-with-media' ); ?></button>
		</div>
	<?php else : ?>
		<div id="peiwm-rs-notice" class="peiwm-rs-notice" style="display:none;" role="alert"></div>
	<?php endif; ?>

	<nav class="peiwm-rs-tabs" role="tablist">
		<?php $first = true; foreach ( $tabs as $key => $label ) : ?>
			<button type="button" role="tab" class="peiwm-rs-tab<?php echo $first ? ' is-active' : ''; ?>" data-tab="<?php echo esc_attr( $key ); ?>"><?php echo esc_html( $label ); ?></button>
			<?php $first = false; ?>
		<?php endforeach; ?>
	</nav>

	<div class="peiwm-rs-body<?php echo $peiwm_rs_locked ? ' peiwm-locked-section' : ''; ?>">

		<!-- Connected Sites -->
		<section class="peiwm-rs-panel is-active" data-panel="sites">
			<?php if ( $peiwm_rs_locked ) : ?>
				<div class="peiwm-rs-card peiwm-rs-add">
					<span class="peiwm-pro-corner-badge peiwm-open-premium-modal"><?php echo esc_html( '🔒 PRO' ); ?></span>
					<h2><?php echo esc_html__( 'Add a site', 'post-export-import-with-media' ); ?></h2>
					<div class="peiwm-rs-grid-2">
						<div class="peiwm-rs-subcard">
							<h3><?php echo esc_html__( 'Generate connection key', 'post-export-import-with-media' ); ?></h3>
							<p><?php echo esc_html__( 'Create a key here and paste it on the other site.', 'post-export-import-with-media' ); ?></p>
							<button type="button" class="btn btn-ghost peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Generate key', 'post-export-import-with-media' ); ?></button>
						</div>
						<div class="peiwm-rs-subcard">
							<h3><?php echo esc_html__( 'Paste a key from another site', 'post-export-import-with-media' ); ?></h3>
							<textarea class="peiwm-rs-textarea peiwm-open-premium-modal" rows="2" readonly placeholder="PEIWMSYNC1...."></textarea>
							<div class="peiwm-rs-mode-cards">
<?php
$peiwm_rs_modes = array(
	array( '&#8644;', __( 'Two-way', 'post-export-import-with-media' ), __( 'Changes flow in both directions.', 'post-export-import-with-media' ) ),
	array( '&#8594;', __( 'Send only', 'post-export-import-with-media' ), __( 'This site sends changes, never receives.', 'post-export-import-with-media' ) ),
	array( '&#8592;', __( 'Receive only', 'post-export-import-with-media' ), __( 'This site receives changes, never sends.', 'post-export-import-with-media' ) ),
);
foreach ( $peiwm_rs_modes as $peiwm_rs_i => $peiwm_rs_m ) :
	?>
	<button type="button" class="peiwm-rs-mode-card peiwm-open-premium-modal<?php echo 0 === $peiwm_rs_i ? ' is-selected' : ''; ?>">
		<span class="peiwm-rs-mode-icon" aria-hidden="true"><?php echo wp_kses( $peiwm_rs_m[0], array() ); ?></span>
		<span class="peiwm-rs-mode-text"><strong><?php echo esc_html( $peiwm_rs_m[1] ); ?></strong><span><?php echo esc_html( $peiwm_rs_m[2] ); ?></span></span>
		<span class="peiwm-rs-mode-check" aria-hidden="true"></span>
	</button>
<?php endforeach; ?>
							</div>
							<button type="button" class="btn btn-primary peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Connect', 'post-export-import-with-media' ); ?></button>
						</div>
					</div>
				</div>

				<?php foreach ( $demo_sites as $site ) : ?>
					<div class="peiwm-rs-card peiwm-rs-peer">
						<span class="peiwm-pro-corner-badge peiwm-open-premium-modal"><?php echo esc_html( '🔒 PRO' ); ?></span>
						<div class="peiwm-rs-peer-head">
							<span class="peiwm-rs-dot is-ok"></span>
							<div>
								<strong class="peiwm-rs-peer-name"><?php echo esc_html( $site['name'] ); ?></strong>
								<span class="peiwm-rs-peer-url">(<?php echo esc_html( $site['url'] ); ?>)</span>
							</div>
						</div>
						<div class="peiwm-rs-badges">
							<span class="peiwm-rs-badge"><?php echo esc_html( $site['mode'] ); ?></span>
							<span class="peiwm-rs-badge is-info"><?php echo esc_html( $site['delivery'] ); ?></span>
							<span class="peiwm-rs-badge is-muted"><?php echo esc_html( sprintf( /* translators: %s: relative time */ __( 'Last sync: %s', 'post-export-import-with-media' ), $site['sync'] ) ); ?></span>
							<span class="peiwm-rs-badge is-muted"><?php echo esc_html( sprintf( /* translators: %d: pending changes */ _n( '%d pending', '%d pending', $site['pending'], 'post-export-import-with-media' ), $site['pending'] ) ); ?></span>
						</div>
						<div class="peiwm-rs-toggles">
							<label class="peiwm-rs-check peiwm-open-premium-modal"><input type="checkbox" checked disabled> <?php echo esc_html__( 'Auto-sync', 'post-export-import-with-media' ); ?></label>
							<label class="peiwm-rs-check peiwm-open-premium-modal"><input type="checkbox" checked disabled> <?php echo esc_html__( 'Sync media', 'post-export-import-with-media' ); ?></label>
							<label class="peiwm-rs-check peiwm-open-premium-modal"><input type="checkbox" checked disabled> <?php echo esc_html__( 'Sync trash', 'post-export-import-with-media' ); ?></label>
							<label class="peiwm-rs-check peiwm-open-premium-modal"><input type="checkbox" disabled> <?php echo esc_html__( 'Sync permanent deletes', 'post-export-import-with-media' ); ?></label>
						</div>
						<div class="peiwm-rs-actions">
							<button type="button" class="btn btn-ghost peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Sync now', 'post-export-import-with-media' ); ?></button>
							<button type="button" class="btn btn-ghost peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Test', 'post-export-import-with-media' ); ?></button>
							<button type="button" class="btn btn-ghost peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Settings', 'post-export-import-with-media' ); ?></button>
							<button type="button" class="btn btn-ghost peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Full resync', 'post-export-import-with-media' ); ?></button>
							<button type="button" class="btn btn-danger peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Disconnect', 'post-export-import-with-media' ); ?></button>
						</div>
					</div>
				<?php endforeach; ?>
			<?php else : ?>
				<div id="peiwm-rs-add"></div>
				<div id="peiwm-rs-peers"></div>
			<?php endif; ?>
		</section>

		<!-- Import & Push -->
		<section class="peiwm-rs-panel" data-panel="transfer" hidden>
			<?php if ( $peiwm_rs_locked ) : ?>
				<div class="peiwm-rs-card">
					<span class="peiwm-pro-corner-badge peiwm-open-premium-modal"><?php echo esc_html( '🔒 PRO' ); ?></span>
					<div class="peiwm-rs-toolbar">
						<select class="peiwm-rs-select peiwm-open-premium-modal"><option>Production (example.com)</option></select>
						<div class="peiwm-rs-seg">
							<button type="button" class="is-active peiwm-open-premium-modal"><?php echo esc_html__( 'Import from site', 'post-export-import-with-media' ); ?></button>
							<button type="button" class="peiwm-open-premium-modal"><?php echo esc_html__( 'Push to site', 'post-export-import-with-media' ); ?></button>
						</div>
						<select class="peiwm-rs-select peiwm-open-premium-modal"><option><?php echo esc_html__( 'Posts', 'post-export-import-with-media' ); ?></option></select>
						<input type="search" class="peiwm-rs-input peiwm-open-premium-modal" placeholder="<?php echo esc_attr__( 'Search...', 'post-export-import-with-media' ); ?>" readonly>
					</div>
					<table class="peiwm-rs-table">
						<thead><tr><th><input type="checkbox" disabled></th><th><?php echo esc_html__( 'Title', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'Type', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'Status', 'post-export-import-with-media' ); ?></th><th></th></tr></thead>
						<tbody>
						<?php foreach ( $demo_posts as $p ) : ?>
							<tr class="peiwm-open-premium-modal">
								<td><input type="checkbox" disabled></td>
								<td><?php echo esc_html( $p[0] ); ?></td>
								<td><?php echo esc_html( $p[1] ); ?></td>
								<td><?php echo esc_html( $p[2] ); ?></td>
								<td><?php if ( $p[3] ) : ?><span class="peiwm-rs-badge is-ok"><?php echo esc_html__( 'Already linked', 'post-export-import-with-media' ); ?></span><?php endif; ?></td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
					<div class="peiwm-rs-actions">
						<button type="button" class="btn btn-primary peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Run selected', 'post-export-import-with-media' ); ?></button>
					</div>
				</div>
			<?php else : ?>
				<div id="peiwm-rs-transfer"></div>
			<?php endif; ?>
		</section>

		<!-- Activity -->
		<section class="peiwm-rs-panel" data-panel="activity" hidden>
			<?php if ( $peiwm_rs_locked ) : ?>
				<div class="peiwm-rs-card">
					<span class="peiwm-pro-corner-badge peiwm-open-premium-modal"><?php echo esc_html( '🔒 PRO' ); ?></span>
					<div class="peiwm-rs-toolbar">
						<select class="peiwm-rs-select peiwm-open-premium-modal"><option><?php echo esc_html__( 'All sites', 'post-export-import-with-media' ); ?></option></select>
						<select class="peiwm-rs-select peiwm-open-premium-modal"><option><?php echo esc_html__( 'All statuses', 'post-export-import-with-media' ); ?></option></select>
						<button type="button" class="btn btn-ghost peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Clear log', 'post-export-import-with-media' ); ?></button>
					</div>
					<table class="peiwm-rs-table">
						<thead><tr><th></th><th><?php echo esc_html__( 'Direction', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'Item', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'Action', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'Site', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'When', 'post-export-import-with-media' ); ?></th><th></th></tr></thead>
						<tbody>
						<?php foreach ( $demo_log as $row ) : ?>
							<tr>
								<td><span class="peiwm-rs-dot is-<?php echo esc_attr( $row[0] ); ?>"></span></td>
								<td><?php echo esc_html( $row[1] ); ?></td>
								<td><?php echo esc_html( $row[2] ); ?></td>
								<td><?php echo esc_html( $row[3] ); ?></td>
								<td><?php echo esc_html( $row[4] ); ?></td>
								<td><?php echo esc_html( $row[5] ); ?></td>
								<td class="peiwm-rs-row-actions">
									<?php if ( 'ok' === $row[0] && __( 'In', 'post-export-import-with-media' ) === $row[1] ) : ?>
										<button type="button" class="btn btn-ghost peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Revert', 'post-export-import-with-media' ); ?></button>
									<?php endif; ?>
								</td>
							</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
			<?php else : ?>
				<div id="peiwm-rs-activity"></div>
			<?php endif; ?>
		</section>

		<!-- How it works -->
		<section class="peiwm-rs-panel" data-panel="how" hidden>
			<div class="peiwm-rs-guide">

				<div class="peiwm-rs-card peiwm-rs-guide-intro">
					<h2><?php echo esc_html__( 'What Remote Sync does', 'post-export-import-with-media' ); ?></h2>
					<p><?php echo esc_html__( 'Remote Sync links this WordPress site with your other sites. Posts, pages, SEO data, custom fields, categories, tags and images move between them automatically, so you can write on one site (for example your local site) and see the result on the others without exporting or importing files.', 'post-export-import-with-media' ); ?></p>
					<div class="peiwm-rs-guide-facts">
						<span><?php echo esc_html__( 'No passwords shared', 'post-export-import-with-media' ); ?></span>
						<span><?php echo esc_html__( 'Works with local sites', 'post-export-import-with-media' ); ?></span>
						<span><?php echo esc_html__( 'One update per edit session', 'post-export-import-with-media' ); ?></span>
						<span><?php echo esc_html__( 'Connect as many sites as you need', 'post-export-import-with-media' ); ?></span>
					</div>
					<nav class="peiwm-rs-guide-toc" aria-label="<?php echo esc_attr__( 'Guide sections', 'post-export-import-with-media' ); ?>">
						<a href="#peiwm-rs-g-start">1. <?php echo esc_html__( 'Before you start', 'post-export-import-with-media' ); ?></a>
						<a href="#peiwm-rs-g-connect">2. <?php echo esc_html__( 'Connect your sites', 'post-export-import-with-media' ); ?></a>
						<a href="#peiwm-rs-g-direction">3. <?php echo esc_html__( 'Choose a direction', 'post-export-import-with-media' ); ?></a>
						<a href="#peiwm-rs-g-settings">4. <?php echo esc_html__( 'Decide what syncs', 'post-export-import-with-media' ); ?></a>
						<a href="#peiwm-rs-g-live">5. <?php echo esc_html__( 'Live sync and the timer', 'post-export-import-with-media' ); ?></a>
						<a href="#peiwm-rs-g-safety"><?php echo esc_html__( 'Safety mode and Revert', 'post-export-import-with-media' ); ?></a>
						<a href="#peiwm-rs-g-import">6. <?php echo esc_html__( 'Bring existing content across', 'post-export-import-with-media' ); ?></a>
						<a href="#peiwm-rs-g-scope">7. <?php echo esc_html__( 'What is synced', 'post-export-import-with-media' ); ?></a>
						<a href="#peiwm-rs-g-security">8. <?php echo esc_html__( 'Security', 'post-export-import-with-media' ); ?></a>
						<a href="#peiwm-rs-g-faq"><?php echo esc_html__( 'Troubleshooting', 'post-export-import-with-media' ); ?></a>
					</nav>
				</div>

				<div class="peiwm-rs-card" id="peiwm-rs-g-start">
					<h2><span class="peiwm-rs-guide-n">1</span><?php echo esc_html__( 'Before you start', 'post-export-import-with-media' ); ?></h2>
					<ul class="peiwm-rs-guide-list">
						<li><?php echo esc_html__( 'Install and activate the PRO version on every site you want to connect.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'Log in as an administrator on both sites.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'For a perfect copy, use the same SEO plugin, ACF field groups and custom post types on both sites. Content still syncs without them, but their extra data has nowhere to go.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'Live sites should use HTTPS, and both sites need a correct clock (requests older than 5 minutes are refused for security).', 'post-export-import-with-media' ); ?></li>
					</ul>
				</div>

				<div class="peiwm-rs-card" id="peiwm-rs-g-connect">
					<h2><span class="peiwm-rs-guide-n">2</span><?php echo esc_html__( 'Connect your sites', 'post-export-import-with-media' ); ?></h2>
					<div class="peiwm-rs-grid-2">
						<div class="peiwm-rs-subcard">
							<h3><?php echo esc_html__( 'Two live sites (for example staging and production)', 'post-export-import-with-media' ); ?></h3>
							<ol class="peiwm-rs-guide-ol">
								<li><?php echo esc_html__( 'On site A, open Remote Sync and click "Generate key". Copy the key.', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'On site B, open Remote Sync and paste the key into "Paste a key from another site".', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'Pick a direction card (Two-way is the usual choice) and click "Connect".', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'Both sites now list each other under Connected Sites, with "Real-time" delivery in both directions.', 'post-export-import-with-media' ); ?></li>
							</ol>
						</div>
						<div class="peiwm-rs-subcard">
							<h3><?php echo esc_html__( 'A local site and a live site', 'post-export-import-with-media' ); ?></h3>
							<ol class="peiwm-rs-guide-ol">
								<li><?php echo esc_html__( 'Generate the key on the LIVE site.', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'Paste it on the LOCAL site and click "Connect".', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'The live site cannot reach your computer, so the local site collects the live site\'s changes itself. That direction shows "Polling". This is normal.', 'post-export-import-with-media' ); ?></li>
							</ol>
						</div>
					</div>
					<div class="peiwm-rs-note">
						<span class="peiwm-rs-note-icon" aria-hidden="true">i</span>
						<div><p><?php echo esc_html__( 'A key works once and expires after 24 hours. If connecting fails, generate a new key and try again.', 'post-export-import-with-media' ); ?></p></div>
					</div>
				</div>

				<div class="peiwm-rs-card" id="peiwm-rs-g-direction">
					<h2><span class="peiwm-rs-guide-n">3</span><?php echo esc_html__( 'Choose a direction', 'post-export-import-with-media' ); ?></h2>
					<div class="peiwm-rs-table-wrap">
						<table class="peiwm-rs-table peiwm-rs-guide-table">
							<thead><tr><th><?php echo esc_html__( 'Direction', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'What happens', 'post-export-import-with-media' ); ?></th><th><?php echo esc_html__( 'Use it when', 'post-export-import-with-media' ); ?></th></tr></thead>
							<tbody>
								<tr><td><strong><?php echo esc_html__( 'Two-way', 'post-export-import-with-media' ); ?></strong></td><td><?php echo esc_html__( 'Edits on either site are sent to the other.', 'post-export-import-with-media' ); ?></td><td><?php echo esc_html__( 'You edit on both sites, or a team works on both.', 'post-export-import-with-media' ); ?></td></tr>
								<tr><td><strong><?php echo esc_html__( 'Send only', 'post-export-import-with-media' ); ?></strong></td><td><?php echo esc_html__( 'This site sends its changes and never receives any.', 'post-export-import-with-media' ); ?></td><td><?php echo esc_html__( 'This site is the main source, for example your local or staging site.', 'post-export-import-with-media' ); ?></td></tr>
								<tr><td><strong><?php echo esc_html__( 'Receive only', 'post-export-import-with-media' ); ?></strong></td><td><?php echo esc_html__( 'This site accepts changes and never sends its own.', 'post-export-import-with-media' ); ?></td><td><?php echo esc_html__( 'This site is a copy, for example production that should only mirror staging.', 'post-export-import-with-media' ); ?></td></tr>
							</tbody>
						</table>
					</div>
					<p class="peiwm-rs-guide-muted"><?php echo esc_html__( 'The other site is set to the matching direction automatically.', 'post-export-import-with-media' ); ?></p>
				</div>

				<div class="peiwm-rs-card" id="peiwm-rs-g-settings">
					<h2><span class="peiwm-rs-guide-n">4</span><?php echo esc_html__( 'Decide what syncs', 'post-export-import-with-media' ); ?></h2>
					<p><?php echo esc_html__( 'Click "Settings" on a connected site to adjust it:', 'post-export-import-with-media' ); ?></p>
					<dl class="peiwm-rs-guide-dl">
						<dt><?php echo esc_html__( 'Auto-sync', 'post-export-import-with-media' ); ?></dt><dd><?php echo esc_html__( 'Send and receive changes automatically. Turn it off to sync only when you use Import & Push.', 'post-export-import-with-media' ); ?></dd>
						<dt><?php echo esc_html__( 'Enabled', 'post-export-import-with-media' ); ?></dt><dd><?php echo esc_html__( 'Pauses the connection completely without removing it.', 'post-export-import-with-media' ); ?></dd>
						<dt><?php echo esc_html__( 'Post types to sync', 'post-export-import-with-media' ); ?></dt><dd><?php echo esc_html__( 'Only the ticked types are synced (Posts and Pages by default).', 'post-export-import-with-media' ); ?></dd>
						<dt><?php echo esc_html__( 'Sync media files', 'post-export-import-with-media' ); ?></dt><dd><?php echo esc_html__( 'Copies featured images, images used in content and new Media Library uploads.', 'post-export-import-with-media' ); ?></dd>
						<dt><?php echo esc_html__( 'Sync trash and restore', 'post-export-import-with-media' ); ?></dt><dd><?php echo esc_html__( 'Moving a post to the trash, or restoring it, does the same on the other site.', 'post-export-import-with-media' ); ?></dd>
						<dt><?php echo esc_html__( 'Sync permanent deletes', 'post-export-import-with-media' ); ?></dt><dd><?php echo esc_html__( 'Deleting a post forever also deletes it forever on the other site. Off by default, because it cannot be undone.', 'post-export-import-with-media' ); ?></dd>
						<dt><?php echo esc_html__( 'Status of new posts', 'post-export-import-with-media' ); ?></dt><dd><?php echo esc_html__( '"Keep the original status" copies published posts as published. "Always create as draft" lets you review new posts before they go live.', 'post-export-import-with-media' ); ?></dd>
						<dt><?php echo esc_html__( 'If both sites changed a post', 'post-export-import-with-media' ); ?></dt><dd><?php echo esc_html__( '"Newest edit wins" keeps the most recent version (recommended). You can also always prefer this site or the other site.', 'post-export-import-with-media' ); ?></dd>
					</dl>
				</div>

				<div class="peiwm-rs-card" id="peiwm-rs-g-live">
					<h2><span class="peiwm-rs-guide-n">5</span><?php echo esc_html__( 'Live sync and the timer', 'post-export-import-with-media' ); ?></h2>
					<p><?php echo esc_html__( 'Changes are not sent on every save. When you save a post, a timer starts for that post (5 minutes by default). Every new save restarts the timer. When the timer ends, the latest version is sent once. This keeps your sites fast, even if you save the same post many times.', 'post-export-import-with-media' ); ?></p>
					<ul class="peiwm-rs-guide-list">
						<li><?php echo esc_html__( 'Change the delay in the "Live sync" card: Instant, or 1, 2, 5, 10, 15, 30 or 60 minutes.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'While you edit, a small box in the corner of the editor shows the countdown, with "Push now" to send immediately and "Stop" to cancel this update.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'The "Pending live sync" list shows every waiting post, with the same controls.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'Logging out sends everything that is waiting straight away.', 'post-export-import-with-media' ); ?></li>
					</ul>
					<div class="peiwm-rs-note">
						<span class="peiwm-rs-note-icon" aria-hidden="true">i</span>
						<div>
							<strong><?php echo esc_html__( 'If you close the browser without logging out', 'post-export-import-with-media' ); ?></strong>
							<p><?php echo esc_html__( 'A live site sends the waiting changes on its own when the timer ends. A local site sends them the next time you open its admin area, because a sleeping computer runs nothing in the background. If the Live sync card warns that background sync may be delayed, add the server cron line it shows.', 'post-export-import-with-media' ); ?></p>
						</div>
					</div>
				</div>

				<div class="peiwm-rs-card" id="peiwm-rs-g-safety">
					<h2><span class="peiwm-rs-guide-n peiwm-rs-guide-n-shield" aria-hidden="true">&#10003;</span><?php echo esc_html__( 'Safety mode and Revert', 'post-export-import-with-media' ); ?></h2>
					<p><?php echo esc_html__( 'Safety mode protects the site that receives changes. Before another site updates, creates or trashes a post here, Remote Sync keeps what it needs to undo that change. It is on by default, and you can turn it off in the "Live sync" card.', 'post-export-import-with-media' ); ?></p>
					<ol class="peiwm-rs-guide-ol">
						<li><?php echo esc_html__( 'Open the Activity tab. Incoming changes that can be undone show a "Revert" button. Hover over it to see how long the copy is kept.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'Click "Revert" and confirm. An updated post goes back to its earlier title, content, SEO, custom fields, categories, tags and featured image. A post that sync created is moved to the trash. A post that sync trashed is restored.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'A new "reverted" entry appears in Activity, and the button disappears because each copy can be used once.', 'post-export-import-with-media' ); ?></li>
					</ol>
					<div class="peiwm-rs-note">
						<span class="peiwm-rs-note-icon" aria-hidden="true">i</span>
						<div>
							<strong><?php echo esc_html__( 'Good to know', 'post-export-import-with-media' ); ?></strong>
							<p><?php echo esc_html__( 'Copies are kept for 24 hours, then delete themselves. To save space, at most 3 copies are kept per post and 20 MB in total; the oldest go first. Clearing the activity log or turning safety mode off deletes all copies.', 'post-export-import-with-media' ); ?></p>
							<p><?php echo esc_html__( 'A revert changes this site only and is not sent back. A newer edit on the other site will update the post again. Permanent deletes cannot be reverted, so keep "Sync permanent deletes" off unless you need it.', 'post-export-import-with-media' ); ?></p>
						</div>
					</div>
				</div>

				<div class="peiwm-rs-card" id="peiwm-rs-g-import">
					<h2><span class="peiwm-rs-guide-n">6</span><?php echo esc_html__( 'Bring existing content across', 'post-export-import-with-media' ); ?></h2>
					<p><?php echo esc_html__( 'Live sync only sends changes made after you connect. To copy content that already exists:', 'post-export-import-with-media' ); ?></p>
					<ol class="peiwm-rs-guide-ol">
						<li><?php echo esc_html__( 'Open the "Import & Push" tab and choose the connected site.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'Choose "Import from site" to bring its posts here, or "Push to site" to send posts from here.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'Pick the post type, search or filter, tick the posts and click the button. Progress and results appear below the list.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'Posts marked "Already linked" exist on both sites and will be updated, not duplicated.', 'post-export-import-with-media' ); ?></li>
					</ol>
					<p class="peiwm-rs-guide-muted"><?php echo esc_html__( 'To send everything at once, use "Full resync" on a connected site. It runs in the background.', 'post-export-import-with-media' ); ?></p>
				</div>

				<div class="peiwm-rs-card" id="peiwm-rs-g-scope">
					<h2><span class="peiwm-rs-guide-n">7</span><?php echo esc_html__( 'What is synced', 'post-export-import-with-media' ); ?></h2>
					<div class="peiwm-rs-grid-2">
						<div class="peiwm-rs-subcard peiwm-rs-guide-yes">
							<h3><?php echo esc_html__( 'Included', 'post-export-import-with-media' ); ?></h3>
							<ul class="peiwm-rs-guide-list">
								<li><?php echo esc_html__( 'Title, content, excerpt, slug, status, date, author and page order', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'SEO title, description, focus keyword and other SEO data', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'Custom fields and ACF fields', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'Categories, tags and custom taxonomies, including their SEO', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'Featured images, images inside content, and image title, caption and alt text', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'Parent pages, page templates and post formats', 'post-export-import-with-media' ); ?></li>
							</ul>
						</div>
						<div class="peiwm-rs-subcard peiwm-rs-guide-no">
							<h3><?php echo esc_html__( 'Not included', 'post-export-import-with-media' ); ?></h3>
							<ul class="peiwm-rs-guide-list">
								<li><?php echo esc_html__( 'Users, comments, menus, widgets and site settings (use the other Export/Import tools for these)', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'Store orders, coupons and other private records, which are always blocked', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'Theme templates and ACF field group definitions', 'post-export-import-with-media' ); ?></li>
								<li><?php echo esc_html__( 'Removing a custom field does not remove it on the other site', 'post-export-import-with-media' ); ?></li>
							</ul>
						</div>
					</div>
				</div>

				<div class="peiwm-rs-card" id="peiwm-rs-g-security">
					<h2><span class="peiwm-rs-guide-n">8</span><?php echo esc_html__( 'Security', 'post-export-import-with-media' ); ?></h2>
					<ul class="peiwm-rs-guide-list">
						<li><?php echo esc_html__( 'No usernames or passwords are exchanged. Each connection has its own secret, stored encrypted.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'Every request between sites is signed and expires after 5 minutes. Copied or altered requests are refused.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'Connection keys work once and expire after 24 hours.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'A connected site can only read or write the post types you allow. Uploaded files are checked, and executable files are refused.', 'post-export-import-with-media' ); ?></li>
						<li><?php echo esc_html__( 'Only administrators can manage connections. Disconnecting a site locks it out immediately.', 'post-export-import-with-media' ); ?></li>
					</ul>
				</div>

				<div class="peiwm-rs-card" id="peiwm-rs-g-faq">
					<h2><span class="peiwm-rs-guide-n">?</span><?php echo esc_html__( 'Troubleshooting', 'post-export-import-with-media' ); ?></h2>
					<div class="peiwm-rs-faq">
						<details>
							<summary><?php echo esc_html__( 'My edit has not appeared on the other site', 'post-export-import-with-media' ); ?></summary>
							<p><?php echo esc_html__( 'Check the "Pending live sync" list: the timer may still be running. Click "Push now" to send it. Then open the Activity tab: a red entry explains what went wrong.', 'post-export-import-with-media' ); ?></p>
						</details>
						<details>
							<summary><?php echo esc_html__( 'Activity says "Skipped"', 'post-export-import-with-media' ); ?></summary>
							<p><?php echo esc_html__( 'The message tells you why: the post type is not ticked for that site, trash or delete sync is off, the post is already identical, or the other site has a newer edit. Change the site\'s Settings if needed and save the post again.', 'post-export-import-with-media' ); ?></p>
						</details>
						<details>
							<summary><?php echo esc_html__( '"Request expired" or "Invalid signature"', 'post-export-import-with-media' ); ?></summary>
							<p><?php echo esc_html__( 'The clock on one site is wrong, or the connection was removed on the other site. Fix the server time, or disconnect and connect again with a new key.', 'post-export-import-with-media' ); ?></p>
						</details>
						<details>
							<summary><?php echo esc_html__( 'Images are missing', 'post-export-import-with-media' ); ?></summary>
							<p><?php echo esc_html__( 'Make sure "Sync media files" is on for that site, and that the receiving site allows the file type. Very large files may be refused by the server\'s upload limits.', 'post-export-import-with-media' ); ?></p>
						</details>
						<details>
							<summary><?php echo esc_html__( 'A sync overwrote my post. How do I get the old version back?', 'post-export-import-with-media' ); ?></summary>
							<p><?php echo esc_html__( 'Within 24 hours, open the Activity tab and click "Revert" next to that change. If there is no button, safety mode was off, the copy has expired, or it was already used. You can also try the post\'s Revisions screen, which restores the title and content.', 'post-export-import-with-media' ); ?></p>
						</details>
						<details>
							<summary><?php echo esc_html__( '"Blocked the request" or "You are restricted from accessing this site"', 'post-export-import-with-media' ); ?></summary>
							<p><?php echo esc_html__( 'A security plugin, firewall or your host on the other site stopped the request before Remote Sync saw it. Open that tool on the other site, check its block list or activity log, and add this site\'s server IP address to its allow list (whitelist). If both sites are on the same server, it is that server\'s own IP address.', 'post-export-import-with-media' ); ?></p>
						</details>
						<details>
							<summary><?php echo esc_html__( 'Import or Push is greyed out', 'post-export-import-with-media' ); ?></summary>
							<p><?php echo esc_html__( 'The connection\'s direction does not allow it: "Send only" can only push and "Receive only" can only import. Change the Direction to Two-way in the site\'s Settings on both sites, or disconnect and connect again with Two-way.', 'post-export-import-with-media' ); ?></p>
						</details>
						<details>
							<summary><?php echo esc_html__( 'The post is in the trash on the other site', 'post-export-import-with-media' ); ?></summary>
							<p><?php echo esc_html__( 'Push or Import it again: the copy in the trash is restored and updated, not duplicated. Live sync still updates a trashed copy but leaves it in the trash, so a post you trashed on purpose does not come back on its own.', 'post-export-import-with-media' ); ?></p>
						</details>
						<details>
							<summary><?php echo esc_html__( 'Will posts be duplicated?', 'post-export-import-with-media' ); ?></summary>
							<p><?php echo esc_html__( 'No. Each post is linked to its copy on the other site, and existing posts with the same slug are matched the first time. Later changes update the linked copy.', 'post-export-import-with-media' ); ?></p>
						</details>
						<details>
							<summary><?php echo esc_html__( 'How do I stop syncing with a site?', 'post-export-import-with-media' ); ?></summary>
							<p><?php echo esc_html__( 'Untick "Enabled" in its Settings to pause, or click "Disconnect" to remove the connection. Content that was already copied stays where it is.', 'post-export-import-with-media' ); ?></p>
						</details>
					</div>
				</div>

			</div>
			<?php if ( $peiwm_rs_locked ) : ?>
				<div class="peiwm-rs-center">
					<button type="button" class="btn btn-primary peiwm-rs-btn peiwm-open-premium-modal"><?php echo esc_html__( 'Unlock Remote Sync with PRO', 'post-export-import-with-media' ); ?></button>
				</div>
			<?php endif; ?>
		</section>
	</div>
</div>
<?php if ( $peiwm_rs_locked ) : ?>
<script>
jQuery(function ($) {
	var $app = $('#peiwm-rs-app');
	$app.on('click', '.peiwm-rs-tab', function () {
		var tab = $(this).data('tab');
		$app.find('.peiwm-rs-tab').removeClass('is-active');
		$(this).addClass('is-active');
		$app.find('.peiwm-rs-panel').prop('hidden', true).removeClass('is-active');
		$app.find('.peiwm-rs-panel[data-panel="' + tab + '"]').prop('hidden', false).addClass('is-active');
	});
	// The guide stays readable: clicks inside it never open the upgrade modal.
	$app.on('click', '.peiwm-rs-guide', function (e) { e.stopPropagation(); });
	// Form controls are skipped by the shared modal handler, so open the modal for them here.
	$app.on('mousedown click', '.peiwm-rs-body select, .peiwm-rs-body textarea, .peiwm-rs-body input, .peiwm-rs-body label', function (e) {
		if ($(e.target).closest('.peiwm-rs-guide').length) { return; }
		e.preventDefault();
		$('#peiwm-premium-modal').show().addClass('peiwm-show');
	});
});
</script>
<?php endif; ?>
<script>
jQuery(function ($) {
	var $app = $('#peiwm-rs-app');
	// Journey steps switch tabs; the active step follows the active tab.
	function syncSteps() {
		var tab = $app.find('.peiwm-rs-tab.is-active').data('tab') || 'sites';
		var $steps = $app.find('.peiwm-rs-journey .step').removeClass('active');
		$steps.filter('[data-rs-goto="' + tab + '"]').first().addClass('active');
	}
	$app.on('click', '.peiwm-rs-journey .step', function () {
		var $btn = $(this);
		$app.find('.peiwm-rs-tab[data-tab="' + $btn.data('rs-goto') + '"]').trigger('click');
		$app.find('.peiwm-rs-journey .step').removeClass('active');
		$btn.addClass('active');
	});
	$app.on('click', '.peiwm-rs-tab', function () { setTimeout(syncSteps, 0); });
	$(window).on('load', syncSteps);
});
</script>
