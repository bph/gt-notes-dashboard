<?php
/**
 * Smoke tests for the REST posts controller.
 *
 * Phase 2 expands to the full permission matrix and grouping behaviour.
 */

declare( strict_types=1 );

use GT\NotesDashboard\Rest_Posts_Controller;

class Test_Rest_Posts_Controller extends WP_UnitTestCase {

	public function test_route_is_registered(): void {
		do_action( 'rest_api_init' );
		$routes = rest_get_server()->get_routes();
		$this->assertArrayHasKey(
			'/' . Rest_Posts_Controller::NAMESPACE . Rest_Posts_Controller::ROUTE,
			$routes
		);
	}

	public function test_subscriber_is_forbidden(): void {
		do_action( 'rest_api_init' );
		$subscriber = $this->factory->user->create( [ 'role' => 'subscriber' ] );
		wp_set_current_user( $subscriber );

		$request  = new WP_REST_Request( 'GET', '/' . Rest_Posts_Controller::NAMESPACE . Rest_Posts_Controller::ROUTE );
		$response = rest_get_server()->dispatch( $request );

		$this->assertSame( 401, $response->get_status() );
	}

	public function test_editor_gets_empty_list_on_fresh_install(): void {
		do_action( 'rest_api_init' );
		$editor = $this->factory->user->create( [ 'role' => 'editor' ] );
		wp_set_current_user( $editor );

		$request  = new WP_REST_Request( 'GET', '/' . Rest_Posts_Controller::NAMESPACE . Rest_Posts_Controller::ROUTE );
		$response = rest_get_server()->dispatch( $request );

		$this->assertSame( 200, $response->get_status() );
		$this->assertSame( [], $response->get_data()['posts'] );
	}
}
