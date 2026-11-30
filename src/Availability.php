<?php
namespace TLDers\NameGen;

use TLDers\Core\Http;
use WpOrg\Requests\Requests;

defined( 'ABSPATH' ) || exit;

/**
 * Parallel RDAP availability checks: HTTP 404 from the registry = not registered.
 * Results are cached for an hour; unknown (no RDAP, rate limited, timeout) is null.
 */
final class Availability {

	private const BOOTSTRAP = 'https://data.iana.org/rdap/dns.json';

	/** @var array<string,string>|null tld => RDAP base URL */
	private ?array $servers = null;

	/**
	 * @param string[] $domains
	 * @return array<string, bool|null> domain => true (available) | false (taken) | null (unknown)
	 */
	public function check( array $domains ): array {
		$out      = array();
		$requests = array();

		foreach ( array_unique( $domains ) as $domain ) {
			$cached = get_transient( 'tlders_avail_' . md5( $domain ) );
			if ( false !== $cached ) {
				$out[ $domain ] = 'unknown' === $cached ? null : 'yes' === $cached;
				continue;
			}
			$base = $this->server( substr( $domain, strrpos( $domain, '.' ) + 1 ) );
			if ( ! $base ) {
				$out[ $domain ] = null;
				continue;
			}
			$requests[ $domain ] = array(
				'url'     => $base . 'domain/' . rawurlencode( $domain ),
				'headers' => array( 'Accept' => 'application/rdap+json' ),
				// HEAD: some registries (.com, .net) end a GET 404 without a clean TLS close, which reads as a failure.
				'type'    => Requests::HEAD,
			);
		}

		if ( $requests ) {
			$responses = Requests::request_multiple(
				$requests,
				array(
					'timeout'   => 6,
					'useragent' => 'TLDers/' . TLDERS_CORE_VERSION,
					'verify'    => ABSPATH . WPINC . '/certificates/ca-bundle.crt',
				)
			);
			foreach ( $responses as $domain => $response ) {
				$code   = is_object( $response ) && ! empty( $response->status_code ) ? (int) $response->status_code : 0;
				$result = self::interpret( $code );
				// Cache answers for an hour; unknowns briefly, so a rate-limited registry is retried soon.
				set_transient( 'tlders_avail_' . md5( (string) $domain ), null === $result ? 'unknown' : ( $result ? 'yes' : 'no' ), null === $result ? 5 * MINUTE_IN_SECONDS : HOUR_IN_SECONDS );
				$out[ (string) $domain ] = $result;
			}
		}
		return $out;
	}

	/** RDAP status code -> availability. */
	public static function interpret( int $code ): ?bool {
		if ( 404 === $code ) {
			return true;
		}
		if ( $code >= 200 && $code < 300 ) {
			return false;
		}
		return null;
	}

	private function server( string $tld ): ?string {
		if ( null === $this->servers ) {
			$this->servers = array();
			$bootstrap     = Http::get_json( self::BOOTSTRAP, DAY_IN_SECONDS );
			if ( ! is_wp_error( $bootstrap ) ) {
				foreach ( $bootstrap['services'] ?? array() as $service ) {
					foreach ( (array) $service[0] as $t ) {
						if ( ! empty( $service[1][0] ) ) {
							$this->servers[ strtolower( $t ) ] = trailingslashit( $service[1][0] );
						}
					}
				}
			}
		}
		return $this->servers[ $tld ] ?? null;
	}
}
