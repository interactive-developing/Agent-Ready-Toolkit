<?php
/**
 * Pure helper functions (no WordPress calls), covered by the unit tests.
 *
 * @package AgentReadyToolkit
 */

defined( 'ABSPATH' ) || exit;

/**
 * Turns textarea lines into clean paths that start with "/".
 *
 * Lines that do not start with "/" are ignored. Characters outside a safe
 * set for robots.txt paths are removed. Duplicates are dropped.
 *
 * @param string $text One path per line.
 * @return string[]
 */
function artk_lines_to_paths( $text ) {
	$paths = array();
	foreach ( preg_split( '/\r\n|\r|\n/', (string) $text ) as $line ) {
		$line = trim( $line );
		if ( '' === $line || '/' !== $line[0] ) {
			continue;
		}
		$line = preg_replace( '#[^A-Za-z0-9/_\-\.\*\?=&%~\$]#', '', $line );
		if ( '' !== $line ) {
			$paths[] = $line;
		}
	}
	return array_values( array_unique( $paths ) );
}

/**
 * Adds Disallow lines to a robots.txt body.
 *
 * Works line by line instead of with regular expressions, so the order of
 * lines inside a group (for example Allow or Content-Signal lines) and
 * Windows line endings do not matter.
 *
 * - $star_paths are added to the first "User-agent: *" group. If there is no
 *   such group, a new one is added at the top.
 * - $named_paths are added to every group for named bots (for example
 *   GPTBot), because those groups do not inherit the rules from "*".
 * - Paths that a group already disallows are not added again.
 *
 * @param string   $output      The robots.txt body.
 * @param string[] $star_paths  Paths for the "*" group.
 * @param string[] $named_paths Paths for named bot groups.
 * @return array{0:string,1:int} The new body and the number of named groups found.
 */
function artk_robots_apply( $output, array $star_paths, array $named_paths ) {
	$lines         = explode( "\n", str_replace( array( "\r\n", "\r" ), "\n", (string) $output ) );
	$result        = array();
	$named         = 0;
	$star_done     = empty( $star_paths );
	$star_existing = array();
	$group         = null;

	$close_group = function () use ( &$group, &$result, &$named, &$star_done, &$star_existing, $star_paths, $named_paths ) {
		if ( null === $group ) {
			return;
		}
		$is_star = in_array( '*', $group['agents'], true );
		$add     = array();

		if ( $is_star ) {
			$star_existing = array_merge( $star_existing, array_keys( $group['disallow'] ) );
			if ( ! $star_done ) {
				$add       = $star_paths;
				$star_done = true;
			}
		} elseif ( $group['agents'] ) {
			$add = $named_paths;
			++$named;
		}

		$insert = array();
		foreach ( $add as $path ) {
			if ( ! isset( $group['disallow'][ $path ] ) ) {
				$insert[] = 'Disallow: ' . $path;
			}
		}
		// Right after the last rule of the group, before any trailing comments.
		if ( $insert ) {
			array_splice( $result, $group['insert_at'], 0, $insert );
		}
		$group = null;
	};

	foreach ( $lines as $line ) {
		$trim = trim( $line );

		if ( preg_match( '/^user-agent\s*:\s*(.+)$/i', $trim, $m ) ) {
			if ( null !== $group && $group['has_rules'] ) {
				$close_group();
			}
			if ( null === $group ) {
				$group = array(
					'agents'    => array(),
					'disallow'  => array(),
					'has_rules' => false,
					'insert_at' => 0,
				);
			}
			$group['agents'][]  = trim( $m[1] );
			$result[]           = $line;
			$group['insert_at'] = count( $result );
			continue;
		}

		$is_rule = false;
		if ( null !== $group ) {
			if ( '' === $trim || preg_match( '/^sitemap\s*:/i', $trim ) ) {
				$close_group();
			} elseif ( '#' !== $trim[0] ) {
				$is_rule            = true;
				$group['has_rules'] = true;
				if ( preg_match( '/^disallow\s*:\s*(\S+)/i', $trim, $m ) ) {
					$group['disallow'][ $m[1] ] = true;
				}
			}
		}

		$result[] = $line;
		if ( $is_rule ) {
			$group['insert_at'] = count( $result );
		}
	}
	$close_group();

	$output = implode( "\n", $result );

	if ( ! $star_done ) {
		$add = array_values( array_diff( $star_paths, $star_existing ) );
		if ( $add ) {
			$output = "User-agent: *\nDisallow: " . implode( "\nDisallow: ", $add ) . "\n\n" . $output;
		}
	}

	return array( $output, $named );
}

/**
 * Does the Accept header prefer text/markdown over text/html?
 *
 * Respects q-values (also with spaces around "="). Equal weights keep HTML,
 * so browsers and scanners that send both types get the normal page.
 *
 * @param string $accept The Accept header.
 * @return bool
 */
function artk_prefers_markdown( $accept ) {
	$q = array(
		'text/markdown' => 0.0,
		'text/html'     => 0.0,
	);

	foreach ( explode( ',', strtolower( (string) $accept ) ) as $part ) {
		$bits = array_map( 'trim', explode( ';', $part ) );
		$type = array_shift( $bits );
		if ( ! isset( $q[ $type ] ) ) {
			continue;
		}
		$weight = 1.0;
		foreach ( $bits as $param ) {
			if ( preg_match( '/^q\s*=\s*([0-9.]+)$/', $param, $m ) ) {
				$weight = max( 0.0, min( 1.0, (float) $m[1] ) );
			}
		}
		$q[ $type ] = max( $q[ $type ], $weight );
	}

	return $q['text/markdown'] > 0 && $q['text/markdown'] > $q['text/html'];
}

/**
 * Is a schema.org @type value an Organization (or a list that holds one)?
 *
 * @param mixed $type The @type value: a string or a list of strings.
 * @return bool
 */
function artk_is_organization_type( $type ) {
	foreach ( (array) $type as $t ) {
		if ( is_string( $t ) && in_array( $t, array( 'Organization', 'Corporation', 'LocalBusiness', 'OnlineBusiness', 'NGO', 'EducationalOrganization' ), true ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Merges extra Organization properties into an existing schema node.
 *
 * Non-empty extra values win, except sameAs, which is merged with the
 * existing list.
 *
 * @param array $node  The existing Organization node.
 * @param array $extra Properties to add.
 * @return array
 */
function artk_merge_organization( array $node, array $extra ) {
	foreach ( $extra as $prop => $value ) {
		if ( 'sameAs' === $prop ) {
			$existing = isset( $node['sameAs'] ) ? (array) $node['sameAs'] : array();
			$merged   = array_values( array_unique( array_merge( $existing, (array) $value ) ) );
			if ( $merged ) {
				$node['sameAs'] = $merged;
			}
			continue;
		}
		if ( '' !== $value && array() !== $value && null !== $value ) {
			$node[ $prop ] = $value;
		}
	}
	return $node;
}
