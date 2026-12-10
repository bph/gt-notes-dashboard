<?php
/**
 * Reaction map tests.
 *
 * - The authoritative source is WP_REST_Comments_Controller::get_note_reaction_keys(),
 *   which is private static. Phase 1 settled that we mirror the list in our
 *   own module. This test uses reflection to read the core list and fails if
 *   the two diverge in a future WP release — so we notice during upgrade, not
 *   after shipping a broken reaction row.
 */

declare( strict_types=1 );

use function GT\NotesDashboard\gt_notes_dashboard_reaction_keys;

class Test_Reactions_Drift extends WP_UnitTestCase {

	public function test_mirrors_core_reaction_keys(): void {
		$method = new ReflectionMethod( 'WP_REST_Comments_Controller', 'get_note_reaction_keys' );
		$method->setAccessible( true );
		$core_keys = $method->invoke( null );

		$this->assertSame(
			$core_keys,
			gt_notes_dashboard_reaction_keys(),
			'Our reaction key list has drifted from WP core — update includes/reactions.php.'
		);
	}
}
