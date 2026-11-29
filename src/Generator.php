<?php
namespace TLDers\NameGen;

defined( 'ABSPATH' ) || exit;

/**
 * Local (no-API) domain name generator: combinations, prefixes/suffixes, blends and
 * vowel-dropped variants of the visitor's keywords. Deterministic, so results are cacheable.
 */
final class Generator {

	public const STYLES = array( 'any', 'short', 'brandable', 'keyword' );

	private const STOPWORDS = array( 'a', 'an', 'the', 'for', 'and', 'or', 'of', 'to', 'in', 'on', 'with', 'my', 'your', 'our', 'is', 'are', 'that', 'this', 'by', 'at', 'from', 'about', 'you', 'we', 'it', 'us', 'i', 'business', 'company', 'website', 'site', 'online' );
	private const PREFIXES  = array( 'get', 'try', 'go', 'my', 'the', 'use', 'hey', 'join', 'meet', 'hello' );
	private const SUFFIXES  = array( 'hq', 'app', 'hub', 'lab', 'ly', 'ify', 'base', 'now', 'kit', 'spot', 'works', 'wise', 'hive', 'nest', 'stack', 'flow' );

	/** @return string[] Up to 5 cleaned keywords. */
	public static function keywords( string $input ): array {
		$input = strtolower( remove_accents( $input ) );
		$words = preg_split( '/[^a-z0-9]+/', $input, -1, PREG_SPLIT_NO_EMPTY );
		$words = array_values( array_unique( array_filter( $words, static fn( $w ) => strlen( $w ) >= 2 && ! in_array( $w, self::STOPWORDS, true ) ) ) );
		return array_slice( $words, 0, 5 );
	}

	public static function is_valid_label( string $label ): bool {
		return strlen( $label ) >= 2 && strlen( $label ) <= 24 && (bool) preg_match( '/^[a-z0-9](?:[a-z0-9-]*[a-z0-9])?$/', $label ) && ! str_contains( $label, '--' );
	}

	/**
	 * @return array<int, array{name:string, reason:string}>
	 */
	public static function generate( string $input, string $style = 'any', int $count = 30 ): array {
		$words = self::keywords( $input );
		if ( ! $words ) {
			return array();
		}
		$style  = in_array( $style, self::STYLES, true ) ? $style : 'any';
		$scores = array();
		$why    = array();
		$groups = array();
		// $group limits near-identical variants (e.g. one keyword with 16 suffixes) in the final list.
		$add = static function ( string $label, float $score, string $reason, string $group = '' ) use ( &$scores, &$why, &$groups ): void {
			if ( self::is_valid_label( $label ) && ( ! isset( $scores[ $label ] ) || $scores[ $label ] < $score ) ) {
				$scores[ $label ] = $score;
				$why[ $label ]    = $reason;
				$groups[ $label ] = $group;
			}
		};

		foreach ( $words as $i => $w ) {
			$add( $w, 10 - $i, __( 'Your keyword on its own', 'tlders-domain-name-generator' ) );
			foreach ( self::PREFIXES as $p ) {
				$add( $p . $w, 7.5 - $i * 0.5, __( 'Keyword with a call-to-action prefix', 'tlders-domain-name-generator' ), 'prefix:' . $w );
			}
			foreach ( self::SUFFIXES as $s ) {
				$add( $w . $s, 7.8 - $i * 0.5, __( 'Keyword with a brandable suffix', 'tlders-domain-name-generator' ), 'suffix:' . $w );
			}
			// "flicker" -> "flickr": drop the vowel before a final consonant.
			if ( strlen( $w ) > 4 && preg_match( '/^(.*[^aeiou])[aeiou]([^aeiouy])$/', $w, $m ) ) {
				$add( $m[1] . $m[2], 7 - $i * 0.5, __( 'Shortened, brandable spelling', 'tlders-domain-name-generator' ) );
			}
		}

		foreach ( $words as $i => $a ) {
			foreach ( $words as $j => $b ) {
				if ( $i === $j ) {
					continue;
				}
				$order = $i < $j ? 0 : 1; // Keep the visitor's word order first.
				$add( $a . $b, 9 - $order - ( $i + $j ) * 0.25, __( 'Your keywords combined', 'tlders-domain-name-generator' ) );
				if ( 'keyword' === $style ) {
					$add( $a . '-' . $b, 6 - $order, __( 'Keywords joined with a hyphen', 'tlders-domain-name-generator' ) );
				}
				// Overlap blend: "smart" + "tracker" -> "smartracker".
				if ( substr( $a, -1 ) === $b[0] ) {
					$add( $a . substr( $b, 1 ), 8.5 - $order, __( 'Keywords blended where they overlap', 'tlders-domain-name-generator' ) );
				}
				// Portmanteau: first half of one word + second half of the other.
				if ( strlen( $a ) >= 4 && strlen( $b ) >= 4 ) {
					$add( substr( $a, 0, (int) ceil( strlen( $a ) / 2 ) + 1 ) . substr( $b, (int) floor( strlen( $b ) / 2 ) ), 6.5 - $order, __( 'A blend of your keywords', 'tlders-domain-name-generator' ) );
				}
			}
		}

		$results = array();
		foreach ( $scores as $label => $score ) {
			$label = (string) $label;
			switch ( $style ) {
				case 'short':
					if ( strlen( $label ) > 8 ) {
						continue 2;
					}
					$score += ( 8 - strlen( $label ) ) * 0.5;
					break;
				case 'keyword':
					if ( ! array_filter( $words, static fn( $w ) => str_contains( $label, $w ) ) ) {
						continue 2;
					}
					break;
				case 'brandable':
					if ( in_array( $label, $words, true ) ) {
						$score -= 3;
					}
					break;
			}
			$score    -= max( 0, strlen( $label ) - 12 ) * 0.3; // Long names are harder to remember.
			$results[] = array( 'name' => $label, 'reason' => $why[ $label ], 'score' => $score, 'group' => $groups[ $label ] );
		}

		usort( $results, static fn( $x, $y ) => $y['score'] <=> $x['score'] ?: strlen( $x['name'] ) <=> strlen( $y['name'] ) ?: strcmp( $x['name'], $y['name'] ) );

		// At most 3 prefix and 3 suffix variants per keyword, so the list stays varied.
		$picked = array();
		$used   = array();
		foreach ( $results as $r ) {
			if ( '' !== $r['group'] && ( $used[ $r['group'] ] ?? 0 ) >= 3 ) {
				continue;
			}
			$used[ $r['group'] ] = ( $used[ $r['group'] ] ?? 0 ) + 1;
			$picked[]            = array( 'name' => $r['name'], 'reason' => $r['reason'] );
			if ( count( $picked ) >= $count ) {
				break;
			}
		}
		return $picked;
	}
}
