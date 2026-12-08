<?php
/**
 * wp-admin dashboard widget: "Notes on your posts".
 *
 * Server-rendered PHP. Phase 4 fills in the real summary + recent threads.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Dashboard_Widget {

	public const WIDGET_ID = 'gt_notes_dashboard_recent';

	public static function register(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		wp_add_dashboard_widget(
			self::WIDGET_ID,
			__( 'Notes on your posts', 'gt-notes-dashboard' ),
			[ self::class, 'render' ]
		);
	}

	public static function render(): void {
		// TODO(phase-4):
		//   - Summary line: "N open notes on M posts · K resolved this week".
		//   - Up to 5 most recent open threads with author, post link, time,
		//     excerpt, reply count, reaction total.
		//   - Each post link deep-links to admin.php?page=notes-dashboard&post=ID.
		$view_all_url = admin_url( 'admin.php?page=' . Admin_Screen::MENU_SLUG );
		printf(
			'<p>%s</p><p><a href="%s">%s</a></p>',
			esc_html__( 'No open notes on posts you can edit.', 'gt-notes-dashboard' ),
			esc_url( $view_all_url ),
			esc_html__( 'View all notes', 'gt-notes-dashboard' )
		);
	}
}
