<?php
/**
 * Boards page binding, shortcode, embed, and rewrite rules.
 *
 * @link       https://disqus.com
 * @since      3.2
 *
 * @package    Disqus
 * @subpackage Disqus/includes
 */

/**
 * Handles Disqus Boards WordPress page create/reuse, shortcode injection,
 * frontend embed rendering, and routing (History Mode with pretty permalinks,
 * Hash Mode with plain permalinks).
 *
 * Supports single-segment paths (boards) and nested paths (community/boards).
 *
 * @since      3.2
 * @package    Disqus
 * @subpackage Disqus/includes
 */
class Disqus_Boards {

	const SHORTCODE = 'disqus_boards';

	/**
	 * Registers public hooks for Boards shortcode, rewrite rules, and embed enqueue.
	 *
	 * @since    3.2
	 */
	public static function register_hooks() {
		add_shortcode( self::SHORTCODE, array( __CLASS__, 'render_shortcode' ) );
		add_action( 'init', array( __CLASS__, 'register_rewrite_rules' ) );
		add_action( 'init', array( __CLASS__, 'maybe_repair_rewrite_rules' ), 20 );
		add_action( 'permalink_structure_changed', array( __CLASS__, 'on_permalink_structure_changed' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_boards_embed' ) );
		add_filter( 'the_content', array( __CLASS__, 'maybe_append_embed_to_content' ) );
	}

	/**
	 * Whether WordPress is using pretty permalinks (any non-empty structure).
	 * Plain permalinks (?p=123 / ?page_id=123) cannot support History Mode paths.
	 *
	 * @since     3.2
	 * @return    boolean
	 */
	public static function has_pretty_permalinks() {
		return (string) get_option( 'permalink_structure', '' ) !== '';
	}

	/**
	 * Boards router mode for this site: history with pretty permalinks, hash otherwise.
	 *
	 * @since     3.2
	 * @return    string    'history' or 'hash'.
	 */
	public static function router_mode() {
		return self::has_pretty_permalinks() ? 'history' : 'hash';
	}

	/**
	 * Sanitizes a Boards page path (no leading/trailing slashes).
	 * Preserves nested segments, e.g. "Community/Boards/" → "community/boards".
	 *
	 * @since     3.2
	 * @param     string $slug    Raw slug or path from settings.
	 * @return    string          Sanitized path, or empty string if invalid.
	 */
	public static function sanitize_slug( $slug ) {
		$slug = trim( (string) $slug );
		$slug = trim( $slug, '/' );
		if ( '' === $slug ) {
			return '';
		}

		$parts = preg_split( '#/+#', $slug );
		$clean = array();
		foreach ( $parts as $part ) {
			$part = sanitize_title( $part );
			if ( '' !== $part ) {
				$clean[] = $part;
			}
		}

		return implode( '/', $clean );
	}

	/**
	 * History Mode basePath for the configured Boards path (leading slash, no trailing slash).
	 * Includes the WordPress home path prefix for subdirectory installs
	 * (e.g. home_url http://example.com/blog + slug boards → /blog/boards).
	 *
	 * @since     3.2
	 * @param     string|null $slug    Optional path; defaults to saved option.
	 * @return    string
	 */
	public static function base_path( $slug = null ) {
		if ( null === $slug ) {
			$slug = get_option( 'disqus_boards_url', '' );
		}
		$slug = self::sanitize_slug( $slug );
		if ( '' === $slug ) {
			return '';
		}

		$home_path = wp_parse_url( home_url( '/' ), PHP_URL_PATH );
		$home_path = is_string( $home_path ) ? untrailingslashit( $home_path ) : '';
		if ( '' === $home_path || '/' === $home_path ) {
			$home_path = '';
		}

		return $home_path . '/' . $slug;
	}

	/**
	 * Public URL for the bound Boards page (plain or pretty permalinks).
	 *
	 * @since     3.2
	 * @param     int|null $page_id    Optional page ID; defaults to saved option.
	 * @return    string               Permalink, or empty string if unbound.
	 */
	public static function page_url( $page_id = null ) {
		if ( null === $page_id ) {
			$page_id = absint( get_option( 'disqus_boards_page_id', 0 ) );
		} else {
			$page_id = absint( $page_id );
		}
		if ( ! $page_id ) {
			return '';
		}
		$url = get_permalink( $page_id );
		return $url ? (string) $url : '';
	}

	/**
	 * Whether Boards has enough local config to bind a page (shortname + slug).
	 *
	 * @since     3.2
	 * @return    boolean
	 */
	public static function has_local_config() {
		$shortname = trim( (string) get_option( 'disqus_boards_shortname', '' ) );
		$slug      = self::sanitize_slug( get_option( 'disqus_boards_url', '' ) );
		return '' !== $shortname && '' !== $slug;
	}

	/**
	 * Whether the Boards frontend embed is enabled for this site.
	 * Defaults to enabled when the option has never been set.
	 *
	 * @since     3.2
	 * @return    boolean
	 */
	public static function is_enabled() {
		$value = get_option( 'disqus_boards_enabled', null );
		if ( null === $value ) {
			return true;
		}
		return ! empty( $value );
	}

	/**
	 * Server-side probe for a real boards.js payload.
	 *
	 * Shortnames without Boards often return HTTP 204 with an empty body, which
	 * still fires script.onload in browsers — so we require HTTP 200 + non-empty JS.
	 * Transport failures leave checked=false so the admin UI does not treat them as
	 * a definitive "not provisioned" result.
	 *
	 * @since     3.2
	 * @param     string $shortname    Disqus shortname to probe.
	 * @return    array{
	 *     accessible: boolean,
	 *     checked: boolean
	 * }
	 */
	public static function probe_boards_js( $shortname ) {
		$result = array(
			'accessible' => false,
			'checked'    => false,
		);

		$shortname = strtolower( trim( (string) $shortname ) );
		if ( '' === $shortname ) {
			return $result;
		}

		$url      = 'https://' . $shortname . '.disqus.com/boards.js';
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 2,
				'headers'     => array(
					'Accept' => 'application/javascript,*/*;q=0.8',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $result;
		}

		// Any HTTP response means we could verify (including 204 / empty).
		$result['checked']    = true;
		$code                 = (int) wp_remote_retrieve_response_code( $response );
		$body                 = (string) wp_remote_retrieve_body( $response );
		$result['accessible'] = ( 200 === $code && '' !== trim( $body ) );

		return $result;
	}

	/**
	 * Origin for this WordPress site (scheme + host + optional port), used for CORS checks.
	 *
	 * @since     3.2
	 * @return    string
	 */
	public static function get_site_origin() {
		$home = wp_parse_url( home_url() );
		if ( empty( $home['host'] ) ) {
			return '';
		}

		$scheme = isset( $home['scheme'] ) ? $home['scheme'] : 'http';
		$origin = $scheme . '://' . $home['host'];
		if ( ! empty( $home['port'] ) ) {
			$origin .= ':' . $home['port'];
		}

		return $origin;
	}

	/**
	 * Whether this site's origin is listed in the Boards site corsAllowedOrigins.
	 *
	 * @since     3.2
	 * @param     string $shortname    Disqus Boards shortname.
	 * @return    array{
	 *     allowed: boolean,
	 *     checked: boolean,
	 *     origin: string
	 * }
	 */
	public static function probe_cors_allowed( $shortname ) {
		$shortname = strtolower( trim( (string) $shortname ) );
		$origin    = self::get_site_origin();
		$result    = array(
			'allowed' => false,
			'checked' => false,
			'origin'  => $origin,
		);

		if ( '' === $shortname || '' === $origin ) {
			return $result;
		}

		$url      = 'https://boards.services.disqus.com/api/v1/site?siteSlug=' . rawurlencode( $shortname );
		$response = wp_remote_get(
			$url,
			array(
				'timeout'     => 8,
				'redirection' => 2,
				'headers'     => array(
					'Accept' => 'application/json',
				),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $result;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( 200 !== $code || ! is_array( $body ) ) {
			return $result;
		}

		$allowed_origins = array();
		if ( isset( $body['corsAllowedOrigins'] ) && is_array( $body['corsAllowedOrigins'] ) ) {
			$allowed_origins = $body['corsAllowedOrigins'];
		}

		$result['checked'] = true;
		$result['allowed'] = in_array( $origin, $allowed_origins, true );

		return $result;
	}

	/**
	 * Combined Boards readiness probe: boards.js payload + CORS allowlist.
	 *
	 * @since     3.2
	 * @param     string $shortname    Disqus Boards shortname.
	 * @return    array
	 */
	public static function probe_boards_status( $shortname ) {
		$shortname = strtolower( trim( (string) $shortname ) );
		$js        = self::probe_boards_js( $shortname );
		$cors      = self::probe_cors_allowed( $shortname );

		return array(
			'accessible'  => $js['accessible'],
			'jsChecked'   => $js['checked'],
			'corsAllowed' => $cors['allowed'],
			'corsChecked' => $cors['checked'],
			'origin'      => $cors['origin'],
			'shortname'   => $shortname,
		);
	}

	/**
	 * Resolves or creates the Boards WP page, ensures the shortcode marker,
	 * stores the page ID, and flushes rewrites when the slug binding changes.
	 *
	 * @since     3.2
	 * @param     string|null $slug                      Desired page path; defaults to saved option.
	 * @param     string|null $shortname                 Boards shortname; defaults to saved option.
	 * @param     string|null $previous_slug_for_flush   Path before this save (for rewrite flush detection).
	 * @param     int|null    $previous_page_id_for_flush Page ID before this save (for rewrite flush detection).
	 * @return    int|WP_Error                           Bound page ID, or error on failure.
	 */
	public static function ensure_page( $slug = null, $shortname = null, $previous_slug_for_flush = null, $previous_page_id_for_flush = null ) {
		if ( null === $slug ) {
			$slug = get_option( 'disqus_boards_url', '' );
		}
		if ( null === $shortname ) {
			$shortname = get_option( 'disqus_boards_shortname', '' );
		}

		$slug      = self::sanitize_slug( $slug );
		$shortname = strtolower( trim( (string) $shortname ) );

		if ( '' === $slug ) {
			return new WP_Error( 'disqus_boards_invalid_slug', 'Boards URL/slug is required.' );
		}
		if ( '' === $shortname ) {
			return new WP_Error( 'disqus_boards_invalid_shortname', 'Boards shortname is required.' );
		}

		$stored_page_id = absint( get_option( 'disqus_boards_page_id', 0 ) );
		$previous_slug  = null !== $previous_slug_for_flush
			? self::sanitize_slug( $previous_slug_for_flush )
			: self::sanitize_slug( get_option( 'disqus_boards_url', '' ) );
		$previous_page_id = null !== $previous_page_id_for_flush
			? absint( $previous_page_id_for_flush )
			: $stored_page_id;

		$page = self::resolve_page( $slug, $stored_page_id ? $stored_page_id : $previous_page_id );
		if ( is_wp_error( $page ) ) {
			return $page;
		}

		self::ensure_shortcode_on_page( $page->ID );

		if ( $previous_page_id && (int) $previous_page_id !== (int) $page->ID ) {
			self::remove_shortcode_from_page( $previous_page_id );
		}

		update_option( 'disqus_boards_shortname', $shortname );
		update_option( 'disqus_boards_url', $slug );
		update_option( 'disqus_boards_page_id', (string) $page->ID );

		$binding_changed = ( $previous_slug !== $slug ) || ( $previous_page_id !== (int) $page->ID );
		if ( $binding_changed ) {
			// Always drop the in-memory catch-all before flush. add_rewrite_rule( ..., 'top' )
			// merges such that an existing pattern key keeps its prior query (stale page_id).
			if ( '' !== $previous_slug ) {
				self::unregister_rewrite_rules( $previous_slug );
			}
			if ( self::has_pretty_permalinks() ) {
				self::flush_rewrite_rules();
			} elseif ( '' !== $previous_slug ) {
				// Pretty → plain mid-request, or leftover rules after a prior pretty bind.
				flush_rewrite_rules( false );
			}
		}

		return (int) $page->ID;
	}

	/**
	 * Finds an existing page by path or stored ID, updates hierarchy if needed, or creates pages.
	 *
	 * @since     3.2
	 * @access    private
	 * @param     string $path               Desired path (e.g. boards or community/boards).
	 * @param     int    $previous_page_id   Previously stored Boards page ID.
	 * @return    WP_Post|WP_Error
	 */
	private static function resolve_page( $path, $previous_page_id ) {
		$page_at_path = self::published_page_at_path( $path );
		if ( is_wp_error( $page_at_path ) ) {
			return $page_at_path;
		}
		if ( $page_at_path instanceof WP_Post ) {
			return $page_at_path;
		}

		$segments = explode( '/', $path );
		$leaf     = array_pop( $segments );

		// Extending boards → boards/test/one would otherwise reuse the bound page as its
		// own parent; WordPress rejects that cycle and the leaf permalink collapses to /one/.
		if ( $previous_page_id ) {
			$vacated = self::vacate_bound_page_if_path_prefix( $previous_page_id, $path );
			if ( is_wp_error( $vacated ) ) {
				return $vacated;
			}
		}

		$parent = self::ensure_parent_pages( $segments, $previous_page_id );
		if ( is_wp_error( $parent ) ) {
			return $parent;
		}
		$parent_id = $parent;

		if ( $previous_page_id ) {
			$stored = get_post( $previous_page_id );
			if ( $stored instanceof WP_Post && 'page' === $stored->post_type && 'publish' === $stored->post_status ) {
				$needs_update = ( $stored->post_name !== $leaf ) || ( (int) $stored->post_parent !== (int) $parent_id );
				if ( $needs_update ) {
					$updated = wp_update_post(
						array(
							'ID'          => $stored->ID,
							'post_name'   => $leaf,
							'post_parent' => $parent_id,
						),
						true
					);
					if ( is_wp_error( $updated ) ) {
						return $updated;
					}
					$stored = get_post( $stored->ID );
				}
				return $stored;
			}
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => self::title_from_segment( $leaf ),
				'post_name'    => $leaf,
				'post_parent'  => $parent_id,
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '',
			),
			true
		);

		if ( is_wp_error( $page_id ) ) {
			return $page_id;
		}

		$page = get_post( $page_id );
		if ( ! $page instanceof WP_Post ) {
			return new WP_Error( 'disqus_boards_page_create_failed', 'Failed to create the Boards page.' );
		}

		return $page;
	}

	/**
	 * If the bound page currently occupies a prefix of the new path, move it aside so
	 * parent segments can be created without a circular parent relationship.
	 *
	 * @since     3.2
	 * @access    private
	 * @param     int    $page_id    Bound Boards page ID.
	 * @param     string $new_path   Sanitized target path.
	 * @return    true|WP_Error
	 */
	private static function vacate_bound_page_if_path_prefix( $page_id, $new_path ) {
		$previous_uri = get_page_uri( $page_id );
		if ( ! is_string( $previous_uri ) || '' === $previous_uri ) {
			return true;
		}

		$previous_uri = self::sanitize_slug( $previous_uri );
		if ( '' === $previous_uri || $previous_uri === $new_path ) {
			return true;
		}

		// Prefix match: boards is a prefix of boards/test/one.
		if ( 0 !== strpos( $new_path . '/', $previous_uri . '/' ) ) {
			return true;
		}

		$updated = wp_update_post(
			array(
				'ID'          => $page_id,
				'post_name'   => 'disqus-boards-moving-' . $page_id,
				'post_parent' => 0,
			),
			true
		);

		return is_wp_error( $updated ) ? $updated : true;
	}

	/**
	 * Ensures each parent segment exists as a published page; returns the deepest parent ID (0 if none).
	 *
	 * @since     3.2
	 * @access    private
	 * @param     array $segments          Parent path segments (not including the leaf).
	 * @param     int   $exclude_page_id   Bound Boards page ID that must not be reused as a parent.
	 * @return    int|WP_Error
	 */
	private static function ensure_parent_pages( array $segments, $exclude_page_id = 0 ) {
		$parent_id = 0;
		$built     = '';

		foreach ( $segments as $segment ) {
			$built    = '' === $built ? $segment : $built . '/' . $segment;
			$existing = self::published_page_at_path( $built );
			if ( is_wp_error( $existing ) ) {
				return $existing;
			}

			if ( $existing instanceof WP_Post ) {
				if ( $exclude_page_id && (int) $existing->ID === (int) $exclude_page_id ) {
					$existing = null;
				} else {
					$parent_id = (int) $existing->ID;
					continue;
				}
			}

			$page_id = wp_insert_post(
				array(
					'post_title'   => self::title_from_segment( $segment ),
					'post_name'    => $segment,
					'post_parent'  => $parent_id,
					'post_status'  => 'publish',
					'post_type'    => 'page',
					'post_content' => '',
				),
				true
			);

			if ( is_wp_error( $page_id ) ) {
				return $page_id;
			}

			$parent_id = (int) $page_id;
		}

		return $parent_id;
	}

	/**
	 * Human-readable page title derived from a single path segment.
	 *
	 * @since     3.2
	 * @access    private
	 * @param     string $segment    Sanitized path segment.
	 * @return    string
	 */
	private static function title_from_segment( $segment ) {
		$parts = explode( '-', $segment );
		$parts = array_map( 'ucfirst', $parts );
		$title = implode( ' ', $parts );
		return '' !== $title ? $title : 'Boards';
	}

	/**
	 * Returns a published page at the path, null if none, or WP_Error if blocked by a non-published page.
	 *
	 * @since     3.2
	 * @access    private
	 * @param     string $path    Page path (e.g. boards or community/boards).
	 * @return    WP_Post|WP_Error|null
	 */
	private static function published_page_at_path( $path ) {
		$page = get_page_by_path( $path );
		if ( ! ( $page instanceof WP_Post ) || 'page' !== $page->post_type ) {
			return null;
		}
		if ( 'publish' !== $page->post_status ) {
			return new WP_Error(
				'disqus_boards_page_not_published',
				'A page already exists at this path but is not published.'
			);
		}
		return $page;
	}

	/**
	 * Appends the Boards shortcode to a page once if missing.
	 *
	 * @since     3.2
	 * @param     int $page_id    WordPress page ID.
	 * @return    boolean         Whether the page content was updated.
	 */
	public static function ensure_shortcode_on_page( $page_id ) {
		$page = get_post( $page_id );
		if ( ! $page instanceof WP_Post ) {
			return false;
		}

		if ( self::content_has_shortcode( $page->post_content ) ) {
			return false;
		}

		$new_content = rtrim( $page->post_content ) . self::shortcode_block_markup( $page->post_content );
		$result      = wp_update_post(
			array(
				'ID'           => $page_id,
				'post_content' => $new_content,
			),
			true
		);

		return ! is_wp_error( $result );
	}

	/**
	 * Removes the Boards shortcode (classic or block-wrapped) from a page.
	 *
	 * @since     3.2
	 * @param     int $page_id    WordPress page ID.
	 * @return    boolean         Whether the page content was updated.
	 */
	public static function remove_shortcode_from_page( $page_id ) {
		$page = get_post( $page_id );
		if ( ! $page instanceof WP_Post ) {
			return false;
		}

		if ( ! self::content_has_shortcode( $page->post_content ) ) {
			return false;
		}

		$tag     = preg_quote( self::SHORTCODE, '/' );
		$content = $page->post_content;
		$content = preg_replace(
			'/\s*<!--\s*wp:shortcode\s*-->\s*\[' . $tag . '\]\s*<!--\s*\/wp:shortcode\s*-->\s*/',
			"\n\n",
			$content
		);
		$content = preg_replace( '/\s*\[' . $tag . '(?:\s[^\]]*)?\]\s*/', "\n\n", $content );
		$content = trim( $content );

		$result = wp_update_post(
			array(
				'ID'           => $page_id,
				'post_content' => $content,
			),
			true
		);

		return ! is_wp_error( $result );
	}

	/**
	 * Whether page content already includes the Boards shortcode marker.
	 *
	 * @since     3.2
	 * @param     string $content    Post content.
	 * @return    boolean
	 */
	public static function content_has_shortcode( $content ) {
		if ( false !== strpos( $content, '[' . self::SHORTCODE . ']' ) ) {
			return true;
		}
		return has_shortcode( $content, self::SHORTCODE );
	}

	/**
	 * Markup used when appending the shortcode (block-aware when content uses blocks).
	 *
	 * @since     3.2
	 * @access    private
	 * @param     string $existing_content    Current post content (may be empty for new pages).
	 * @return    string
	 */
	private static function shortcode_block_markup( $existing_content ) {
		$shortcode = '[' . self::SHORTCODE . ']';
		$use_block = '' === $existing_content
			|| ( function_exists( 'has_blocks' ) && has_blocks( $existing_content ) );

		if ( $use_block ) {
			return "\n\n<!-- wp:shortcode -->\n" . $shortcode . "\n<!-- /wp:shortcode -->\n";
		}

		return "\n\n" . $shortcode . "\n";
	}

	/**
	 * Shortcode callback: host div for the Boards embed.
	 *
	 * @since     3.2
	 * @return    string
	 */
	public static function render_shortcode() {
		if ( ! self::is_enabled() || ! self::has_local_config() ) {
			return '';
		}

		return '<div id="disqus-boards-host"></div>';
	}

	/**
	 * Fallback: if this is the bound Boards page but the shortcode was removed, append the host.
	 *
	 * @since     3.2
	 * @param     string $content    Post content.
	 * @return    string
	 */
	public static function maybe_append_embed_to_content( $content ) {
		if ( ! self::is_enabled() ) {
			return $content;
		}

		if ( ! is_singular( 'page' ) || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$page_id = absint( get_option( 'disqus_boards_page_id', 0 ) );
		if ( ! $page_id || get_the_ID() !== $page_id ) {
			return $content;
		}

		if ( ! self::has_local_config() ) {
			return $content;
		}

		if ( self::content_has_shortcode( $content ) || false !== strpos( $content, 'id="disqus-boards-host"' ) ) {
			return $content;
		}

		return $content . self::render_shortcode();
	}

	/**
	 * Enqueues boards.js with History or Hash Mode config on the Boards page.
	 *
	 * @since    3.2
	 */
	public static function enqueue_boards_embed() {
		if ( ! self::should_load_embed() ) {
			return;
		}

		$shortname   = strtolower( trim( (string) get_option( 'disqus_boards_shortname', '' ) ) );
		$router_mode = self::router_mode();
		$base_path   = self::base_path();

		$script_url = 'https://' . $shortname . '.disqus.com/boards.js';
		$handle     = 'disqus-boards';

		wp_register_script( $handle, esc_url_raw( $script_url ), array(), DISQUS_VERSION, true );

		if ( 'history' === $router_mode ) {
			$config_js = sprintf(
				'window.disqus_boards_config = function () { this.routerMode = %s; this.basePath = %s; };',
				wp_json_encode( 'history' ),
				wp_json_encode( $base_path )
			);
		} else {
			// Hash Mode: no server rewrites; basePath is optional per Disqus docs.
			$config_js = sprintf(
				'window.disqus_boards_config = function () { this.routerMode = %s; };',
				wp_json_encode( 'hash' )
			);
		}
		wp_add_inline_script( $handle, $config_js, 'before' );
		wp_enqueue_script( $handle );
	}

	/**
	 * Whether the current request should load the Boards embed script.
	 *
	 * @since     3.2
	 * @return    boolean
	 */
	public static function should_load_embed() {
		if ( is_feed() || is_admin() ) {
			return false;
		}

		if ( ! self::is_enabled() || ! self::has_local_config() ) {
			return false;
		}

		$page_id = absint( get_option( 'disqus_boards_page_id', 0 ) );
		if ( ! $page_id ) {
			return false;
		}

		return is_page( $page_id );
	}

	/**
	 * Rewrite pattern key for the Boards History Mode catch-all.
	 * Must match register_rewrite_rules() / unregister_rewrite_rules().
	 *
	 * @since     3.2
	 * @param     string $slug    Sanitized Boards path.
	 * @return    string
	 */
	private static function boards_rewrite_pattern( $slug ) {
		return '^' . preg_quote( $slug, '/' ) . '/.+?';
	}

	/**
	 * Whether the persisted rewrite_rules option includes the Boards History Mode catch-all.
	 *
	 * @since     3.2
	 * @return    boolean
	 */
	public static function has_boards_rewrite_rule() {
		$slug    = self::sanitize_slug( get_option( 'disqus_boards_url', '' ) );
		$page_id = absint( get_option( 'disqus_boards_page_id', 0 ) );
		if ( '' === $slug || ! $page_id ) {
			return false;
		}

		$rules = get_option( 'rewrite_rules' );
		if ( ! is_array( $rules ) ) {
			return false;
		}

		$pattern = self::boards_rewrite_pattern( $slug );
		if ( ! isset( $rules[ $pattern ] ) ) {
			return false;
		}

		// Exact match — strpos('page_id=10') would false-positive on page_id=100.
		return 'index.php?page_id=' . $page_id === $rules[ $pattern ];
	}

	/**
	 * Flushes Boards rewrite rules when permalink structure changes (e.g. plain → pretty).
	 * Binding-only flushes miss this case because the Boards path did not change.
	 *
	 * @since    3.2
	 */
	public static function on_permalink_structure_changed() {
		if ( ! self::has_local_config() ) {
			return;
		}
		if ( ! self::has_pretty_permalinks() ) {
			// Pretty → plain: drop History Mode rules so flush does not re-persist them.
			self::unregister_rewrite_rules();
			flush_rewrite_rules( false );
			return;
		}
		self::flush_rewrite_rules();
	}

	/**
	 * One-time repair: if History Mode is active but the catch-all is missing from
	 * persisted rules (e.g. after plain → pretty without a Boards re-save), flush.
	 *
	 * @since    3.2
	 */
	public static function maybe_repair_rewrite_rules() {
		if ( ! self::has_pretty_permalinks() || ! self::has_local_config() ) {
			return;
		}
		if ( self::has_boards_rewrite_rule() ) {
			return;
		}
		self::flush_rewrite_rules();
	}

	/**
	 * Registers History Mode rewrite rules for paths under the Boards base path.
	 * No-ops when the site uses plain permalinks (Hash Mode).
	 *
	 * @since    3.2
	 */
	public static function register_rewrite_rules() {
		if ( ! self::has_pretty_permalinks() ) {
			return;
		}

		$slug    = self::sanitize_slug( get_option( 'disqus_boards_url', '' ) );
		$page_id = absint( get_option( 'disqus_boards_page_id', 0 ) );

		if ( '' === $slug || ! $page_id ) {
			return;
		}

		add_rewrite_rule(
			self::boards_rewrite_pattern( $slug ),
			'index.php?page_id=' . $page_id,
			'top'
		);
	}

	/**
	 * Flushes rewrite rules after registering the current Boards rule.
	 *
	 * @since    3.2
	 */
	public static function flush_rewrite_rules() {
		self::register_rewrite_rules();
		flush_rewrite_rules( false );
	}

	/**
	 * Removes the Boards History Mode catch-all from the in-memory rewrite map.
	 * Call before flush_rewrite_rules() on deactivation, slug change, or pretty → plain
	 * so the rule is not re-persisted.
	 *
	 * @since    3.2
	 * @param     string|null $slug    Path to unregister; defaults to the saved Boards URL.
	 */
	public static function unregister_rewrite_rules( $slug = null ) {
		global $wp_rewrite;

		if ( null === $slug ) {
			$slug = get_option( 'disqus_boards_url', '' );
		}
		$slug = self::sanitize_slug( $slug );
		if ( '' === $slug || ! ( $wp_rewrite instanceof WP_Rewrite ) ) {
			return;
		}

		$pattern = self::boards_rewrite_pattern( $slug );
		if ( isset( $wp_rewrite->extra_rules_top[ $pattern ] ) ) {
			unset( $wp_rewrite->extra_rules_top[ $pattern ] );
		}
	}
}
