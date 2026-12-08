<?php
/**
 * wp-env mu-plugin that seeds a couple of example posts with notes + reactions.
 *
 * Mounted via .wp-env.json. Phase 1 fleshes this out with realistic data so
 * the admin screen and dashboard widget have something to render.
 */

declare( strict_types=1 );

add_action(
	'admin_init',
	static function (): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		if ( ! isset( $_GET['gt_notes_dashboard_seed'] ) ) {
			return;
		}
		// TODO(phase-1): create posts, insert note comments, insert reactions.
	}
);
