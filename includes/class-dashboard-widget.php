<?php
/**
 * wp-admin Dashboard widget: "Notes on your posts".
 *
 * Server-rendered PHP — no React. Called once per Dashboard view, limited to
 * five threads, so we take the pragmatic one-query-per-thread shape in
 * Dashboard_Query. Scoped CSS is enqueued only on the Dashboard screen.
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
			self::render( ... )
		);
	}

	public static function enqueue_assets( string $hook ): void {
		if ( 'index.php' !== $hook ) {
			return;
		}
		wp_enqueue_style(
			'gt-notes-dashboard-widget',
			GT_NOTES_DASHBOARD_PLUGIN_URL . 'assets/dashboard-widget.css',
			[],
			GT_NOTES_DASHBOARD_VERSION
		);
	}

	public static function render(): void {
		$data   = Dashboard_Query::summary( get_current_user_id() );
		$counts = $data['counts'];

		$view_all_url = admin_url( 'admin.php?page=' . Admin_Screen::MENU_SLUG );

		if ( 0 === $counts['open_notes'] ) {
			self::render_empty( $counts, $view_all_url );
			return;
		}

		self::render_summary( $counts );
		self::render_threads( $data['threads'] );

		printf(
			'<p class="gt-notes-widget__footer"><a href="%s">%s &rarr;</a></p>',
			esc_url( $view_all_url ),
			esc_html__( 'View all notes', 'gt-notes-dashboard' )
		);
	}

	/**
	 * @param array{open_notes:int, posts_with_open:int, resolved_this_week:int} $counts
	 */
	private static function render_empty( array $counts, string $view_all_url ): void {
		printf(
			'<p>%s</p>',
			esc_html__( 'No open notes on posts you can edit.', 'gt-notes-dashboard' )
		);
		if ( $counts['resolved_this_week'] > 0 ) {
			printf(
				'<p class="gt-notes-widget__summary">%s</p>',
				esc_html(
					sprintf(
						/* translators: %d: number of resolved notes */
						_n(
							'%d resolved this week.',
							'%d resolved this week.',
							$counts['resolved_this_week'],
							'gt-notes-dashboard'
						),
						$counts['resolved_this_week']
					)
				)
			);
		}
		printf(
			'<p class="gt-notes-widget__footer"><a href="%s">%s &rarr;</a></p>',
			esc_url( $view_all_url ),
			esc_html__( 'View all notes', 'gt-notes-dashboard' )
		);
	}

	/**
	 * @param array{open_notes:int, posts_with_open:int, resolved_this_week:int} $counts
	 */
	private static function render_summary( array $counts ): void {
		$open  = sprintf(
			/* translators: %d: number of open notes */
			_n( '%d open note', '%d open notes', $counts['open_notes'], 'gt-notes-dashboard' ),
			$counts['open_notes']
		);
		$posts = sprintf(
			/* translators: %d: number of posts */
			_n( 'on %d post', 'on %d posts', $counts['posts_with_open'], 'gt-notes-dashboard' ),
			$counts['posts_with_open']
		);

		$parts = [ $open, $posts ];
		if ( $counts['resolved_this_week'] > 0 ) {
			$parts[] = sprintf(
				/* translators: %d: number of notes resolved this week */
				_n(
					'%d resolved this week',
					'%d resolved this week',
					$counts['resolved_this_week'],
					'gt-notes-dashboard'
				),
				$counts['resolved_this_week']
			);
		}

		printf(
			'<p class="gt-notes-widget__summary">%s</p>',
			esc_html( implode( ' · ', $parts ) )
		);
	}

	/**
	 * @param array<int, array{note: \WP_Comment, post_id: int, post_title: string, reply_count: int, reactions: array<string,int>}> $threads
	 */
	private static function render_threads( array $threads ): void {
		if ( empty( $threads ) ) {
			return;
		}

		$reactions_map = gt_notes_dashboard_reactions();
		echo '<ul class="gt-notes-widget__list">';
		foreach ( $threads as $t ) {
			$note       = $t['note'];
			$author_id  = (int) $note->user_id;
			$author     = $author_id > 0 ? get_userdata( $author_id ) : null;
			$name       = $author ? (string) $author->display_name : ( $note->comment_author ?: __( '(unknown)', 'gt-notes-dashboard' ) );
			$post_link  = add_query_arg(
				[
					'page' => Admin_Screen::MENU_SLUG,
					'post' => $t['post_id'],
				],
				admin_url( 'admin.php' )
			);
			$time       = human_time_diff(
				(int) strtotime( (string) $note->comment_date_gmt ),
				(int) current_time( 'timestamp', true )
			);
			$excerpt    = wp_html_excerpt( wp_strip_all_tags( (string) $note->comment_content ), 120, '…' );

			echo '<li class="gt-notes-widget__item">';

			printf(
				'<div class="gt-notes-widget__meta"><strong>%s</strong> &middot; <a href="%s">%s</a></div>',
				esc_html( $name ),
				esc_url( $post_link ),
				esc_html( $t['post_title'] ?: __( '(no title)', 'gt-notes-dashboard' ) )
			);

			printf(
				'<div class="gt-notes-widget__excerpt">%s</div>',
				esc_html( $excerpt )
			);

			$footer_parts = [
				sprintf(
					/* translators: %s: relative time like "12 minutes" */
					esc_html__( '%s ago', 'gt-notes-dashboard' ),
					esc_html( $time )
				),
			];
			if ( $t['reply_count'] > 0 ) {
				$footer_parts[] = esc_html(
					sprintf(
						/* translators: %d: number of replies */
						_n( '%d reply', '%d replies', $t['reply_count'], 'gt-notes-dashboard' ),
						$t['reply_count']
					)
				);
			}

			$reaction_html = self::render_reactions_inline( $t['reactions'], $reactions_map );
			if ( '' !== $reaction_html ) {
				$footer_parts[] = $reaction_html;
			}

			printf(
				'<div class="gt-notes-widget__footer-row">%s</div>',
				implode( ' <span class="gt-notes-widget__sep">·</span> ', $footer_parts )
			);

			echo '</li>';
		}
		echo '</ul>';
	}

	/**
	 * @param array<string,int>                                       $reactions
	 * @param array<string, array{char:string,label:string}>          $map
	 */
	private static function render_reactions_inline( array $reactions, array $map ): string {
		$pieces = [];
		foreach ( $map as $key => $entry ) {
			$count = $reactions[ $key ] ?? 0;
			if ( $count === 0 ) {
				continue;
			}
			$pieces[] = sprintf(
				'<span class="gt-notes-widget__reaction" aria-label="%s">%s %d</span>',
				esc_attr( sprintf( '%s %d', $entry['label'], $count ) ),
				esc_html( $entry['char'] ),
				$count
			);
		}
		return implode( ' ', $pieces );
	}
}
