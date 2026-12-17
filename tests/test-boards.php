<?php
/**
 * Tests for Disqus_Boards page binding, shortcode, and rewrite helpers.
 */

class Test_Disqus_Boards extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( 'disqus_boards_shortname' );
		delete_option( 'disqus_boards_url' );
		delete_option( 'disqus_boards_page_id' );
		delete_option( 'disqus_boards_enabled' );
	}

	public function test_sanitize_slug() {
		$this->assertEquals( 'boards', Disqus_Boards::sanitize_slug( '/boards/' ) );
		$this->assertEquals( 'my-boards', Disqus_Boards::sanitize_slug( 'My Boards' ) );
		$this->assertEquals( 'community/boards', Disqus_Boards::sanitize_slug( '/Community/Boards/' ) );
		$this->assertEquals( 'community/my-boards', Disqus_Boards::sanitize_slug( 'community/My Boards' ) );
		$this->assertEquals( '', Disqus_Boards::sanitize_slug( '   ' ) );
		$this->assertEquals( '/community/boards', Disqus_Boards::base_path( 'community/boards' ) );
	}

	public function test_base_path_includes_home_subdirectory_prefix() {
		$this->assertEquals( '/boards', Disqus_Boards::base_path( 'boards' ) );

		$filter = function() {
			return 'http://example.com/blog';
		};
		add_filter( 'option_home', $filter );
		$this->assertEquals( '/blog/boards', Disqus_Boards::base_path( 'boards' ) );
		$this->assertEquals( '/blog/community/boards', Disqus_Boards::base_path( 'community/boards' ) );
		remove_filter( 'option_home', $filter );
	}

	public function test_ensure_page_creates_nested_hierarchy() {
		$page_id = Disqus_Boards::ensure_page( 'community/boards', 'boards-example' );

		$this->assertFalse( is_wp_error( $page_id ) );
		$page = get_post( $page_id );
		$this->assertEquals( 'boards', $page->post_name );
		$this->assertNotEquals( 0, (int) $page->post_parent );

		$parent = get_post( $page->post_parent );
		$this->assertEquals( 'community', $parent->post_name );
		$this->assertEquals( 'community/boards', get_option( 'disqus_boards_url' ) );
		$this->assertTrue( Disqus_Boards::content_has_shortcode( $page->post_content ) );
		$this->assertFalse( Disqus_Boards::content_has_shortcode( $parent->post_content ) );

		$by_path = get_page_by_path( 'community/boards' );
		$this->assertEquals( $page_id, $by_path->ID );
	}

	public function test_ensure_page_reuses_existing_nested_page() {
		$parent_id = $this->factory->post->create(
			array(
				'post_type'   => 'page',
				'post_name'   => 'community',
				'post_title'  => 'Community',
				'post_status' => 'publish',
			)
		);
		$child_id = $this->factory->post->create(
			array(
				'post_type'    => 'page',
				'post_name'    => 'boards',
				'post_title'   => 'Boards',
				'post_parent'  => $parent_id,
				'post_content' => 'Existing',
				'post_status'  => 'publish',
			)
		);

		$page_id = Disqus_Boards::ensure_page( 'community/boards', 'boards-example' );
		$this->assertEquals( $child_id, $page_id );
		$page = get_post( $page_id );
		$this->assertStringContainsString( 'Existing', $page->post_content );
		$this->assertTrue( Disqus_Boards::content_has_shortcode( $page->post_content ) );
	}

	public function test_ensure_page_creates_page_with_shortcode() {
		$page_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );

		$this->assertFalse( is_wp_error( $page_id ) );
		$this->assertIsInt( $page_id );

		$page = get_post( $page_id );
		$this->assertEquals( 'page', $page->post_type );
		$this->assertEquals( 'boards', $page->post_name );
		$this->assertEquals( 'publish', $page->post_status );
		$this->assertTrue( Disqus_Boards::content_has_shortcode( $page->post_content ) );
		$this->assertEquals( (string) $page_id, get_option( 'disqus_boards_page_id' ) );
		$this->assertEquals( 'boards', get_option( 'disqus_boards_url' ) );
		$this->assertEquals( 'boards-example', get_option( 'disqus_boards_shortname' ) );
	}

	public function test_ensure_page_reuses_existing_page_and_appends_shortcode_once() {
		$existing_id = $this->factory->post->create(
			array(
				'post_type'    => 'page',
				'post_name'    => 'community',
				'post_title'   => 'Community',
				'post_content' => '<!-- wp:paragraph --><p>Hello</p><!-- /wp:paragraph -->',
				'post_status'  => 'publish',
			)
		);

		$page_id = Disqus_Boards::ensure_page( 'community', 'boards-example' );
		$this->assertEquals( $existing_id, $page_id );

		$page = get_post( $page_id );
		$this->assertStringContainsString( 'Hello', $page->post_content );
		$this->assertTrue( Disqus_Boards::content_has_shortcode( $page->post_content ) );
		$this->assertEquals( 1, substr_count( $page->post_content, '[disqus_boards]' ) );

		// Second ensure must not duplicate the shortcode.
		Disqus_Boards::ensure_page( 'community', 'boards-example' );
		$page = get_post( $page_id );
		$this->assertEquals( 1, substr_count( $page->post_content, '[disqus_boards]' ) );
	}

	public function test_ensure_page_renames_bound_page_when_slug_changes() {
		$first_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $first_id ) );

		$second_id = Disqus_Boards::ensure_page( 'discussions', 'boards-example' );
		$this->assertEquals( $first_id, $second_id );

		$page = get_post( $second_id );
		$this->assertEquals( 'discussions', $page->post_name );
		$this->assertEquals( 'discussions', get_option( 'disqus_boards_url' ) );
	}

	public function test_ensure_page_moves_bound_page_into_nested_path() {
		$first_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $first_id ) );

		$second_id = Disqus_Boards::ensure_page( 'community/boards', 'boards-example' );
		$this->assertEquals( $first_id, $second_id );

		$page = get_post( $second_id );
		$this->assertEquals( 'boards', $page->post_name );
		$this->assertNotEquals( 0, (int) $page->post_parent );
		$this->assertEquals( 'community', get_post( $page->post_parent )->post_name );
		$this->assertEquals( 'community/boards', get_option( 'disqus_boards_url' ) );
	}

	public function test_ensure_page_extends_path_prefix_without_collapsing_permalink() {
		$this->set_permalink_structure( '/%postname%/' );

		$first_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $first_id ) );
		$this->assertSame( home_url( '/boards/' ), get_permalink( $first_id ) );

		// boards → boards/test/one must not end up as /one/ (circular parent bug).
		$second_id = Disqus_Boards::ensure_page( 'boards/test/one', 'boards-example' );
		$this->assertFalse( is_wp_error( $second_id ) );
		$this->assertEquals( $first_id, $second_id );

		$page = get_post( $second_id );
		$this->assertEquals( 'one', $page->post_name );
		$this->assertNotEquals( 0, (int) $page->post_parent );
		$this->assertEquals( 'boards/test/one', get_option( 'disqus_boards_url' ) );
		$this->assertSame(
			home_url( '/boards/test/one/' ),
			get_permalink( $second_id ),
			'Extending a path prefix must keep the full nested permalink.'
		);
		$this->assertSame( home_url( '/boards/test/one/' ), Disqus_Boards::page_url() );
	}

	public function test_ensure_page_requires_slug_and_shortname() {
		$error = Disqus_Boards::ensure_page( '', 'boards-example' );
		$this->assertWPError( $error );

		$error = Disqus_Boards::ensure_page( 'boards', '' );
		$this->assertWPError( $error );
	}

	public function test_ensure_page_rejects_unpublished_page_at_path() {
		$draft_id = wp_insert_post(
			array(
				'post_title'  => 'Boards Draft',
				'post_name'   => 'boards',
				'post_status' => 'draft',
				'post_type'   => 'page',
			),
			true
		);
		$this->assertFalse( is_wp_error( $draft_id ) );

		$error = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertWPError( $error );
		$this->assertSame( 'disqus_boards_page_not_published', $error->get_error_code() );
	}

	public function test_ensure_page_removes_shortcode_from_previous_page() {
		$first_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $first_id ) );
		$this->assertTrue( Disqus_Boards::content_has_shortcode( get_post( $first_id )->post_content ) );

		$other_id = wp_insert_post(
			array(
				'post_title'   => 'Discussions',
				'post_name'    => 'discussions',
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => 'Hello',
			),
			true
		);
		$this->assertFalse( is_wp_error( $other_id ) );

		$second_id = Disqus_Boards::ensure_page( 'discussions', 'boards-example' );
		$this->assertEquals( $other_id, $second_id );
		$this->assertTrue( Disqus_Boards::content_has_shortcode( get_post( $second_id )->post_content ) );
		$this->assertFalse(
			Disqus_Boards::content_has_shortcode( get_post( $first_id )->post_content ),
			'Abandoned Boards page should not keep the shortcode.'
		);
	}

	public function test_page_id_rebind_updates_rewrite_query() {
		$this->set_permalink_structure( '/%postname%/' );
		$page_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );
		Disqus_Boards::flush_rewrite_rules();

		wp_delete_post( $page_id, true );

		// Simulate init registering the stale page_id still stored in options.
		Disqus_Boards::register_rewrite_rules();
		$new_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $new_id ) );
		$this->assertNotEquals( $page_id, $new_id );

		$rules = get_option( 'rewrite_rules' );
		$this->assertIsArray( $rules );
		$this->assertArrayHasKey( '^boards/.+?', $rules );
		$this->assertStringContainsString( 'page_id=' . $new_id, $rules['^boards/.+?'] );
		$this->assertStringNotContainsString( 'page_id=' . $page_id, $rules['^boards/.+?'] );
	}

	public function test_render_shortcode_outputs_host_when_configured() {
		Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$output = Disqus_Boards::render_shortcode();
		$this->assertStringContainsString( 'id="disqus-boards-host"', $output );
	}

	public function test_render_shortcode_empty_without_config() {
		$this->assertSame( '', Disqus_Boards::render_shortcode() );
	}

	public function test_probe_cors_allowed_checks_site_origin_allowlist() {
		$origin = Disqus_Boards::get_site_origin();
		$this->assertNotEmpty( $origin );

		$filter_missing = function( $preempt, $args, $url ) {
			$this->assertStringContainsString( 'boards.services.disqus.com/api/v1/site', $url );
			return array(
				'headers'  => array(),
				'body'     => wp_json_encode(
					array(
						'slug'               => 'boards-example',
						'corsAllowedOrigins' => array( 'https://other.example' ),
					)
				),
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
				'filename' => null,
			);
		};
		add_filter( 'pre_http_request', $filter_missing, 10, 3 );
		$result = Disqus_Boards::probe_cors_allowed( 'boards-example' );
		remove_filter( 'pre_http_request', $filter_missing, 10 );

		$this->assertTrue( $result['checked'] );
		$this->assertFalse( $result['allowed'] );
		$this->assertEquals( $origin, $result['origin'] );

		$filter_allowed = function( $preempt, $args, $url ) use ( $origin ) {
			return array(
				'headers'  => array(),
				'body'     => wp_json_encode(
					array(
						'slug'               => 'boards-example',
						'corsAllowedOrigins' => array( $origin ),
					)
				),
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
				'filename' => null,
			);
		};
		add_filter( 'pre_http_request', $filter_allowed, 10, 3 );
		$result = Disqus_Boards::probe_cors_allowed( 'boards-example' );
		remove_filter( 'pre_http_request', $filter_allowed, 10 );

		$this->assertTrue( $result['checked'] );
		$this->assertTrue( $result['allowed'] );
	}

	public function test_boards_enabled_defaults_to_true_and_gates_embed() {
		Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertTrue( Disqus_Boards::is_enabled() );
		$this->assertStringContainsString( 'id="disqus-boards-host"', Disqus_Boards::render_shortcode() );

		update_option( 'disqus_boards_enabled', '' );
		$this->assertFalse( Disqus_Boards::is_enabled() );
		$this->assertSame( '', Disqus_Boards::render_shortcode() );

		update_option( 'disqus_boards_enabled', '1' );
		$this->assertTrue( Disqus_Boards::is_enabled() );
		$this->assertStringContainsString( 'id="disqus-boards-host"', Disqus_Boards::render_shortcode() );
	}

	public function test_router_mode_follows_permalink_structure() {
		$this->set_permalink_structure( '' );
		$this->assertFalse( Disqus_Boards::has_pretty_permalinks() );
		$this->assertEquals( 'hash', Disqus_Boards::router_mode() );

		$this->set_permalink_structure( '/%postname%/' );
		$this->assertTrue( Disqus_Boards::has_pretty_permalinks() );
		$this->assertEquals( 'history', Disqus_Boards::router_mode() );
	}

	public function test_register_rewrite_rules_skipped_with_plain_permalinks() {
		$this->set_permalink_structure( '' );
		$page_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );

		Disqus_Boards::flush_rewrite_rules();
		$rules = get_option( 'rewrite_rules' );

		$matched = false;
		if ( is_array( $rules ) ) {
			foreach ( array_keys( $rules ) as $pattern ) {
				if ( false !== strpos( $pattern, 'boards/' ) ) {
					$matched = true;
					break;
				}
			}
		}
		$this->assertFalse( $matched, 'Plain permalinks should not register Boards History Mode rewrite rules.' );
	}

	public function test_register_rewrite_rules_adds_rule_for_slug() {
		// Must sync $wp_rewrite (update_option alone leaves rewrite_rules empty in tests).
		$this->set_permalink_structure( '/%postname%/' );
		$page_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );

		Disqus_Boards::flush_rewrite_rules();
		$rules = get_option( 'rewrite_rules' );

		$this->assertIsArray( $rules );
		$matched = false;
		foreach ( array_keys( $rules ) as $pattern ) {
			if ( false !== strpos( $pattern, 'boards/' ) ) {
				$matched = true;
				$this->assertStringContainsString( 'page_id=' . $page_id, $rules[ $pattern ] );
				break;
			}
		}
		$this->assertTrue( $matched, 'Expected a rewrite rule for the Boards slug.' );
	}

	public function test_register_rewrite_rules_adds_rule_for_nested_path() {
		$this->set_permalink_structure( '/%postname%/' );
		$page_id = Disqus_Boards::ensure_page( 'community/boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );

		Disqus_Boards::flush_rewrite_rules();
		$rules = get_option( 'rewrite_rules' );

		$this->assertIsArray( $rules );
		$this->assertTrue(
			Disqus_Boards::has_boards_rewrite_rule(),
			'Nested paths must match the preg_quoted rewrite key.'
		);
		$matched = false;
		foreach ( array_keys( $rules ) as $pattern ) {
			if ( false !== strpos( $pattern, 'community\/boards/' ) ) {
				$matched = true;
				$this->assertStringContainsString( 'page_id=' . $page_id, $rules[ $pattern ] );
				break;
			}
		}
		$this->assertTrue( $matched, 'Expected a rewrite rule for the nested Boards path.' );
	}

	public function test_plain_to_pretty_permalinks_persists_boards_rewrite_rule() {
		$this->set_permalink_structure( '' );
		$page_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );
		$this->assertFalse( Disqus_Boards::has_boards_rewrite_rule() );

		// Simulates Settings → Permalinks → Post name without re-saving Boards.
		$this->set_permalink_structure( '/%postname%/' );
		Disqus_Boards::on_permalink_structure_changed();

		$this->assertTrue( Disqus_Boards::has_boards_rewrite_rule() );
		$rules = get_option( 'rewrite_rules' );
		$this->assertIsArray( $rules );
		$matched = false;
		foreach ( array_keys( $rules ) as $pattern ) {
			if ( false !== strpos( $pattern, 'boards/' ) ) {
				$matched = true;
				$this->assertStringContainsString( 'page_id=' . $page_id, $rules[ $pattern ] );
				break;
			}
		}
		$this->assertTrue( $matched, 'Expected Boards rewrite rule after plain → pretty without re-saving Boards.' );
	}

	public function test_maybe_repair_rewrite_rules_flushes_when_rule_missing() {
		$this->set_permalink_structure( '/%postname%/' );
		$page_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );

		// Wipe persisted rules to simulate a missed flush after enabling pretty permalinks.
		update_option( 'rewrite_rules', array() );
		$this->assertFalse( Disqus_Boards::has_boards_rewrite_rule() );

		Disqus_Boards::maybe_repair_rewrite_rules();
		$this->assertTrue( Disqus_Boards::has_boards_rewrite_rule() );
	}

	public function test_unregister_rewrite_rules_removes_boards_rule_before_flush() {
		$this->set_permalink_structure( '/%postname%/' );
		$page_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );

		Disqus_Boards::flush_rewrite_rules();
		$this->assertTrue( Disqus_Boards::has_boards_rewrite_rule() );

		// Simulates deactivation: remove from $wp_rewrite then flush without re-registering.
		Disqus_Boards::unregister_rewrite_rules();
		flush_rewrite_rules( false );

		$this->assertFalse(
			Disqus_Boards::has_boards_rewrite_rule(),
			'Boards History Mode rules should not remain after deactivation flush.'
		);
	}

	public function test_slug_change_drops_previous_rewrite_rule() {
		$this->set_permalink_structure( '/%postname%/' );
		$page_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );
		Disqus_Boards::flush_rewrite_rules();
		$this->assertTrue( Disqus_Boards::has_boards_rewrite_rule() );

		// Simulate init having already registered the old slug, then a path change save.
		Disqus_Boards::register_rewrite_rules();
		$new_page_id = Disqus_Boards::ensure_page( 'community/boards', 'boards-example', 'boards', $page_id );
		$this->assertFalse( is_wp_error( $new_page_id ) );

		$rules = get_option( 'rewrite_rules' );
		$this->assertIsArray( $rules );
		$this->assertArrayNotHasKey( '^boards/.+?', $rules, 'Previous slug catch-all should be removed.' );
		$this->assertTrue( Disqus_Boards::has_boards_rewrite_rule(), 'New nested path rule should be present.' );
	}

	public function test_pretty_to_plain_removes_boards_rewrite_rule() {
		$this->set_permalink_structure( '/%postname%/' );
		$page_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );
		Disqus_Boards::flush_rewrite_rules();
		$this->assertTrue( Disqus_Boards::has_boards_rewrite_rule() );

		// Simulate Settings → Permalinks → Plain; init may still hold the old rule.
		Disqus_Boards::register_rewrite_rules();
		$this->set_permalink_structure( '' );
		Disqus_Boards::on_permalink_structure_changed();

		$this->assertFalse(
			Disqus_Boards::has_boards_rewrite_rule(),
			'History Mode rules should not remain after switching to plain permalinks.'
		);
	}

	public function test_maybe_repair_noop_when_nested_path_rule_present() {
		$this->set_permalink_structure( '/%postname%/' );
		$page_id = Disqus_Boards::ensure_page( 'community/boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );
		Disqus_Boards::flush_rewrite_rules();
		$this->assertTrue( Disqus_Boards::has_boards_rewrite_rule() );

		$before = get_option( 'rewrite_rules' );
		Disqus_Boards::maybe_repair_rewrite_rules();
		$this->assertSame( $before, get_option( 'rewrite_rules' ), 'Repair must not flush when nested rule already exists.' );
	}

	public function test_maybe_repair_flushes_when_rewrite_page_id_is_stale() {
		$this->set_permalink_structure( '/%postname%/' );
		$page_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );
		Disqus_Boards::flush_rewrite_rules();

		$pattern = '^boards/.+?';
		$rules   = get_option( 'rewrite_rules' );
		$this->assertIsArray( $rules );
		$this->assertArrayHasKey( $pattern, $rules );

		// Simulate a persisted catch-all still pointing at a deleted page.
		$rules[ $pattern ] = 'index.php?page_id=999999';
		update_option( 'rewrite_rules', $rules );
		$this->assertFalse( Disqus_Boards::has_boards_rewrite_rule() );

		Disqus_Boards::maybe_repair_rewrite_rules();
		$this->assertTrue( Disqus_Boards::has_boards_rewrite_rule() );
		$repaired = get_option( 'rewrite_rules' );
		$this->assertSame( 'index.php?page_id=' . $page_id, $repaired[ $pattern ] );
	}

	public function test_has_boards_rewrite_rule_rejects_page_id_prefix_match() {
		$this->set_permalink_structure( '/%postname%/' );
		$page_id = Disqus_Boards::ensure_page( 'boards', 'boards-example' );
		$this->assertFalse( is_wp_error( $page_id ) );
		Disqus_Boards::flush_rewrite_rules();

		$pattern = '^boards/.+?';
		$rules   = get_option( 'rewrite_rules' );
		$this->assertIsArray( $rules );

		// e.g. current page_id=10 must not match a stale page_id=100 rule.
		$rules[ $pattern ] = 'index.php?page_id=' . $page_id . '0';
		update_option( 'rewrite_rules', $rules );
		$this->assertFalse( Disqus_Boards::has_boards_rewrite_rule() );
	}

	public function test_probe_boards_js_requires_http_200_and_non_empty_body() {
		$filter = function( $preempt, $args, $url ) {
			$this->assertStringContainsString( 'ctang.disqus.com/boards.js', $url );
			return array(
				'headers'  => array(),
				'body'     => '',
				'response' => array(
					'code'    => 204,
					'message' => 'No Content',
				),
				'cookies'  => array(),
				'filename' => null,
			);
		};
		add_filter( 'pre_http_request', $filter, 10, 3 );
		$result_204 = Disqus_Boards::probe_boards_js( 'ctang' );
		$this->assertTrue( $result_204['checked'] );
		$this->assertFalse( $result_204['accessible'] );
		remove_filter( 'pre_http_request', $filter, 10 );

		$filter_ok = function( $preempt, $args, $url ) {
			return array(
				'headers'  => array(),
				'body'     => '(function(){ /* boards embed */ })();',
				'response' => array(
					'code'    => 200,
					'message' => 'OK',
				),
				'cookies'  => array(),
				'filename' => null,
			);
		};
		add_filter( 'pre_http_request', $filter_ok, 10, 3 );
		$result_ok = Disqus_Boards::probe_boards_js( 'boards-ok' );
		$this->assertTrue( $result_ok['checked'] );
		$this->assertTrue( $result_ok['accessible'] );
		remove_filter( 'pre_http_request', $filter_ok, 10 );

		$result_empty = Disqus_Boards::probe_boards_js( '' );
		$this->assertFalse( $result_empty['checked'] );
		$this->assertFalse( $result_empty['accessible'] );
	}

	public function test_probe_boards_js_transport_error_is_unchecked() {
		$filter = function() {
			return new WP_Error( 'http_request_failed', 'Connection timed out' );
		};
		add_filter( 'pre_http_request', $filter, 10, 3 );
		$result = Disqus_Boards::probe_boards_js( 'boards-timeout' );
		$this->assertFalse( $result['checked'] );
		$this->assertFalse( $result['accessible'] );
		remove_filter( 'pre_http_request', $filter, 10 );
	}

	public function test_probe_boards_status_includes_js_checked() {
		$filter = function( $preempt, $args, $url ) {
			if ( false !== strpos( $url, 'boards.js' ) ) {
				return new WP_Error( 'http_request_failed', 'Connection timed out' );
			}
			if ( false !== strpos( $url, 'boards.services.disqus.com' ) ) {
				return new WP_Error( 'http_request_failed', 'Connection timed out' );
			}
			return $preempt;
		};
		add_filter( 'pre_http_request', $filter, 10, 3 );
		$status = Disqus_Boards::probe_boards_status( 'boards-timeout' );
		$this->assertFalse( $status['jsChecked'] );
		$this->assertFalse( $status['accessible'] );
		$this->assertFalse( $status['corsChecked'] );
		remove_filter( 'pre_http_request', $filter, 10 );
	}

	public function test_rest_settings_binds_boards_page() {
		$admin_id = $this->factory->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );

		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init' );

		$request = new WP_REST_Request( 'POST', DISQUS_REST_NAMESPACE . '/settings' );
		$request->set_body_params(
			array(
				'disqus_boards_shortname' => 'boards-rest',
				'disqus_boards_url'       => '/boards/',
			)
		);

		$response = $wp_rest_server->dispatch( $request );
		$data     = $response->get_data();

		$this->assertEquals( 200, $response->get_status() );
		$this->assertEquals( 'boards-rest', $data['data']['disqus_boards_shortname'] );
		$this->assertEquals( 'boards', $data['data']['disqus_boards_url'] );
		$this->assertNotEmpty( $data['data']['disqus_boards_page_id'] );

		$page = get_post( (int) $data['data']['disqus_boards_page_id'] );
		$this->assertTrue( Disqus_Boards::content_has_shortcode( $page->post_content ) );
	}

	public function test_rest_settings_does_not_persist_boards_when_page_bind_fails() {
		$admin_id = $this->factory->user->create( array( 'role' => 'administrator' ) );
		wp_set_current_user( $admin_id );

		global $wp_rest_server;
		$wp_rest_server = new WP_REST_Server();
		do_action( 'rest_api_init' );

		// Force page creation to fail after shortname/URL would previously have been saved.
		add_filter( 'wp_insert_post_empty_content', '__return_true' );

		$request = new WP_REST_Request( 'POST', DISQUS_REST_NAMESPACE . '/settings' );
		$request->set_body_params(
			array(
				'disqus_boards_shortname' => 'boards-should-not-save',
				'disqus_boards_url'       => 'boards-fail-bind',
			)
		);

		$response = $wp_rest_server->dispatch( $request );
		remove_filter( 'wp_insert_post_empty_content', '__return_true' );

		$this->assertEquals( 400, $response->get_status() );
		$this->assertFalse( (bool) get_option( 'disqus_boards_shortname', false ) );
		$this->assertFalse( (bool) get_option( 'disqus_boards_url', false ) );
		$this->assertFalse( (bool) get_option( 'disqus_boards_page_id', false ) );
	}
}
