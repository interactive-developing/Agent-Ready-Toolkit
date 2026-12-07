<?php
/**
 * Tests for artk_prefers_markdown() (the Accept header parser).
 *
 * @package AgentReadyToolkit
 */

use Yoast\PHPUnitPolyfills\TestCases\TestCase;

class PrefersMarkdownTest extends TestCase {

	/**
	 * Accept headers and the expected result.
	 *
	 * @return array
	 */
	public function provider() {
		return array(
			'markdown only'                    => array( 'text/markdown', true ),
			'empty header'                     => array( '', false ),
			'browser'                          => array( 'text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8', false ),
			'wildcard only'                    => array( '*/*', false ),
			'markdown preferred'               => array( 'text/markdown, text/html;q=0.9', true ),
			'html preferred'                   => array( 'text/markdown;q=0.5, text/html', false ),
			'equal weights keep html'          => array( 'text/html, text/markdown', false ),
			'markdown q=0'                     => array( 'text/markdown;q=0', false ),
			'markdown q=0 with html'           => array( 'text/markdown;q=0, text/html;q=0.1', false ),
			'upper case'                       => array( 'TEXT/MARKDOWN', true ),
			'spaces around params'             => array( 'text/markdown ; q=0.8 , text/html ; q=0.7', true ),
			'spaces around equals sign'        => array( 'text/markdown; q = 0.9, text/html; q = 0.5', true ),
			'charset parameter'                => array( 'text/markdown; charset=utf-8; q=0.8, text/html;q=0.5', true ),
			'q above 1 is clamped'             => array( 'text/markdown;q=5, text/html', false ),
			'invalid q is ignored'             => array( 'text/markdown;q=abc, text/html;q=0.5', true ),
			'highest weight of duplicates'     => array( 'text/markdown;q=0.1, text/markdown;q=0.9, text/html;q=0.5', true ),
			'agent with plain fallback'        => array( 'text/markdown, text/plain;q=0.9, */*;q=0.1', true ),
			'html only'                        => array( 'text/html', false ),
		);
	}

	/**
	 * @dataProvider provider
	 *
	 * @param string $accept   Accept header.
	 * @param bool   $expected Expected result.
	 */
	public function test_prefers_markdown( $accept, $expected ) {
		$this->assertSame( $expected, artk_prefers_markdown( $accept ) );
	}
}
