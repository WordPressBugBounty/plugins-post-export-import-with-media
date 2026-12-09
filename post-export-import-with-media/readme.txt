=== Post Export Import with Media ===
Contributors: wpazleen
Tags: export, import, migration, export media, backup
Requires at least: 6.7
Tested up to: 7.2
Requires PHP: 7.4
Stable tag: 1.20.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Export and import WordPress posts with media files, plus pages, users, menus, widgets, themes and settings. No broken images after migration.

== Description ==

Post Export Import with Media lets you export and import WordPress posts with media, along with pages, custom post types, ACF fields, users, widgets, menus, themes, plugins and site settings. The default WordPress exporter writes a reference to each image and leaves the file behind. This plugin downloads the actual image files during import, reattaches them with their metadata, and rewrites image URLs for the new site, so featured images and inline images keep working.

**Move posts with their real image files, then audit and repair what you moved, from one plugin.**

That second half matters. After a migration you usually find old staging URLs, missing featured images, duplicate posts and images nobody uses. The Post Tools & Migration Suite inside the plugin finds those problems and fixes them: a domain replacer, find and replace with a dry-run preview, a duplicate post detector, a missing featured image finder, a post health scanner, visual post diff, and SEO checks.

Plenty of plugins cover part of this job. WP All Export builds custom CSV and XML files one post type at a time, and Export media with selected content adds an attachments checkbox to the core WordPress exporter. Post Export Import with Media handles posts, media, users and site configuration as one export and import workflow, with a preview step, progress tracking and post-migration cleanup tools.

Support: [WordPress.org support forum](https://wordpress.org/support/plugin/post-export-import-with-media/) | Source: [GitHub](https://github.com/wpazleen/post-export-import-with-media)

= Why people install it =

* Featured images and inline content images come across as real files in the Media Library, not links back to the old site.
* Image URLs are rewritten on import, including localhost and staging URLs that would not resolve on the new site.
* You preview content before import and choose its status (Draft, Pending, Private, Published or preserve the original).
* Users come with hashed passwords, roles and meta, so people can log in on the new site.
* Batch processing settings and a retry list help large sites finish without timeouts.
* Media Health & Audit and the Media Title & ALT Editor clean up your library after the move.

== Export and Import WordPress Posts with Media ==

This is the core of the plugin. Posts export with their attached media files, metadata, categories, tags and custom fields, and the importer finds every image the content needs.

* Automatic detection and download of featured images, gallery images and inline content images during import
* Smart image handling: existing media is reused when it matches, and missing files are downloaded
* Smart Image Matching Strategy with three modes: verify only fallback matches (fastest), verify all matches by file size to avoid duplicate filename mix-ups, or always download fresh images from the source
* Reused media is linked to the imported post by updating its "Uploaded to" relationship
* Selective export of specific posts or pages instead of the whole site
* Date range filter with custom From and To dates before export
* Preview and pick the items you want before import
* Import Post Status Control: Draft, Pending, Private, Published, or Preserve Original
* WPML multilingual language support
* Real-time progress bar and timestamped logs

== Pages Export and Import with Hierarchy ==

Pages keep their structure when they move. Parent and child relationships, template assignments, page attributes and metadata come across with the content, and featured and inline images are handled the same way as posts. You can export every page or only the ones you select.

== Custom Post Types and ACF Field Export ==

Custom Post Types export with all their posts, taxonomies, terms and linked media. Advanced Custom Fields (ACF) field groups, values and custom meta fields are included, and the relationships between posts, fields and taxonomies are kept. You can export one CPT or several.

== Export and Import WordPress Users ==

User export covers login, email, display name, roles, registration info, user meta, capabilities and plugin-defined role data. Passwords travel as hashes so people can sign in right after import.

* WooCommerce customer data: billing, shipping and last active
* ACF fields attached to user profiles
* Author mapping by username or email instead of by ID, including CPT authorship
* Auto-create missing users, or assign content to the current admin
* Set a default password for all imported users
* Send a welcome email with login details (if your site can send email)
* Try to keep original user IDs, with conflicts written to the log

== Media Health Audit and Unused Image Cleanup ==

Media Health & Audit scans the whole Media Library for unattached and unused images and gives the library a health score. It reports 9 metrics, including Health Score %, unused count, total unused size, and a risk and confidence breakdown.

The Review Unused Media dashboard lists each file with its thumbnail, title and filename. Filter by risk level (Critical, High, Medium, Low, Very Low) or confidence score, search by title or filename, then mark a file Safe to keep it or Exclude it from future scans. Single and bulk trashing are available from the same dashboard.

== Bulk Edit Image ALT Text and Media Titles ==

The Media Title & ALT Editor is a bulk editing grid for image titles and ALT text. Edit inline, see a real-time diff of what you changed, filter for images with missing ALT text, and round-trip changes through CSV export and import.

== Post Tools & Migration Suite ==

These tools are for the work that starts after content lands on the new site. You find them under Export/Import Posts > Migration utilities.

* Internal Link Finder & Domain Replacer: scans content, excerpts and custom fields for staging URLs, old domains and broken links, then updates all of them or only the posts you pick.
* Find & Replace: search and replace text, shortcodes and URLs across posts, pages and custom post types, with a dry-run diff preview and selective execution.
* Visual Post Compare & Diff: side-by-side diff of two posts or revisions, covering title, slug, excerpt, content, status and metadata.
* Post Health & Cleanup Scanner: finds unassigned categories, missing tags, duplicate slugs and broken image URLs, with one-click cleanup.
* Missing Featured Image Finder: lists posts without a featured image and can set one from an image already in the content.
* Duplicate Post & Page Detector: groups duplicates by exact title, slug or content hash and removes the extras while keeping the original.
* Orphaned & Unlinked Post Finder: finds posts with no incoming internal links or no taxonomy, which helps crawl depth.
* Post SEO Analysis & Diff: site-wide SEO scan and compare, a Google search result snippet preview for any post, and a quick-fix metadata editor.
* Bulk SEO Meta Editor: edit SEO titles, meta descriptions and focus keywords of many posts in one grid, filter for posts missing any of the three, and fill empty ones with AI. Changes save to your active SEO plugin, Rankmira included.
* Database Cleanup: scans for old revisions, auto-drafts, old trashed posts, orphaned post and term meta and expired transients, with settings for how many revisions to keep and how old trash must be. Cleanup is permanent, so take a backup first.
* Undo History: bulk changes made with the tools (Find & Replace, fixes, AI edits, trashing, SEO edits) can be rolled back for 30 days.
* AI Connection: add your own provider and API key (OpenAI, Anthropic Claude, Google Gemini, OpenRouter, Mistral AI, Groq, DeepSeek, xAI Grok, Ollama, LM Studio or a custom OpenAI-compatible endpoint), set a daily request limit and test the connection. It powers ALT text and title suggestions in the Media ALT Editor and SEO titles and descriptions in the Bulk SEO Meta Editor.
* Bulk delete with confirmation dialogs.

SEO data moves with your content. Rankmira, Rank Math, Yoast SEO, SEOPress, All in One SEO and The SEO Framework metadata, including category and tag archive SEO, is read on export and restored on import.

== Remote Sync Between WordPress Sites ==

Remote Sync connects this site to your other WordPress sites, such as staging and production, or a local site and a live site. Posts, pages, SEO data, custom fields, ACF fields, categories, tags and images then move between them without exporting or importing files. You find it under Export/Import Posts > Remote Sync.

* Connect sites with a one-time key: generate it on one site and paste it on the other. No usernames or passwords are shared.
* Connect as many sites as you need, and choose Two-way, Send only or Receive only for each one.
* Live sync: new posts, edits, trash and restore follow automatically. Deleting a post forever is synced only if you turn that on.
* A per-post timer (Instant up to 60 minutes) bundles a burst of saves into one update, so your site stays fast. The editor shows a countdown with Push now and Stop buttons.
* Works with local sites: the local site collects changes from the live site, and anything waiting is sent when you log out.
* Import & Push: copy existing posts from a connected site, or push selected posts to it, with search and filters. Linked posts are updated, not duplicated.
* Choose which post types, media, trash and delete actions each site syncs, how new posts arrive (keep the status or always draft), and who wins when both sites changed a post.
* Safety mode keeps a copy of a post for 24 hours before another site changes it, so you can revert that change from the Activity log in one click. Copies delete themselves automatically.
* Every request between sites is signed and expires after 5 minutes, and executable files are refused. A connected site only reaches the post types you allow.
* An Activity log and a built-in How it works guide explain what happened and how to fix it.

== WordPress Settings, Widgets and Menus Backup ==

Settings export covers seven groups: General, Writing, Reading, Discussion, Media, Permalinks and Privacy, plus the site icon. On import you choose which groups to apply, and the log shows success or failure per setting. Deprecated WordPress options are handled automatically.

Widgets export with their configuration, positions and sidebar assignments, including custom HTML and media widgets. Navigation menus keep their structure, item hierarchy, custom properties, menu locations and theme assignments.

== Themes and Plugins Backup as ZIP ==

Export the active theme, all themes or selected themes, and the same for plugins. Each is packaged as a ZIP with the correct directory structure. On import you can replace the existing copy or keep both, and themes and plugins can be activated automatically afterwards.

== Batch Processing and Scheduled Exports ==

Large sites often time out during export. Batch Processing Settings control how many items run per batch, how many requests run at once, and the maximum size of a media ZIP before it splits. A recommended preset is offered based on your content size, and anything that fails or times out is listed afterwards with a one-click retry.

Scheduled Exports run Daily, Weekly or Monthly for posts, pages, media, settings, CPT/ACF data and users, with email notifications and rotation of older backups.

== Admin Tools ==

* Admin download buttons on the Themes and Plugins screens
* Media Statistics with file types, sizes and usage
* System Configuration Test that checks your server before a large import
* More Tools screen listing other plugins from the same team

== Who It Is For ==

* Developers cloning content to a staging or development site
* Site owners moving content to a new host or domain
* Agencies packaging content, menus and settings for a client handoff
* Editors who manage content across several WordPress installations
* Anyone who needs a content backup that includes the image files

== Progress Tracking and Logs ==

Each export and import shows a progress bar with percentage, timestamped logs marked success, warning or error, counts of items imported, skipped and failed, error messages that say what to do next, and a summary with file information at the end.

== Installation ==

= Automatic installation =

1. In your WordPress admin, go to Plugins > Add New.
2. Search for "Post Export Import with Media".
3. Click Install Now, then Activate.

= Manual installation =

1. Download the plugin ZIP from WordPress.org.
2. Upload the post-export-import-with-media folder to /wp-content/plugins/.
3. Activate the plugin from the Plugins screen.

= First steps =

1. Install and activate the plugin on both the source site and the destination site.
2. On large sites, run the System Configuration Test and review Batch Processing Settings first.
3. Export from the source site, then import the file on the destination site, previewing the content and choosing a post status before you confirm.

Requirements: WordPress 6.7 or later, PHP 7.4 or later.

== External Services ==

This plugin connects to external services only when the related feature is used.

= Freemius (licensing SDK and checkout) =
* Purpose: the plugin bundles the Freemius SDK for licensing, account and update handling, and loads the Freemius checkout when you open the checkout dialog.
* Data sent: the SDK sends site and account details needed for licensing and updates (such as site URL, plugin and WordPress versions) after you opt in. The checkout script itself sends no form data when it loads.
* When it connects: when you opt in or manage your account, when WordPress checks for updates, and when you open the checkout dialog in the WordPress admin.
* Service URLs: https://api.freemius.com and https://checkout.freemius.com
* Terms: https://freemius.com/terms/
* Privacy Policy: https://freemius.com/privacy/

= Media download from the source site =
* Purpose: downloads image files referenced in your import file so they can be attached to the imported posts.
* Data sent: a standard request for each image URL found in the import file.
* When it connects: during an import you start, and only for media URLs inside the file you provide (for example the original domain, a staging URL or localhost). It is not a background or scheduled connection.
* Service URL: the domain of the site your import file came from.

= WordPress.org Plugin Directory API =
* Purpose: shows live version numbers and icons on the More Tools screen.
* Data sent: no data about your site or its content.
* When it connects: only when you open the More Tools screen. Results are cached locally for 10 days.
* Service URL: https://api.wordpress.org
* Privacy Policy: https://wordpress.org/about/privacy/

= Google Drive (Google Drive Storage Mode) =
* Purpose: saves scheduled backup files to a "PEIWM Backups" folder in your Google Drive.
* Data sent: the backup files you choose to store, and the Google OAuth Client ID and Secret you create yourself in Google Cloud Console to authorize the connection.
* When it connects: only when you enable Google Drive Storage Mode and connect your account.
* Service URL: https://drive.google.com and https://www.googleapis.com
* Terms: https://policies.google.com/terms
* Privacy Policy: https://policies.google.com/privacy

= AI provider you choose (AI Connection) =
* Purpose: generates suggested titles, ALT text and SEO descriptions in the Media Title & ALT Editor and the Bulk SEO Meta Editor.
* Data sent: the post content, or the image itself for ALT text, for the items you ask the AI to process, together with the API key you entered. Your key is stored encrypted on your site.
* When it connects: only when you set up AI Connection and run an AI action. No provider is called by default.
* Service URL: depends on the provider you select: OpenAI (https://openai.com/policies/privacy-policy), Anthropic (https://www.anthropic.com/legal/privacy), Google Gemini (https://policies.google.com/privacy), OpenRouter (https://openrouter.ai/privacy), Mistral AI, Groq, DeepSeek, xAI, or a local Ollama or LM Studio server on your own machine. Read the terms and privacy policy of the provider you pick.

= Your connected WordPress sites (Remote Sync) =
* Purpose: keeps posts, pages, SEO data, custom fields, terms and media in step between WordPress sites you connect.
* Data sent: the content, metadata, terms and media files of the post types you choose to sync, sent only to the sites you connected. Each request is signed with a secret that is unique to that connection.
* When it connects: only after you connect another site with a connection key, and then when content changes or you run Import & Push. Nothing is sent before you connect a site.
* Service URL: the address of each WordPress site you connect. These are your own sites, so their terms and privacy policies are your own.

== Source Code ==

The source files for all compiled and minified JavaScript and CSS in this plugin are public on GitHub:

https://github.com/wpazleen/post-export-import-with-media

Build instructions:

1. Clone the repository.
2. Run `npm install` in the root to install dependencies.
3. Run `npm run build` to compile the JavaScript and CSS.
4. Compiled output is written to /build/js/ and /build/css/, matching what ships in the plugin.

Bug reports and pull requests are welcome.

== Frequently Asked Questions ==

= What does Post Export Import with Media do? =
It exports and imports WordPress posts, pages, custom post types, users, widgets, menus, themes, plugins and settings between sites, and it brings the real image files along. After import it gives you tools to find broken links, old domains, duplicate posts, missing featured images and unused media.

= How is Post Export Import with Media different from other export and import plugins? =
Most export plugins either build spreadsheets of post data or patch the core exporter so attachments are listed. This plugin downloads and reattaches the actual image files, rewrites image URLs for the new site, and then helps you audit and repair the moved content. Users, widgets, menus, themes, plugins and settings are handled in the same plugin.

= Does this plugin import featured images and galleries? =
Yes. Featured images, gallery images and any media attached to or embedded in a post's content are detected and imported automatically. There is no separate media step.

= Why does the default WordPress exporter leave my images behind? =
The core exporter writes an XML file with references to media, not the image files themselves. If the old site is offline or the URLs point to localhost, those images never arrive. Post Export Import with Media downloads the files during import and attaches them to the imported posts.

= Will my images keep working after I move my site to a new domain? =
Yes. During import, image URLs in post content are rewritten to point at the new site, including localhost and staging URLs. For other links that still point at the old domain, use the Internal Link Finder & Domain Replacer.

= Can I export only specific posts or pages? =
Yes. Selective Export lets you pick individual posts or pages, or filter by a From and To date range. On import you get a preview and choose exactly which items to bring in.

= Will importing overwrite my existing posts? =
No, not by default. The plugin imports new posts and media and leaves existing content on the destination site untouched. You can also import everything as Draft to review it before anything goes live.

= How does the Smart Image Matching Strategy work? =
It decides when to reuse an image that already exists on the destination site and when to download it. "Verify only fallback matches" is the fastest, "Verify all matches" checks file size to avoid two different images with the same filename, and "Always download fresh" ignores existing files.

= Does it work with Advanced Custom Fields and Custom Post Types? =
Yes. Custom Post Types export with their posts, taxonomies and media, and ACF field groups and values come across with them. ACF fields on user profiles are supported in the user export too.

= Can I export and import WordPress users with their passwords? =
Yes. Users export with roles, capabilities and user meta, and passwords travel as hashes so people can log in right away. You can map authors by username or email, auto-create missing users, or assign imported content to your own admin account.

= Does it work with WooCommerce? =
It exports WooCommerce customer data attached to users, including billing, shipping and last active details. It is built for general WordPress content, so for WooCommerce orders and coupons a dedicated WooCommerce export plugin is the better fit.

= Can I export widgets, menus, themes and plugins too? =
Yes. Widgets with their sidebar assignments, full navigation menus with locations, themes (active, all or selected) and plugins (active, all or selected) can all be exported. Themes and plugins are packaged as ZIP files and can be activated automatically after import.

= Which WordPress settings can I export? =
General, Writing, Reading, Discussion, Media, Permalinks and Privacy, plus your site icon. You choose which groups to import, and the log shows what succeeded or failed for each setting.

= How does it handle large sites that time out during export? =
Batch Processing Settings control items per batch, concurrent requests and the maximum media ZIP size before it splits. A recommended preset is available, and anything that fails or times out is listed afterwards with a one-click retry.

= Can exports run automatically on a schedule? =
Yes. Scheduled Exports run Daily, Weekly or Monthly for posts, pages, media, settings, CPT/ACF data and users. You get email notifications, and older backups are rotated out.

= Does it support multilingual sites? =
Yes. WPML language support can be enabled, and language assignments are kept when posts and pages move between sites that run the same multilingual setup.

= How does Media Health & Audit find unused images? =
It scans the Media Library for unattached and unused files, calculates a Health Score, and assigns each file a risk level (Critical to Very Low) and a confidence score. You review them in the Review Unused Media dashboard and mark each one Safe or Exclude before any cleanup.

= Can I bulk edit image ALT text? =
Yes. The Media Title & ALT Editor lets you edit titles and ALT text inline, filter for images missing ALT text, and see a diff of your changes. You can also export to CSV, edit in a spreadsheet and import the CSV back.

= Does it keep my SEO plugin data when I move posts? =
Yes. Rankmira, Rank Math, Yoast SEO, SEOPress, All in One SEO and The SEO Framework metadata is exported with each post and restored on import, including category and tag archive SEO. The Bulk SEO Meta Editor then lets you review SEO titles, meta descriptions and focus keywords in one grid.

= Which AI providers can I connect, and where does my API key go? =
The AI Connection screen lets you pick OpenAI, Anthropic Claude, Google Gemini, OpenRouter, Mistral AI, Groq, DeepSeek, xAI Grok, Ollama, LM Studio or a custom OpenAI-compatible endpoint, and paste your own API key. The AI is optional and only suggests titles, ALT text and SEO descriptions that you review.

= Can I clean up old revisions and expired transients? =
Yes. Database Cleanup scans for old revisions, auto-drafts, old trashed posts, orphaned post and term meta and expired transients. You choose how many revisions to keep and how old trash must be before it is removed.

= How is it different from WP All Export? =
WP All Export is strong at building custom CSV, XML and spreadsheet files, with full control over columns, but it exports one post type at a time and handles media through the parent post. Post Export Import with Media is built for moving content between WordPress sites, detecting and downloading featured and inline images automatically and adding users, widgets, menus, themes, plugins and settings.

= Is this a good alternative to Export media with selected content? =
Export media with selected content is a small, well-rated add-on that makes the core exporter include linked attachments. Post Export Import with Media replaces that workflow with its own exporter and importer, adding image matching, URL rewriting on import, a content preview and post-migration cleanup tools.

= Does it send my content or personal data anywhere? Is it GDPR friendly? =
Exports and imports run on your own servers, and the plugin does not send your content to its developers. It connects to outside services only for the features listed under External Services, such as downloading images from your source site during import or Google Drive storage if you turn it on. User exports contain personal data, so store and transfer those files the way your privacy policy requires.

= Will it slow down my website? =
No. The export, import and audit tools run in the WordPress admin when you start them, not on front-end page loads. Scheduled Exports run on the schedule you set, and batch settings let you lower the load on smaller servers.

= Do I need coding or server knowledge to use it? =
No. Every tool has its own screen in the WordPress admin with a progress bar. The System Configuration Test checks your server before a large import so you know what to expect.

= Where do I get help if something doesn't work? =
Post in the [support forum](https://wordpress.org/support/plugin/post-export-import-with-media/) on WordPress.org. Include your WordPress version, PHP version and the step that failed, and paste the System Configuration Test results if the problem is with an import.

== Screenshots ==

1. Export and import posts with media dashboard, with selective export, date range filter and image matching options.
2. Pages export and import screen that keeps parent and child page hierarchy and templates.
3. Themes and plugins backup screen for exporting active, all or selected themes and plugins as ZIP files.
4. WordPress settings export and import screen with the seven settings groups and site icon.

== Changelog ==

= 1.20.0 – 2026-12-09 =
* New: Remote Sync menu to connect several WordPress sites and keep posts, pages, SEO data, custom fields, terms and images in sync, including local and live sites.
* New: Live sync with a per-post timer, an editor countdown with Push now and Stop, and a pending changes list.
* New: Import & Push to copy existing posts from or to a connected site in a few clicks.
* New: Safety mode keeps a 24-hour copy of each post before an incoming change, with one-click Revert in the Activity log.
* New: Add any new AI model by its ID in AI Connection, and the model lists now include the latest OpenAI, Gemini, Grok and DeepSeek models.
* Compatibility: Updated the Freemius SDK, added WordPress 7.2 compatibility, and made several minor improvements

= 1.19.0 - 2026-11-19 =
* New: Find and fix broken internal links to deleted, trashed, unpublished or renamed posts and missing files, with suggested replacements.
* New: Advanced filters and saved rule sets for precise content targeting.
* New: Database cleanup for old revisions, auto-drafts, trashed posts, orphaned metadata and expired transients.
* New: Bulk assign featured images to posts that are missing them.
* New: Smart duplicate handling that keeps the best version based on SEO score, incoming internal links or content length.
* New: Bulk SEO Meta Editor to edit SEO titles, meta descriptions and focus keywords in one grid, with AI generation for missing metadata.
* New: Rankmira SEO plugin support.
* Improved: User passwords are now encrypted using the author's password key.

= 1.18.1 - 2026-10-28 =
* Compatibility: Added MCP support for remote syncing of posts and media between sites.

= 1.18.0 - 2026-10-16 =
* New: Google Drive Storage Mode to save backups to Google Drive.
* Fixed: Vulnerabilities in themes and plugins import.
* Improved: SDK updated.

For the full changelog, see changelog.txt in the plugin SVN repository.
