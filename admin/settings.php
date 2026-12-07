<?php
/**
 * Settings page: Settings → Agent Ready Toolkit.
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Adds the settings page.
 */
function artk_admin_menu() {
	add_options_page(
		__( 'Agent Ready Toolkit', 'agent-ready-toolkit' ),
		__( 'Agent Ready Toolkit', 'agent-ready-toolkit' ),
		'manage_options',
		'agent-ready-toolkit',
		'artk_render_settings'
	);
}
add_action( 'admin_menu', 'artk_admin_menu' );

/**
 * Adds a Settings link on the Plugins screen.
 *
 * @param string[] $links Action links.
 * @return string[]
 */
function artk_action_links( $links ) {
	array_unshift( $links, '<a href="' . esc_url( admin_url( 'options-general.php?page=agent-ready-toolkit' ) ) . '">' . esc_html__( 'Settings', 'agent-ready-toolkit' ) . '</a>' );
	return $links;
}
add_filter( 'plugin_action_links_' . plugin_basename( ARTK_FILE ), 'artk_action_links' );

/**
 * Registers the option with the Settings API.
 */
function artk_register_setting() {
	register_setting(
		'artk',
		ARTK_OPTION,
		array(
			'type'              => 'array',
			'sanitize_callback' => 'artk_sanitize',
			'default'           => artk_defaults(),
			'show_in_rest'      => false,
		)
	);
}
add_action( 'admin_init', 'artk_register_setting' );

/**
 * Remembers which settings fields the page showed, or returns them.
 *
 * Fields in hidden sections (for example WebMCP without Elementor Pro) are
 * not sent with the form. Their stored values are kept when saving.
 *
 * @param string|null $key Field key to add, or null to read the list.
 * @return string[]
 */
function artk_rendered_fields( $key = null ) {
	static $keys = array();
	if ( null !== $key ) {
		$keys[ $key ] = true;
	}
	return array_keys( $keys );
}

/**
 * Sanitizes the settings.
 *
 * @param mixed $input Raw input from the form.
 * @return array
 */
function artk_sanitize( $input ) {
	$input    = is_array( $input ) ? $input : array();
	$d        = artk_defaults();
	$stored   = artk_opt();
	$out      = array();
	$shown    = isset( $input['_rendered'] ) ? array_filter( explode( ',', sanitize_text_field( $input['_rendered'] ) ) ) : array_keys( $d );
	$is_shown = function ( $key ) use ( $shown ) {
		return in_array( $key, $shown, true );
	};

	$checkboxes = array( 'robots_enable', 'robots_copy_bots', 'skills_enable', 'webmcp_first', 'srcset_limit', 'org_enable', 'md_negotiation', 'nocache_enable' );
	foreach ( $checkboxes as $key ) {
		if ( ! $is_shown( $key ) ) {
			$out[ $key ] = (int) $stored[ $key ];
			continue;
		}
		$out[ $key ] = empty( $input[ $key ] ) ? 0 : 1;
	}

	// Fields not shown on the page keep their stored value.
	foreach ( $d as $key => $default ) {
		if ( ! isset( $out[ $key ] ) && ! array_key_exists( $key, $input ) ) {
			$input[ $key ] = $stored[ $key ];
		}
	}

	$out['apppw']         = in_array( $input['apppw'], array( 'keep', 'admins', 'off' ), true ) ? $input['apppw'] : $d['apppw'];
	$out['global_styles'] = in_array( $input['global_styles'], array( 'keep', 'front', 'all' ), true ) ? $input['global_styles'] : $d['global_styles'];

	$out['robots_paths']  = implode( "\n", artk_lines_to_paths( $input['robots_paths'] ) );
	$out['nocache_paths'] = implode( "\n", artk_lines_to_paths( $input['nocache_paths'] ) );

	$out['skills_name']       = substr( sanitize_title( $input['skills_name'] ), 0, 64 );
	$out['skills_desc']       = sanitize_text_field( $input['skills_desc'] );
	$out['skills_index_desc'] = sanitize_text_field( $input['skills_index_desc'] );
	// Markdown may contain <...> (for example code samples), but only for users with unfiltered_html.
	$body               = str_replace( array( "\r\n", "\r", "\0" ), array( "\n", "\n", '' ), wp_check_invalid_utf8( (string) $input['skills_body'] ) );
	$out['skills_body'] = current_user_can( 'unfiltered_html' ) ? $body : sanitize_textarea_field( $body );

	foreach ( array( 'org_description', 'org_legal_name', 'org_vat_id', 'org_street', 'org_postal_code', 'org_city', 'org_region', 'org_contact_type', 'org_language' ) as $key ) {
		$out[ $key ] = sanitize_text_field( $input[ $key ] );
	}
	$out['org_email']     = sanitize_email( $input['org_email'] );
	$out['org_telephone'] = preg_replace( '/[^0-9+]/', '', (string) $input['org_telephone'] );
	$out['org_country']   = strtoupper( substr( preg_replace( '/[^A-Za-z]/', '', (string) $input['org_country'] ), 0, 2 ) );
	$out['org_same_as']   = implode( "\n", array_filter( array_map( 'esc_url_raw', preg_split( '/\s+/', (string) $input['org_same_as'] ) ) ) );

	$front           = '/' . ltrim( sanitize_text_field( $input['md_front'] ), '/' );
	$out['md_front'] = preg_match( '#^/[A-Za-z0-9/_\-\.]+\.md$#', $front ) ? $front : $d['md_front'];

	$out['md_products_page'] = sanitize_title( $input['md_products_page'] );

	return $out;
}

/* ---------- Field helpers ---------- */

/**
 * Name attribute for a settings field.
 *
 * @param string $key Setting key.
 * @return string
 */
function artk_field_name( $key ) {
	artk_rendered_fields( $key );
	return ARTK_OPTION . '[' . $key . ']';
}

/**
 * Prints a checkbox.
 *
 * @param string $key   Setting key.
 * @param string $label Label text.
 */
function artk_checkbox( $key, $label ) {
	printf(
		'<label><input type="checkbox" name="%s" value="1" %s> %s</label>',
		esc_attr( artk_field_name( $key ) ),
		checked( 1, (int) artk_opt( $key ), false ),
		esc_html( $label )
	);
}

/**
 * Prints a text field.
 *
 * @param string $key         Setting key.
 * @param string $placeholder Placeholder.
 * @param string $class_name  CSS class.
 */
function artk_text( $key, $placeholder = '', $class_name = 'regular-text' ) {
	printf(
		'<input type="text" class="%s" name="%s" value="%s" placeholder="%s">',
		esc_attr( $class_name ),
		esc_attr( artk_field_name( $key ) ),
		esc_attr( (string) artk_opt( $key ) ),
		esc_attr( $placeholder )
	);
}

/**
 * Prints a textarea.
 *
 * @param string $key         Setting key.
 * @param int    $rows        Rows.
 * @param string $placeholder Placeholder.
 */
function artk_textarea( $key, $rows = 5, $placeholder = '' ) {
	printf(
		'<textarea class="large-text code" rows="%d" name="%s" placeholder="%s">%s</textarea>',
		(int) $rows,
		esc_attr( artk_field_name( $key ) ),
		esc_attr( $placeholder ),
		esc_textarea( (string) artk_opt( $key ) )
	);
}

/**
 * Prints a select box.
 *
 * @param string $key     Setting key.
 * @param array  $choices Value => label.
 */
function artk_select( $key, array $choices ) {
	printf( '<select name="%s">', esc_attr( artk_field_name( $key ) ) );
	foreach ( $choices as $value => $label ) {
		printf( '<option value="%s" %s>%s</option>', esc_attr( $value ), selected( artk_opt( $key ), $value, false ), esc_html( $label ) );
	}
	echo '</select>';
}

/**
 * Allowed HTML in help texts.
 *
 * @return array
 */
function artk_help_html() {
	return array(
		'code'   => array(),
		'strong' => array(),
		'em'     => array(),
		'a'      => array(
			'href'   => array(),
			'target' => array(),
			'rel'    => array(),
		),
	);
}

/**
 * Prints a table row with a label, a field and an optional help text.
 *
 * @param string   $label Label.
 * @param callable $field Prints the field.
 * @param string   $help  Help text (code, strong, em and a allowed).
 */
function artk_row( $label, callable $field, $help = '' ) {
	echo '<tr><th scope="row">' . esc_html( $label ) . '</th><td>';
	$field();
	if ( '' !== $help ) {
		echo '<p class="description">' . wp_kses( $help, artk_help_html() ) . '</p>';
	}
	echo '</td></tr>';
}

/**
 * Prints a section heading and an intro.
 *
 * @param string $title Heading.
 * @param string $intro Intro (code, strong, em and a allowed).
 */
function artk_section( $title, $intro = '' ) {
	echo '<h2>' . esc_html( $title ) . '</h2>';
	if ( '' !== $intro ) {
		echo '<p>' . wp_kses( $intro, artk_help_html() ) . '</p>';
	}
}

/**
 * Prints an inline admin notice.
 *
 * @param string $type    info | warning | error | success.
 * @param string $message Message (code, strong, em and a allowed).
 */
function artk_notice( $type, $message ) {
	printf( '<div class="notice notice-%s inline"><p>%s</p></div>', esc_attr( $type ), wp_kses( $message, artk_help_html() ) );
}

/* ---------- Status boxes ---------- */

/**
 * WebMCP status: was Elementor's script on the front end at the last visit?
 */
function artk_webmcp_status() {
	$seen = get_option( 'artk_webmcp_seen' );
	if ( ! is_array( $seen ) ) {
		echo '<p class="description">' . esc_html__( 'WebMCP status unknown: visit the front page once and reload this page.', 'agent-ready-toolkit' ) . '</p>';
		return;
	}
	if ( empty( $seen['found'] ) ) {
		artk_notice(
			'warning',
			sprintf(
				/* translators: %s: script handle. */
				__( 'Elementor\'s WebMCP script (%s) was not found on the front end at the last visit. Turn on WebMCP in Elementor → Agent Ready → Agent Access, or this section does nothing.', 'agent-ready-toolkit' ),
				'<code>' . ARTK_WEBMCP_HANDLE . '</code>'
			)
		);
		return;
	}
	echo '<p class="description">' . esc_html__( 'WebMCP script found on the front end.', 'agent-ready-toolkit' ) . '</p>';
}

/**
 * Shows the robots.txt status and a preview.
 */
function artk_robots_status() {
	if ( file_exists( ABSPATH . 'robots.txt' ) ) {
		artk_notice( 'error', __( '<strong>There is a physical robots.txt file in the web root.</strong> The web server serves it directly, so neither WordPress, your SEO plugin nor this plugin can change it. Make a copy and delete it.', 'agent-ready-toolkit' ) );
		return;
	}

	if ( ! get_option( 'blog_public' ) ) {
		artk_notice( 'warning', __( 'The site is set to discourage search engines (Settings → Reading), so the robots.txt rules are not used.', 'agent-ready-toolkit' ) );
		return;
	}

	// Same start as WordPress' do_robots().
	$path   = (string) wp_parse_url( site_url(), PHP_URL_PATH );
	$output = "User-agent: *\nDisallow: {$path}/wp-admin/\nAllow: {$path}/wp-admin/admin-ajax.php\n";

	unset( $GLOBALS['artk_robots_named_groups'] );
	$output = apply_filters( 'robots_txt', $output, '1' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core hook.
	$named  = isset( $GLOBALS['artk_robots_named_groups'] ) ? (int) $GLOBALS['artk_robots_named_groups'] : null;

	if ( artk_opt( 'robots_enable' ) && artk_opt( 'robots_copy_bots' ) && 0 === $named ) {
		echo '<p class="description">' . esc_html__( 'No named bot groups found in robots.txt. That is fine if no plugin adds groups for AI bots (Elementor Agent Ready does).', 'agent-ready-toolkit' ) . '</p>';
	} elseif ( $named ) {
		/* translators: %d: number of bot groups. */
		echo '<p>' . esc_html( sprintf( _n( 'The rules are copied into %d named bot group.', 'The rules are copied into %d named bot groups.', $named, 'agent-ready-toolkit' ), $named ) ) . '</p>';
	}

	echo '<details><summary>' . esc_html__( 'Preview of robots.txt (as WordPress generates it now)', 'agent-ready-toolkit' ) . '</summary>';
	echo '<pre class="artk-pre">' . esc_html( $output ) . '</pre>';
	echo '</details>';
}

/**
 * Text that says how the Organization schema is added on this site.
 *
 * @return string
 */
function artk_schema_mode_text() {
	switch ( artk_seo_plugin() ) {
		case 'yoast':
			return __( 'Yoast SEO detected: the fields are added to Yoast\'s Organization. Empty fields are left out.', 'agent-ready-toolkit' );
		case 'rankmath':
			return __( 'Rank Math detected: the fields are added to Rank Math\'s Organization. Empty fields are left out.', 'agent-ready-toolkit' );
		case 'aioseo':
		case 'seopress':
			return __( 'Your SEO plugin may already print an Organization. This plugin prints its own Organization JSON-LD on the front page. Check the result in the Rich Results Test and turn one of them off if you see two.', 'agent-ready-toolkit' );
		default:
			return __( 'No SEO plugin detected: this plugin prints its own Organization JSON-LD on the front page, with the site name, URL, site icon and the fields below.', 'agent-ready-toolkit' );
	}
}

/* ---------- The page ---------- */

/**
 * Prints the settings page.
 */
function artk_render_settings() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}
	?>
	<div class="wrap artk-wrap">
		<h1><?php esc_html_e( 'Agent Ready Toolkit', 'agent-ready-toolkit' ); ?></h1>
		<?php artk_render_credit(); ?>
		<p><?php esc_html_e( 'Makes the site ready for AI agents. Turn on only the sections the site needs, and test each change.', 'agent-ready-toolkit' ); ?></p>

		<?php artk_render_self_check(); ?>

		<form method="post" action="options.php">
			<?php settings_fields( 'artk' ); ?>

			<?php artk_section( __( '1. robots.txt', 'agent-ready-toolkit' ), __( 'Works with the virtual robots.txt only. Delete a physical <code>robots.txt</code> in the web root.', 'agent-ready-toolkit' ) ); ?>
			<table class="form-table" role="presentation">
				<?php
				artk_row(
					__( 'Enable', 'agent-ready-toolkit' ),
					function () {
						artk_checkbox( 'robots_enable', __( 'Add own Disallow rules', 'agent-ready-toolkit' ) );
					}
				);
				artk_row(
					__( 'Private paths', 'agent-ready-toolkit' ),
					function () {
						artk_textarea( 'robots_paths', 6, '/readme.html' );
					},
					__( 'One path per line, starting with <code>/</code>. Added under <code>User-agent: *</code>.', 'agent-ready-toolkit' )
				);
				artk_row(
					__( 'AI bot groups', 'agent-ready-toolkit' ),
					function () {
						artk_checkbox( 'robots_copy_bots', __( 'Copy the paths and /wp-admin/ into named bot groups (for example from Elementor Agent Ready)', 'agent-ready-toolkit' ) );
					},
					__( 'Bots with their own <code>User-agent</code> group do not inherit the rules from <code>*</code>.', 'agent-ready-toolkit' )
				);
				?>
			</table>
			<?php artk_robots_status(); ?>

			<?php artk_section( __( '2. Security', 'agent-ready-toolkit' ) ); ?>
			<table class="form-table" role="presentation">
				<?php
				artk_row(
					__( 'Application Passwords', 'agent-ready-toolkit' ),
					function () {
						artk_select(
							'apppw',
							array(
								'keep'   => __( 'Unchanged (WordPress default)', 'agent-ready-toolkit' ),
								'admins' => __( 'Administrators only', 'agent-ready-toolkit' ),
								'off'    => __( 'Turned off', 'agent-ready-toolkit' ),
							)
						);
					},
					__( 'Agent discovery files (such as Elementor\'s <code>auth.md</code>) can point agents to Application Passwords. Turn them off if nobody uses them.', 'agent-ready-toolkit' )
				);
				?>
			</table>

			<?php artk_section( __( '3. Agent Skills discovery', 'agent-ready-toolkit' ), __( 'Serves <code>/.well-known/agent-skills/index.json</code> and <code>SKILL.md</code>. The digest is calculated automatically.', 'agent-ready-toolkit' ) ); ?>
			<table class="form-table" role="presentation">
				<?php
				artk_row(
					__( 'Enable', 'agent-ready-toolkit' ),
					function () {
						artk_checkbox( 'skills_enable', __( 'Publish an agent skill', 'agent-ready-toolkit' ) );
					}
				);
				artk_row(
					__( 'Skill name', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'skills_name', 'company-name' );
					},
					__( 'Lowercase letters and hyphens, at most 64 characters.', 'agent-ready-toolkit' )
				);
				artk_row(
					__( 'Description (SKILL.md)', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'skills_desc', 'Use when answering questions about …', 'large-text' );
					},
					__( 'Start with <strong>"Use when …"</strong> and add keywords in the language of the site\'s visitors. One line.', 'agent-ready-toolkit' )
				);
				artk_row(
					__( 'Description (index.json)', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'skills_index_desc', __( 'Empty = same as above', 'agent-ready-toolkit' ), 'large-text' );
					},
					__( 'Scanners expect it to say <em>when</em> the skill should be used.', 'agent-ready-toolkit' )
				);
				artk_row(
					__( 'Content (Markdown)', 'agent-ready-toolkit' ),
					function () {
						artk_textarea( 'skills_body', 16 );
					},
					__( 'Placeholders: <code>{home}</code> = the front page URL, <code>{site}</code> = the site name. Use real start URLs and mention login requirements.', 'agent-ready-toolkit' )
				);
				?>
			</table>

			<?php if ( artk_has_elementor_pro() ) : ?>
				<?php artk_section( __( '4. WebMCP (Elementor Pro)', 'agent-ready-toolkit' ) ); ?>
				<table class="form-table" role="presentation">
					<?php
					artk_row(
						__( 'Script position', 'agent-ready-toolkit' ),
						function () {
							artk_checkbox( 'webmcp_first', __( 'Move Elementor\'s WebMCP script first in <head> (defer)', 'agent-ready-toolkit' ) );
						},
						__( 'The Agent Ready scanner reads the first eight scripts only. Needs WebMCP turned on in Elementor.', 'agent-ready-toolkit' )
					);
					?>
				</table>
				<?php artk_webmcp_status(); ?>
			<?php endif; ?>

			<?php artk_section( __( '5. Performance', 'agent-ready-toolkit' ) ); ?>
			<table class="form-table" role="presentation">
				<?php
				artk_row(
					__( 'srcset', 'agent-ready-toolkit' ),
					function () {
						artk_checkbox( 'srcset_limit', __( 'Only image sizes up to 2× the displayed width', 'agent-ready-toolkit' ) );
					}
				);
				artk_row(
					__( 'Block editor global styles', 'agent-ready-toolkit' ),
					function () {
						artk_select(
							'global_styles',
							array(
								'keep'  => __( 'Keep', 'agent-ready-toolkit' ),
								'front' => __( 'Remove on the front page', 'agent-ready-toolkit' ),
								'all'   => __( 'Remove everywhere', 'agent-ready-toolkit' ),
							)
						);
					},
					__( 'Page builder sites rarely use them. Test cart and checkout if you choose "everywhere".', 'agent-ready-toolkit' )
				);
				?>
			</table>

			<?php artk_section( __( '6. Organization schema', 'agent-ready-toolkit' ), artk_schema_mode_text() ); ?>
			<table class="form-table" role="presentation">
				<?php
				artk_row(
					__( 'Enable', 'agent-ready-toolkit' ),
					function () {
						artk_checkbox( 'org_enable', __( 'Add Organization details', 'agent-ready-toolkit' ) );
					}
				);
				artk_row(
					__( 'Description', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_description', '', 'large-text' );
					}
				);
				artk_row(
					__( 'Legal name', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_legal_name', 'Company Ltd.' );
					}
				);
				artk_row(
					__( 'VAT number (vatID)', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_vat_id', 'DK12345678' );
					},
					__( 'Country code followed by the number, for example DK + CVR number.', 'agent-ready-toolkit' )
				);
				artk_row(
					__( 'Email', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_email' );
					}
				);
				artk_row(
					__( 'Phone', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_telephone', '+4512345678' );
					}
				);
				artk_row(
					__( 'Street address', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_street' );
					}
				);
				artk_row(
					__( 'Postal code', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_postal_code', '', 'small-text' );
					},
					__( 'Without country code.', 'agent-ready-toolkit' )
				);
				artk_row(
					__( 'City', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_city' );
					}
				);
				artk_row(
					__( 'Region', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_region' );
					}
				);
				artk_row(
					__( 'Country (ISO code)', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_country', 'DK', 'small-text' );
					}
				);
				artk_row(
					__( 'Contact type', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_contact_type', 'customer service' );
					}
				);
				artk_row(
					__( 'Language', 'agent-ready-toolkit' ),
					function () {
						artk_text( 'org_language', 'da', 'small-text' );
					},
					__( 'Language code for the contact point, for example <code>da</code> or <code>en</code>.', 'agent-ready-toolkit' )
				);
				artk_row(
					__( 'Profiles (sameAs)', 'agent-ready-toolkit' ),
					function () {
						artk_textarea( 'org_same_as', 3, 'https://www.linkedin.com/company/…' );
					},
					__( 'One URL per line: social profiles, GitHub, business registers. Merged with the profiles your SEO plugin already lists.', 'agent-ready-toolkit' )
				);
				?>
			</table>

			<?php if ( artk_markdown_available() ) : ?>
				<?php artk_section( __( '7. Markdown content negotiation', 'agent-ready-toolkit' ), __( 'Requests with <code>Accept: text/markdown</code> are sent on (303) to the page\'s <code>.md</code> version, and <code>Vary: Accept</code> is added. Needs Markdown pages (for example from Elementor Agent Ready).', 'agent-ready-toolkit' ) ); ?>
				<table class="form-table" role="presentation">
					<?php
					artk_row(
						__( 'Enable', 'agent-ready-toolkit' ),
						function () {
							artk_checkbox( 'md_negotiation', __( 'Content negotiation and Vary: Accept', 'agent-ready-toolkit' ) );
						}
					);
					artk_row(
						__( 'Front page .md', 'agent-ready-toolkit' ),
						function () {
							artk_text( 'md_front', '/index.md' );
						},
						__( 'Elementor uses <code>/index.md</code>.', 'agent-ready-toolkit' )
					);
					?>
				</table>
			<?php endif; ?>

			<?php if ( artk_has_wc() ) : ?>
				<?php artk_section( __( '8. Markdown for a product page (WooCommerce)', 'agent-ready-toolkit' ), __( 'Serves <code>/&lt;slug&gt;.md</code> with published products: name, price, link and short description. For pages that get no .md version otherwise.', 'agent-ready-toolkit' ) ); ?>
				<table class="form-table" role="presentation">
					<?php
					artk_row(
						__( 'Page slug', 'agent-ready-toolkit' ),
						function () {
							artk_text( 'md_products_page', 'products' );
						},
						__( 'Empty = off. Published products only, at most 50.', 'agent-ready-toolkit' )
					);
					?>
				</table>
			<?php endif; ?>

			<?php artk_section( __( '9. Cache exclusions', 'agent-ready-toolkit' ), __( 'Sets <code>DONOTCACHEPAGE</code> and no-cache headers. Respected by WP Super Cache, WP Rocket, W3 Total Cache, LiteSpeed Cache and others.', 'agent-ready-toolkit' ) ); ?>
			<table class="form-table" role="presentation">
				<?php
				artk_row(
					__( 'Enable', 'agent-ready-toolkit' ),
					function () {
						artk_checkbox( 'nocache_enable', __( 'Exclude paths from the page cache', 'agent-ready-toolkit' ) );
					}
				);
				$suggest = artk_wc_nocache_suggestions();
				$help    = __( 'One path per line. Matches the path and everything below it.', 'agent-ready-toolkit' );
				if ( $suggest ) {
					/* translators: %s: list of paths. */
					$help .= ' ' . sprintf( __( 'Suggested by WooCommerce: %s', 'agent-ready-toolkit' ), '<code>' . implode( '</code> <code>', array_map( 'esc_html', $suggest ) ) . '</code>' );
				}
				artk_row(
					__( 'Paths', 'agent-ready-toolkit' ),
					function () {
						artk_textarea( 'nocache_paths', 5, '/my-account/' );
					},
					$help
				);
				?>
			</table>

			<?php
			$not_available = array();
			if ( ! artk_has_elementor_pro() ) {
				$not_available[] = __( '4. WebMCP (needs Elementor Pro)', 'agent-ready-toolkit' );
			}
			if ( ! artk_markdown_available() ) {
				$not_available[] = __( '7. Markdown content negotiation (needs Markdown pages, for example from Elementor Pro)', 'agent-ready-toolkit' );
			}
			if ( ! artk_has_wc() ) {
				$not_available[] = __( '8. Markdown for a product page (needs WooCommerce)', 'agent-ready-toolkit' );
			}
			if ( $not_available ) {
				echo '<p class="description">' . esc_html__( 'Not available on this site:', 'agent-ready-toolkit' ) . ' ' . esc_html( implode( ' · ', $not_available ) ) . '</p>';
			}
			?>

			<input type="hidden" name="<?php echo esc_attr( ARTK_OPTION ); ?>[_rendered]" value="<?php echo esc_attr( implode( ',', artk_rendered_fields() ) ); ?>">
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

/**
 * Suggested cache exclusions: WooCommerce cart, checkout and account.
 *
 * @return string[]
 */
function artk_wc_nocache_suggestions() {
	if ( ! artk_has_wc() || ! function_exists( 'wc_get_page_id' ) ) {
		return array();
	}
	$paths = array();
	foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
		$id = wc_get_page_id( $page );
		if ( $id > 0 ) {
			$path = (string) wp_parse_url( get_permalink( $id ), PHP_URL_PATH );
			if ( '' !== $path ) {
				$paths[] = trailingslashit( $path );
			}
		}
	}
	return $paths;
}

/**
 * Prints "Developed by Intdev.dk" with the logo under the page heading.
 */
function artk_render_credit() {
	$svg = (string) file_get_contents( ARTK_DIR . 'assets/intdev-logo.svg' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- Local file in the plugin.
	$svg = wp_kses(
		$svg,
		array(
			'svg'  => array(
				'xmlns'       => true,
				'viewbox'     => true,
				'fill'        => true,
				'aria-hidden' => true,
				'focusable'   => true,
			),
			'path' => array( 'd' => true ),
		)
	);
	printf(
		'<p class="artk-credit"><a href="%1$s" target="_blank" rel="noopener">%2$s<span>%3$s</span></a></p>',
		esc_url( 'https://intdev.dk/agent-ready/' ),
		$svg, // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Filtered with wp_kses above.
		esc_html__( 'Developed by Intdev.dk', 'agent-ready-toolkit' )
	);
}
