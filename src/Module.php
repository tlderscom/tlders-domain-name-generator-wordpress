<?php
namespace TLDers\NameGen;

use TLDers\Core\Features;
use TLDers\Core\Domain;
use TLDers\Core\Module as Base;
use TLDers\Core\RateLimiter;
use WP_Error;
use WP_REST_Request;

defined( 'ABSPATH' ) || exit;

final class Module extends Base {

	public function slug(): string {
		return 'namegen';
	}

	public function name(): string {
		return 'TLDers Domain Name Generator';
	}

	public function version(): string {
		return '0.2.3';
	}

	public function description(): string {
		return __( 'AI-powered domain name suggestions with live availability.', 'tlders-domain-name-generator' );
	}

	public function shortcodes(): array {
		return array( 'tlders_name_generator' );
	}

	protected function menu_title(): string {
		return __( 'Name Generator', 'tlders-domain-name-generator' );
	}

	public function free_features(): array {
		return array(
			__( 'AI name ideas through the AI provider set up in WordPress, plus a local generator', 'tlders-domain-name-generator' ),
			__( 'Live availability checks through each registry\'s RDAP server', 'tlders-domain-name-generator' ),
			__( 'Register button with your affiliate link', 'tlders-domain-name-generator' ),
			__( 'Cost and abuse limits, caching, shortcode and block', 'tlders-domain-name-generator' ),
		);
	}

	public function pro_features(): array {
		return array(
			'namegen.registrars' => array( 'label' => __( 'Compare registrars', 'tlders-domain-name-generator' ), 'description' => __( 'Several registrars per TLD, each with its own affiliate link, so visitors choose where to register.', 'tlders-domain-name-generator' ) ),
			'namegen.shortlist' => array( 'label' => __( 'Visitor shortlist', 'tlders-domain-name-generator' ), 'description' => __( 'Visitors star names they like and share the list with one link.', 'tlders-domain-name-generator' ) ),
			'namegen.leads' => array( 'label' => __( '"Email me these names"', 'tlders-domain-name-generator' ), 'description' => __( 'Visitors email their shortlist to themselves, with an optional newsletter opt-in; you get a lead list with CSV export.', 'tlders-domain-name-generator' ) ),
			'namegen.report' => array( 'label' => __( 'Popular searches report', 'tlders-domain-name-generator' ), 'description' => __( 'The keywords and extensions your visitors search for most, over the last 30 or 90 days.', 'tlders-domain-name-generator' ) ),
		);
	}

	public function settings_fields(): array {
		return array(
			'ai_enabled'    => array( 'type' => 'checkbox', 'label' => __( 'AI suggestions', 'tlders-domain-name-generator' ), 'default' => true, 'description' => __( 'Use the AI provider connected in WordPress (Settings > Connectors, WordPress 7.0+). Visitor descriptions are sent to that provider, so mention this in your privacy policy. Without a provider, visitors get the local generator.', 'tlders-domain-name-generator' ) ),
			'ai_count'      => array( 'type' => 'number', 'label' => __( 'AI names per search', 'tlders-domain-name-generator' ), 'default' => 20, 'min' => 5 ),
			'ai_per_hour'   => array( 'type' => 'number', 'label' => __( 'AI searches per visitor per hour', 'tlders-domain-name-generator' ), 'default' => 5, 'min' => 1, 'description' => __( 'After this, visitors get local suggestions. Cached searches do not count.', 'tlders-domain-name-generator' ) ),
			'ai_daily_cap'  => array( 'type' => 'number', 'label' => __( 'AI searches per day (whole site)', 'tlders-domain-name-generator' ), 'default' => 200, 'min' => 1, 'description' => __( 'A hard cap on API spend.', 'tlders-domain-name-generator' ) ),
			'tlds'          => array( 'type' => 'text', 'label' => __( 'Allowed TLDs', 'tlders-domain-name-generator' ), 'default' => 'com, net, org, io, co, ai, app, dev', 'description' => __( 'Comma-separated. Visitors can only check these.', 'tlders-domain-name-generator' ) ),
			'default_tlds'  => array( 'type' => 'text', 'label' => __( 'TLDs ticked by default', 'tlders-domain-name-generator' ), 'default' => 'com, io, ai' ),
			'max_checks'    => array( 'type' => 'number', 'label' => __( 'Availability checks per search', 'tlders-domain-name-generator' ), 'default' => 24, 'min' => 1, 'description' => __( 'The rest are checked when a visitor clicks them.', 'tlders-domain-name-generator' ) ),
			'register_url'  => array( 'type' => 'text', 'label' => __( 'Register link', 'tlders-domain-name-generator' ), 'default' => '', 'description' => __( 'Registrar search URL with {domain}, e.g. https://www.namecheap.com/domains/registration/results/?domain={domain}&affid=YOURID. Empty = no Register button.', 'tlders-domain-name-generator' ) ),
			'register_text' => array( 'type' => 'text', 'label' => __( 'Register button text', 'tlders-domain-name-generator' ), 'default' => __( 'Register', 'tlders-domain-name-generator' ) ),
			'rate_limit'    => array( 'type' => 'number', 'label' => __( 'Searches per visitor per minute', 'tlders-domain-name-generator' ), 'default' => 10, 'min' => 1 ),
		);
	}

	protected function after_sanitize( array $clean ): array {
		$clean['tlds']         = implode( ', ', self::parse_tlds( (string) $clean['tlds'] ) ?: array( 'com' ) );
		$clean['default_tlds'] = implode( ', ', array_intersect( self::parse_tlds( (string) $clean['default_tlds'] ), self::parse_tlds( $clean['tlds'] ) ) ?: array( 'com' ) );
		$clean['register_url'] = str_contains( $clean['register_url'], '{domain}' ) ? esc_url_raw( str_replace( '{domain}', 'DOMAINPLACEHOLDER', $clean['register_url'] ) ) : '';
		$clean['register_url'] = str_replace( 'DOMAINPLACEHOLDER', '{domain}', $clean['register_url'] );
		return $clean;
	}

	public static function parse_tlds( string $list ): array {
		$tlds = array_map( static fn( $t ) => strtolower( trim( $t, " .\t\n" ) ), explode( ',', $list ) );
		return array_values( array_unique( array_filter( $tlds, static fn( $t ) => (bool) preg_match( '/^([a-z]{2,63}|xn--[a-z0-9-]{1,59})$/', $t ) ) ) );
	}

	public function ai_ready(): bool {
		return (bool) $this->setting( 'ai_enabled' ) && AiClient::available();
	}

	protected function hooks(): void {
		add_action( 'admin_init', array( $this, 'privacy_text' ) );
	}

	public function privacy_text(): void {
		if ( function_exists( 'wp_add_privacy_policy_content' ) && $this->ai_ready() ) {
			wp_add_privacy_policy_content(
				$this->name(),
				'<p>' . esc_html__( 'When you use our domain name generator, the description you type is sent to the AI provider this site has connected to WordPress to generate name ideas, and the suggested domain names are checked against public domain registries (RDAP).', 'tlders-domain-name-generator' ) . '</p>'
			);
		}
	}

	public function init(): void {
		add_shortcode( 'tlders_name_generator', array( $this, 'shortcode' ) );
	}

	public function register_routes(): void {
		$this->public_route(
			'/names',
			array( $this, 'rest_names' ),
			array(
				'q'     => array( 'required' => true, 'type' => 'string' ),
				'tlds'  => array( 'type' => 'string' ),
				'style' => array( 'type' => 'string', 'default' => 'any' ),
			)
		);
		$this->public_route( '/names/check', array( $this, 'rest_check' ), array( 'domains' => array( 'required' => true, 'type' => 'string' ) ) );
	}

	/** Allowed TLDs from the request, limited to the configured list (max 6). */
	private function requested_tlds( string $param ): array {
		$allowed = self::parse_tlds( (string) $this->setting( 'tlds' ) );
		$wanted  = array_values( array_intersect( self::parse_tlds( $param ), $allowed ) );
		return array_slice( $wanted ?: array_slice( array_intersect( self::parse_tlds( (string) $this->setting( 'default_tlds' ) ), $allowed ) ?: $allowed, 0, 3 ), 0, 6 );
	}

	/**
	 * Name ideas: AI first (when configured and within limits), topped up by the local generator.
	 *
	 * @return array{0: array, 1: string, 2: string} [ ideas, source, notice ]
	 */
	public function ideas( string $q, string $style ): array {
		$local  = Generator::generate( $q, $style, 30 );
		$notice = '';

		if ( $this->ai_ready() ) {
			$count     = max( 5, min( 40, (int) $this->setting( 'ai_count' ) ) );
			$client    = new AiClient();
			$cache_key = 'tlders_namegen_ai_' . md5( $style . '|' . $count . '|' . strtolower( $q ) );
			$ai        = get_transient( $cache_key );

			if ( ! is_array( $ai ) ) {
				$day_key = 'tlders_namegen_day_' . wp_date( 'Ymd' );
				$today   = (int) get_transient( $day_key );
				if ( $today >= (int) $this->setting( 'ai_daily_cap' ) ) {
					$ai     = null;
					$notice = __( 'AI suggestions are resting for today. Here are our standard ideas.', 'tlders-domain-name-generator' );
				} elseif ( ! current_user_can( 'manage_options' ) && ! RateLimiter::allow( 'namegen-ai', (int) $this->setting( 'ai_per_hour' ), HOUR_IN_SECONDS ) ) {
					$ai     = null;
					$notice = __( 'You have used your AI searches for this hour. Here are our standard ideas.', 'tlders-domain-name-generator' );
				} else {
					set_transient( $day_key, $today + 1, DAY_IN_SECONDS );
					$ai = $client->suggest( $q, $style, $count );
					if ( is_wp_error( $ai ) ) {
						$notice = __( 'AI suggestions are unavailable right now. Here are our standard ideas.', 'tlders-domain-name-generator' );
						$ai     = null;
					} elseif ( $ai ) {
						set_transient( $cache_key, $ai, WEEK_IN_SECONDS ); // Repeat searches are free.
					}
				}
			}

			if ( $ai ) {
				$names = array_column( $ai, 'name' );
				foreach ( $local as $idea ) {
					if ( ! in_array( $idea['name'], $names, true ) ) {
						$ai[] = $idea + array( 'local' => true );
					}
				}
				return array( array_slice( $ai, 0, $count + 10 ), 'ai', $notice );
			}
		}
		return array( $local, 'local', $notice );
	}

	private function register_link( string $domain ): string {
		$tpl = (string) $this->setting( 'register_url' );
		return $tpl ? str_replace( '{domain}', rawurlencode( $domain ), $tpl ) : '';
	}

	public function rest_names( WP_REST_Request $request ) {
		$q = trim( mb_substr( sanitize_text_field( (string) $request['q'] ), 0, 200 ) );
		if ( '' === $q || ! Generator::keywords( $q ) ) {
			return new WP_Error( 'tlders_namegen_empty', __( 'Describe your idea or enter a few keywords.', 'tlders-domain-name-generator' ), array( 'status' => 400 ) );
		}
		$style = in_array( (string) $request['style'], Generator::STYLES, true ) ? (string) $request['style'] : 'any';
		$tlds  = $this->requested_tlds( (string) $request['tlds'] );

		[ $ideas, $source, $notice ] = $this->ideas( $q, $style );

		// Check the first N domains now (idea-major order); the rest on demand.
		$all = array();
		foreach ( $ideas as $idea ) {
			foreach ( $tlds as $tld ) {
				$all[] = $idea['name'] . '.' . $tld;
			}
		}
		$checks = ( new Availability() )->check( array_slice( $all, 0, max( 1, (int) $this->setting( 'max_checks' ) ) ) );

		$results = array();
		foreach ( $ideas as $idea ) {
			$domains = array();
			foreach ( $tlds as $tld ) {
				$domain    = $idea['name'] . '.' . $tld;
				$available = array_key_exists( $domain, $checks ) ? $checks[ $domain ] : 'unchecked';
				/** One domain in the results (TLDers Pro adds more registrars to compare). */
				$domains[] = apply_filters(
					'tlders_namegen_domain',
					array(
						'domain'    => $domain,
						'tld'       => $tld,
						'available' => $available,
						'register'  => true === $available ? $this->register_link( $domain ) : '',
					)
				);
			}
			$results[] = array( 'name' => $idea['name'], 'reason' => $idea['reason'], 'ai' => 'ai' === $source && empty( $idea['local'] ), 'domains' => $domains );
		}

		/** A search was answered (TLDers Pro counts popular keywords and TLDs). */
		do_action( 'tlders_namegen_searched', $q, $style, $tlds, $source );
		return array( 'source' => $source, 'notice' => $notice, 'tlds' => $tlds, 'results' => $results );
	}

	public function rest_check( WP_REST_Request $request ) {
		$allowed = self::parse_tlds( (string) $this->setting( 'tlds' ) );
		$domains = array();
		foreach ( array_slice( explode( ',', (string) $request['domains'] ), 0, 10 ) as $raw ) {
			$d = Domain::normalize( $raw );
			if ( ! is_wp_error( $d ) && 1 === substr_count( $d, '.' ) && in_array( Domain::tld( $d ), $allowed, true ) ) {
				$domains[] = $d;
			}
		}
		if ( ! $domains ) {
			return new WP_Error( 'tlders_namegen_domains', __( 'No valid domains to check.', 'tlders-domain-name-generator' ), array( 'status' => 400 ) );
		}
		$out = array();
		foreach ( ( new Availability() )->check( $domains ) as $domain => $available ) {
			$out[] = apply_filters( 'tlders_namegen_domain', array( 'domain' => $domain, 'tld' => Domain::tld( $domain ), 'available' => $available, 'register' => true === $available ? $this->register_link( $domain ) : '' ) );
		}
		return array( 'results' => $out );
	}

	public function shortcode( $atts ): string {
		$atts    = shortcode_atts( array( 'placeholder' => __( 'Describe your project, e.g. organic coffee shop in Berlin', 'tlders-domain-name-generator' ), 'button' => __( 'Generate names', 'tlders-domain-name-generator' ), 'tlds' => '' ), $atts, 'tlders_name_generator' );
		$allowed = self::parse_tlds( (string) $this->setting( 'tlds' ) );
		$offered = $atts['tlds'] ? array_values( array_intersect( self::parse_tlds( $atts['tlds'] ), $allowed ) ) : $allowed;
		$checked = $this->requested_tlds( '' );
		$this->enqueue_assets();
		wp_localize_script(
			'tlders-namegen',
			'TLDersNameGen',
			array(
				'registerText' => (string) $this->setting( 'register_text' ),
				'i18n'         => array(
					'available' => __( 'Available', 'tlders-domain-name-generator' ),
					'taken'     => __( 'Taken', 'tlders-domain-name-generator' ),
					'unknown'   => __( 'Check', 'tlders-domain-name-generator' ),
					'checking'  => __( 'Checking…', 'tlders-domain-name-generator' ),
					'aiBadge'   => __( 'AI', 'tlders-domain-name-generator' ),
					'onlyFree'  => __( 'Show available only', 'tlders-domain-name-generator' ),
					'noneFree'  => __( 'None of the checked domains are available. Try another description or more TLDs.', 'tlders-domain-name-generator' ),
				),
			)
		);

		$id   = wp_unique_id( 'tlders-namegen-' );
		$html = sprintf( '<label class="screen-reader-text" for="%1$s">%2$s</label><input type="text" id="%1$s" name="q" placeholder="%3$s" required maxlength="200">', esc_attr( $id ), esc_html__( 'Describe your project', 'tlders-domain-name-generator' ), esc_attr( $atts['placeholder'] ) );
		$html .= '<select name="style" aria-label="' . esc_attr__( 'Name style', 'tlders-domain-name-generator' ) . '">'
			. '<option value="any">' . esc_html__( 'Any style', 'tlders-domain-name-generator' ) . '</option>'
			. '<option value="brandable">' . esc_html__( 'Brandable', 'tlders-domain-name-generator' ) . '</option>'
			. '<option value="keyword">' . esc_html__( 'Keyword-rich', 'tlders-domain-name-generator' ) . '</option>'
			. '<option value="short">' . esc_html__( 'Short', 'tlders-domain-name-generator' ) . '</option></select>';
		$html .= '<fieldset class="tlders-namegen__tlds"><legend class="screen-reader-text">' . esc_html__( 'Extensions', 'tlders-domain-name-generator' ) . '</legend>';
		foreach ( $offered as $tld ) {
			$html .= sprintf( '<label><input type="checkbox" name="tld" value="%1$s" %2$s> .%1$s</label>', esc_attr( $tld ), checked( in_array( $tld, $checked, true ), true, false ) );
		}
		$html .= '</fieldset>';
		return self::kses( $this->tool_markup( 'tlders-namegen', $html, $atts['button'] ) );
	}

	protected function render_settings_extra(): void {
		/** TLDers Pro adds its tools for this plugin here. */
		do_action( 'tlders_namegen_settings_extra', $this );
		foreach ( array_keys( $this->pro_features() ) as $id ) {
			if ( ! Features::can_use( $id ) ) {
				echo wp_kses( Features::locked( $id ), \TLDers\Core\Module::allowed_html() );
			}
		}
	}
}
