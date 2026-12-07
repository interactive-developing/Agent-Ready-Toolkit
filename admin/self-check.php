<?php
/**
 * Self-check box on the settings page.
 *
 * The checks run in the browser with fetch() as an anonymous visitor
 * (no cookies), so the server makes no loopback requests. Loopback
 * requests can hit process limits on shared hosting (HTTP 508).
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Loads the script and styles on the settings page only.
 *
 * @param string $hook_suffix Current admin page.
 */
function artk_admin_assets( $hook_suffix ) {
	if ( 'settings_page_agent-ready-toolkit' !== $hook_suffix ) {
		return;
	}

	wp_enqueue_style( 'artk-admin', ARTK_URL . 'assets/admin.css', array(), ARTK_VERSION );
	wp_enqueue_script( 'artk-self-check', ARTK_URL . 'assets/self-check.js', array(), ARTK_VERSION, true );

	$skill_base = home_url( '/.well-known/agent-skills/' );

	wp_localize_script(
		'artk-self-check',
		'artkSelfCheck',
		array(
			'urls'     => array(
				'home'        => home_url( '/' ),
				'robots'      => home_url( '/robots.txt' ),
				'llms'        => home_url( '/llms.txt' ),
				'skillsIndex' => $skill_base . 'index.json',
				'frontMd'     => home_url( '/' . ltrim( (string) artk_opt( 'md_front' ), '/' ) ),
			),
			'settings' => array(
				'robots'      => (bool) artk_opt( 'robots_enable' ),
				'robotsPaths' => artk_lines_to_paths( artk_opt( 'robots_paths' ) ),
				'copyBots'    => (bool) artk_opt( 'robots_copy_bots' ),
				'skills'      => (bool) artk_opt( 'skills_enable' ),
				'markdown'    => artk_markdown_available(),
				'negotiation' => artk_markdown_available() && artk_opt( 'md_negotiation' ),
				'org'         => (bool) artk_opt( 'org_enable' ),
				'blogPublic'  => (bool) get_option( 'blog_public' ),
			),
			'i18n'     => array(
				'running'         => __( 'Running…', 'agent-ready-toolkit' ),
				'run'             => __( 'Run self-check', 'agent-ready-toolkit' ),
				'pass'            => __( 'OK', 'agent-ready-toolkit' ),
				'warn'            => _x( 'Check', 'self-check status', 'agent-ready-toolkit' ),
				'fail'            => __( 'Error', 'agent-ready-toolkit' ),
				'skip'            => __( 'Skipped', 'agent-ready-toolkit' ),
				/* translators: %1$d: passed checks, %2$d: checks to look at, %3$d: errors. */
				'done'            => __( 'Done: %1$d OK, %2$d to check, %3$d errors.', 'agent-ready-toolkit' ),
				/* translators: %s: HTTP status code. */
				'httpStatus'      => __( 'HTTP status %s.', 'agent-ready-toolkit' ),
				/* translators: %s: error message. */
				'networkError'    => __( 'Could not fetch the URL: %s', 'agent-ready-toolkit' ),
				'robotsName'      => __( 'robots.txt', 'agent-ready-toolkit' ),
				/* translators: %d: number of named bot groups. */
				'robotsOk'        => __( 'Served as text. %d named bot groups.', 'agent-ready-toolkit' ),
				'robotsNotText'   => __( 'Does not look like a robots.txt file (no User-agent line).', 'agent-ready-toolkit' ),
				/* translators: %s: list of missing rules. */
				'robotsMissing'   => __( 'Missing rules: %s', 'agent-ready-toolkit' ),
				'robotsNoPublic'  => __( 'The site discourages search engines (Settings → Reading).', 'agent-ready-toolkit' ),
				'llmsName'        => __( 'llms.txt', 'agent-ready-toolkit' ),
				/* translators: %s: first line of llms.txt. */
				'llmsOk'          => __( 'Found. Starts with: %s', 'agent-ready-toolkit' ),
				'llmsBad'         => __( 'Found, but it does not start with a "# " heading.', 'agent-ready-toolkit' ),
				'llmsMissing'     => __( 'Not found. Turn on llms.txt in Yoast SEO, Rank Math or Elementor Agent Ready, or upload one to the web root.', 'agent-ready-toolkit' ),
				'skillsName'      => __( 'Agent Skills', 'agent-ready-toolkit' ),
				'skillsOff'       => __( 'Section 3 is off, and nothing else serves an index.', 'agent-ready-toolkit' ),
				'skillsBadJson'   => __( 'index.json is not valid JSON with a skills list.', 'agent-ready-toolkit' ),
				/* translators: %d: number of skills. */
				'skillsOk'        => __( '%d skill(s), SKILL.md found and the digest matches.', 'agent-ready-toolkit' ),
				/* translators: %d: number of skills. */
				'skillsNoDigest'  => __( '%d skill(s) and SKILL.md found. The digest was not checked (needs HTTPS).', 'agent-ready-toolkit' ),
				'skillsBadDigest' => __( 'The digest in index.json does not match SKILL.md. A cache may serve an old version.', 'agent-ready-toolkit' ),
				'skillsBadMd'     => __( 'SKILL.md is missing or does not start with front matter (---).', 'agent-ready-toolkit' ),
				'mdName'          => __( 'Markdown', 'agent-ready-toolkit' ),
				/* translators: %s: URL of the Markdown version. */
				'mdOk'            => __( 'The front page answers Accept: text/markdown with Markdown (%s).', 'agent-ready-toolkit' ),
				'mdDirectOnly'    => __( 'The .md version exists, but Accept: text/markdown still gets HTML. Turn on section 7, and check that the page cache varies on Accept.', 'agent-ready-toolkit' ),
				/* translators: %s: URL. */
				'mdMissing'       => __( 'No Markdown version of the front page found at %s.', 'agent-ready-toolkit' ),
				'mdUnavailable'   => __( 'No Markdown pages on this site (needs for example Elementor Pro Agent Ready).', 'agent-ready-toolkit' ),
				'varyMissing'     => __( 'The HTML front page has no "Vary: Accept" header. A cache may serve HTML to agents or Markdown to browsers.', 'agent-ready-toolkit' ),
				'orgName'         => __( 'Organization schema', 'agent-ready-toolkit' ),
				/* translators: %s: list of schema properties. */
				'orgOk'           => __( 'Found on the front page with: %s', 'agent-ready-toolkit' ),
				'orgMissing'      => __( 'No Organization JSON-LD found on the front page.', 'agent-ready-toolkit' ),
				/* translators: 1: number of Organization nodes, 2: list of the nodes (type, name and @id). */
				'orgDuplicate'    => __( '%1$d Organization nodes for this site with different @id: %2$s. Search engines may see two organizations. Remove one, or give them the same @id.', 'agent-ready-toolkit' ),
				/* translators: %d: number of other organizations. */
				'orgOthers'       => __( '%d other organization(s) on the page, for example businesses in a list. They are not counted as duplicates.', 'agent-ready-toolkit' ),
				'note'            => __( 'The checks run in your browser as a visitor who is not logged in, and skip the browser cache. A CDN or page cache may still answer.', 'agent-ready-toolkit' ),
			),
		)
	);
}
add_action( 'admin_enqueue_scripts', 'artk_admin_assets' );

/**
 * Prints the self-check box.
 */
function artk_render_self_check() {
	?>
	<div class="artk-self-check card">
		<h2><?php esc_html_e( 'Self-check', 'agent-ready-toolkit' ); ?></h2>
		<p><?php esc_html_e( 'Tests robots.txt, llms.txt, Agent Skills, Markdown and the Organization schema live on the site, the way an AI agent sees them.', 'agent-ready-toolkit' ); ?></p>
		<p>
			<button type="button" class="button button-primary" id="artk-run-check"><?php esc_html_e( 'Run self-check', 'agent-ready-toolkit' ); ?></button>
			<span class="artk-summary" aria-live="polite"></span>
		</p>
		<table class="widefat striped artk-results" hidden>
			<thead>
				<tr>
					<th scope="col"><?php esc_html_e( 'Status', 'agent-ready-toolkit' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Check', 'agent-ready-toolkit' ); ?></th>
					<th scope="col"><?php esc_html_e( 'Result', 'agent-ready-toolkit' ); ?></th>
				</tr>
			</thead>
			<tbody></tbody>
		</table>
		<p class="description artk-note" hidden></p>
		<?php artk_render_quick_links(); ?>
		<noscript><p><?php esc_html_e( 'The self-check needs JavaScript.', 'agent-ready-toolkit' ); ?></p></noscript>
	</div>
	<?php
}

/**
 * Prints links that open the agent files in a new window.
 */
function artk_render_quick_links() {
	$skill_base = home_url( '/.well-known/agent-skills/' );
	$links      = array(
		'robots.txt'                                      => home_url( '/robots.txt' ),
		'llms.txt'                                        => home_url( '/llms.txt' ),
		__( 'Agent Skills index', 'agent-ready-toolkit' ) => $skill_base . 'index.json',
		'SKILL.md'                                        => $skill_base . artk_skill_name() . '/SKILL.md',
	);
	if ( artk_markdown_available() ) {
		$links[ __( 'Front page as Markdown', 'agent-ready-toolkit' ) ] = home_url( '/' . ltrim( (string) artk_opt( 'md_front' ), '/' ) );
	}
	$links[ __( 'Rich Results Test', 'agent-ready-toolkit' ) ]       = 'https://search.google.com/test/rich-results?url=' . rawurlencode( home_url( '/' ) );
	$links[ __( 'Schema Markup Validator', 'agent-ready-toolkit' ) ] = 'https://validator.schema.org/#url=' . rawurlencode( home_url( '/' ) );

	$items = array();
	foreach ( $links as $label => $url ) {
		$items[] = '<a href="' . esc_url( $url ) . '" target="_blank" rel="noopener">' . esc_html( $label ) . '</a>';
	}

	echo '<p class="artk-quick-links"><strong>' . esc_html__( 'Open in a new window:', 'agent-ready-toolkit' ) . '</strong> ' . implode( ' · ', $items ) . '</p>'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Each link is escaped above.
}
