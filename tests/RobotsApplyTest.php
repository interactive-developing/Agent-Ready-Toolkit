<?php
/**
 * Tests for artk_robots_apply().
 *
 * @package AgentReadyToolkit
 */

use Yoast\PHPUnitPolyfills\TestCases\TestCase;

class RobotsApplyTest extends TestCase {

	/** WordPress' default output. */
	const WP_DEFAULT = "User-agent: *\nDisallow: /wp-admin/\nAllow: /wp-admin/admin-ajax.php\n";

	/** Output with Elementor Agent Ready bot groups and a Yoast block. */
	const ELEMENTOR = "# START YOAST BLOCK\nUser-agent: *\nDisallow:\n\nSitemap: https://example.com/sitemap_index.xml\n# END YOAST BLOCK\n\n# BEGIN Elementor Agent Ready\nUser-agent: GPTBot\nUser-agent: ClaudeBot\nAllow: /\nContent-Signal: search=yes, ai-input=yes\n\nUser-agent: PerplexityBot\nContent-Signal: ai-train=no\nAllow: /\n# END Elementor Agent Ready\n";

	/**
	 * Returns the Disallow paths of the group that a user agent belongs to.
	 *
	 * @param string $robots robots.txt.
	 * @param string $agent  User agent.
	 * @return string[]
	 */
	private function disallows_for( $robots, $agent ) {
		$paths   = array();
		$in      = false;
		$started = false;
		foreach ( explode( "\n", str_replace( "\r\n", "\n", $robots ) ) as $line ) {
			$line = trim( $line );
			if ( preg_match( '/^user-agent:\s*(.+)$/i', $line, $m ) ) {
				if ( $started ) {
					$in      = false;
					$started = false;
				}
				$in = $in || trim( $m[1] ) === $agent;
				continue;
			}
			if ( '' === $line ) {
				$in      = false;
				$started = false;
				continue;
			}
			$started = true;
			if ( $in && preg_match( '/^disallow:\s*(\S+)/i', $line, $m ) ) {
				$paths[] = $m[1];
			}
		}
		return $paths;
	}

	public function test_adds_star_paths_to_wordpress_default() {
		list( $out, $named ) = artk_robots_apply( self::WP_DEFAULT, array( '/readme.html', '/private/' ), array() );

		$this->assertSame( 0, $named );
		$this->assertSame( array( '/wp-admin/', '/readme.html', '/private/' ), $this->disallows_for( $out, '*' ) );
		$this->assertStringContainsString( "Allow: /wp-admin/admin-ajax.php\nDisallow: /readme.html\nDisallow: /private/", $out );
	}

	public function test_does_not_duplicate_existing_rules() {
		list( $out ) = artk_robots_apply( self::WP_DEFAULT, array( '/wp-admin/', '/readme.html' ), array() );

		$this->assertSame( 1, substr_count( $out, 'Disallow: /wp-admin/' ) );
		$this->assertSame( 1, substr_count( $out, 'Disallow: /readme.html' ) );
	}

	public function test_copies_paths_into_named_bot_groups() {
		list( $out, $named ) = artk_robots_apply( self::ELEMENTOR, array( '/readme.html' ), array( '/wp-admin/', '/readme.html' ) );

		$this->assertSame( 2, $named );
		foreach ( array( 'GPTBot', 'ClaudeBot', 'PerplexityBot' ) as $bot ) {
			$this->assertSame( array( '/wp-admin/', '/readme.html' ), $this->disallows_for( $out, $bot ), $bot );
		}
		$this->assertSame( array( '/readme.html' ), $this->disallows_for( $out, '*' ) );
	}

	public function test_rule_order_inside_group_does_not_matter() {
		// PerplexityBot has Content-Signal before Allow. Rules go after the last rule.
		list( $out ) = artk_robots_apply( self::ELEMENTOR, array(), array( '/readme.html' ) );

		$this->assertStringContainsString( "Content-Signal: ai-train=no\nAllow: /\nDisallow: /readme.html\n# END Elementor Agent Ready", $out );
	}

	public function test_inserts_before_trailing_comments() {
		list( $out ) = artk_robots_apply( self::ELEMENTOR, array(), array( '/x/' ) );

		$this->assertStringContainsString( "Disallow: /x/\n# END Elementor Agent Ready", $out );
		$this->assertStringStartsWith( '# START YOAST BLOCK', $out );
	}

	public function test_handles_windows_line_endings() {
		$crlf = str_replace( "\n", "\r\n", self::ELEMENTOR );

		list( $out, $named ) = artk_robots_apply( $crlf, array( '/a/' ), array( '/a/' ) );

		$this->assertSame( 2, $named );
		$this->assertSame( array( '/a/' ), $this->disallows_for( $out, 'GPTBot' ) );
		$this->assertStringNotContainsString( "\r", $out );
	}

	public function test_adds_star_group_on_top_when_missing() {
		$input = "User-agent: GPTBot\nAllow: /\n";

		list( $out, $named ) = artk_robots_apply( $input, array( '/readme.html' ), array( '/readme.html' ) );

		$this->assertSame( 1, $named );
		$this->assertStringStartsWith( "User-agent: *\nDisallow: /readme.html\n\n", $out );
		$this->assertSame( array( '/readme.html' ), $this->disallows_for( $out, 'GPTBot' ) );
	}

	public function test_only_first_star_group_gets_paths() {
		$input = "User-agent: *\nDisallow: /a/\n\nUser-agent: *\nDisallow: /b/\n";

		list( $out ) = artk_robots_apply( $input, array( '/new/' ), array() );

		$this->assertSame( 1, substr_count( $out, 'Disallow: /new/' ) );
		$this->assertStringContainsString( "Disallow: /a/\nDisallow: /new/", $out );
	}

	public function test_sitemap_line_ends_group() {
		$input = "User-agent: *\nDisallow: /wp-admin/\nSitemap: https://example.com/sitemap.xml\n";

		list( $out ) = artk_robots_apply( $input, array( '/x/' ), array() );

		$this->assertStringContainsString( "Disallow: /wp-admin/\nDisallow: /x/\nSitemap:", $out );
	}

	public function test_case_insensitive_directives() {
		$input = "user-agent: *\ndisallow: /readme.html\n";

		list( $out ) = artk_robots_apply( $input, array( '/readme.html' ), array() );

		$this->assertSame( $input, $out . ( "\n" === substr( $out, -1 ) ? '' : "\n" ) );
	}

	public function test_no_paths_leaves_output_unchanged() {
		list( $out, $named ) = artk_robots_apply( self::ELEMENTOR, array(), array() );

		$this->assertSame( self::ELEMENTOR, $out );
		$this->assertSame( 2, $named );
	}

	public function test_empty_output() {
		list( $out ) = artk_robots_apply( '', array( '/a/' ), array( '/a/' ) );

		$this->assertStringStartsWith( "User-agent: *\nDisallow: /a/\n", $out );
	}
}
