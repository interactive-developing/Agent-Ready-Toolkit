<?php
/**
 * 3. Agent Skills discovery (Agent Skills discovery RFC v0.2.0).
 *
 * Serves /.well-known/agent-skills/index.json and /.well-known/agent-skills/<name>/SKILL.md.
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Name of the skill: lowercase letters, digits and hyphens, at most 64 characters.
 *
 * @return string
 */
function artk_skill_name() {
	$name = sanitize_title( (string) artk_opt( 'skills_name' ) );
	return '' !== $name ? substr( $name, 0, 64 ) : 'site';
}

/**
 * The full SKILL.md with front matter. {home} and {site} are replaced.
 *
 * @return string
 */
function artk_skill_md() {
	$replace = array(
		'{home}' => home_url( '/' ),
		'{site}' => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
	);
	$desc    = trim( preg_replace( '/\s+/', ' ', (string) artk_opt( 'skills_desc' ) ) );
	$body    = strtr( (string) artk_opt( 'skills_body' ), $replace );

	return "---\nname: " . artk_skill_name() . "\ndescription: " . strtr( $desc, $replace ) . "\n---\n\n" . trim( $body ) . "\n";
}

/**
 * Answers requests for the skill index and SKILL.md.
 */
function artk_serve_agent_skills() {
	if ( ! artk_opt( 'skills_enable' ) ) {
		return;
	}

	$path = artk_request_path();
	$base = artk_site_path( '/.well-known/agent-skills/' );

	if ( '' === $path || 0 !== strpos( $path, $base ) ) {
		return;
	}

	$name  = artk_skill_name();
	$skill = artk_skill_md();
	$file  = substr( $path, strlen( $base ) );

	if ( 'index.json' !== $file && $name . '/SKILL.md' !== $file ) {
		return;
	}

	header( 'Access-Control-Allow-Origin: *' );
	header( 'Cache-Control: public, max-age=300' );
	header( 'X-Robots-Tag: noindex' );
	header( 'X-Content-Type-Options: nosniff' );
	status_header( 200 );

	if ( 'index.json' === $file ) {
		$index_desc = trim( (string) artk_opt( 'skills_index_desc' ) );
		if ( '' === $index_desc ) {
			$index_desc = trim( preg_replace( '/\s+/', ' ', (string) artk_opt( 'skills_desc' ) ) );
		}

		header( 'Content-Type: application/json; charset=utf-8' );
		echo wp_json_encode(
			array(
				'$schema' => 'https://schemas.agentskills.io/discovery/0.2.0/schema.json',
				'skills'  => array(
					array(
						'name'        => $name,
						'type'        => 'skill-md',
						'description' => $index_desc,
						'url'         => $base . $name . '/SKILL.md',
						'digest'      => 'sha256:' . hash( 'sha256', $skill ),
					),
				),
			),
			JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT
		);
		exit;
	}

	header( 'Content-Type: text/markdown; charset=utf-8' );
	echo $skill; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Served as text/markdown with nosniff; written by an administrator.
	exit;
}
add_action( 'init', 'artk_serve_agent_skills', 0 );
