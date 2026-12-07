<?php
/**
 * Tests for the path and schema helpers.
 *
 * @package AgentReadyToolkit
 */

use Yoast\PHPUnitPolyfills\TestCases\TestCase;

class HelpersTest extends TestCase {

	public function test_lines_to_paths_cleans_input() {
		$input = "/readme.html\r\n  /private/  \nnot-a-path\n\n/readme.html\n/a b<script>/\n/*?add-to-cart=\n/?s=";

		$this->assertSame(
			array( '/readme.html', '/private/', '/abscript/', '/*?add-to-cart=', '/?s=' ),
			artk_lines_to_paths( $input )
		);
	}

	public function test_lines_to_paths_empty() {
		$this->assertSame( array(), artk_lines_to_paths( '' ) );
	}

	public function test_organization_type() {
		$this->assertTrue( artk_is_organization_type( 'Organization' ) );
		$this->assertTrue( artk_is_organization_type( array( 'Person', 'Organization' ) ) );
		$this->assertTrue( artk_is_organization_type( 'LocalBusiness' ) );
		$this->assertFalse( artk_is_organization_type( 'WebSite' ) );
		$this->assertFalse( artk_is_organization_type( null ) );
	}

	public function test_merge_organization() {
		$node  = array(
			'@type'  => 'Organization',
			'name'   => 'Example',
			'sameAs' => array( 'https://a.example' ),
		);
		$extra = array(
			'description' => 'About',
			'email'       => '',
			'sameAs'      => array( 'https://a.example', 'https://b.example' ),
		);

		$merged = artk_merge_organization( $node, $extra );

		$this->assertSame( 'About', $merged['description'] );
		$this->assertArrayNotHasKey( 'email', $merged );
		$this->assertSame( array( 'https://a.example', 'https://b.example' ), $merged['sameAs'] );
		$this->assertSame( 'Example', $merged['name'] );
	}
}
