<?php
/**
 * Groups note comments by the block they are anchored to.
 *
 * Block-to-note linkage lives on the block's `metadata.noteId` attribute,
 * which is either a scalar or an array of root-note comment IDs — core
 * normalises writes to an array but older/partial blocks may carry a scalar
 * (see Gutenberg's getNoteIdsFromMetadata helper in wp-includes/js/dist/editor.js).
 *
 * The grouper:
 *  - walks parse_blocks() output in document order (depth-first), collecting
 *    every block that advertises one or more noteIds,
 *  - splits the input comments by type and parent (root notes, replies,
 *    reactions),
 *  - emits one group per block that still exists on the post (even if its
 *    notes were resolved), in document order,
 *  - puts root notes whose block was deleted or whose noteId never matched
 *    into a trailing "Unattached" group.
 *
 * Reactions are flattened per note as { hex_key: { count, mine, users } } so
 * the UI can render the emoji row without a second fetch.
 */

declare( strict_types=1 );

namespace GT\NotesDashboard;

use WP_Block_Type_Registry;
use WP_Comment;
use WP_Post;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class Block_Grouper {

	/**
	 * Group this post's notes.
	 *
	 * @param WP_Post       $post
	 * @param WP_Comment[]  $comments Notes + replies + reactions for this post.
	 * @param string        $note_status 'open' | 'resolved' | 'all'
	 * @param int           $viewer_id   Current user ID — used to set each reaction's "mine" flag.
	 * @return array{
	 *     groups: array<int, array{
	 *         block_name: string,
	 *         block_label: string,
	 *         excerpt: string,
	 *         threads: array<int, array<string,mixed>>
	 *     }>,
	 *     counts: array{open:int, resolved:int, reactions:int},
	 *     participants: array<int, array{id:int, name:string, avatar:string}>,
	 *     last_activity_gmt: ?string
	 * }
	 */
	public static function group(
		WP_Post $post,
		array $comments,
		string $note_status = 'open',
		int $viewer_id = 0
	): array {
		$block_index = self::index_blocks( $post->post_content );

		// Map ids → comment for O(1) parent lookup during thread walks and
		// to avoid get_comment() round-trips.
		$by_id = [];
		foreach ( $comments as $c ) {
			$by_id[ (int) $c->comment_ID ] = $c;
		}

		// Partition comments.
		$roots     = [];          // comment_parent === 0, type note
		$replies   = [];          // parent_id => [ reply, ... ]
		$reactions = [];          // parent_id => [ reaction, ... ]
		foreach ( $comments as $c ) {
			$parent = (int) $c->comment_parent;
			if ( 'reaction' === $c->comment_type ) {
				$reactions[ $parent ][] = $c;
				continue;
			}
			// Everything else in this set is a note (type__in in the query).
			if ( 0 === $parent ) {
				$roots[] = $c;
			} else {
				$replies[ $parent ][] = $c;
			}
		}

		// Compute resolved state per root and apply the status filter.
		$counts = [
			'open'      => 0,
			'resolved'  => 0,
			'reactions' => 0,
		];

		$participants      = [];
		$last_activity_gmt = null;

		/** @var array<string, array<int, WP_Comment>> $roots_by_group */
		$roots_by_group  = [];   // group_key => list of root notes in order
		$unattached_keys = '__unattached__';

		foreach ( $roots as $root ) {
			$is_resolved = '1' === $root->comment_approved;
			if ( $is_resolved ) {
				++$counts['resolved'];
			} else {
				++$counts['open'];
			}
			if ( 'open' === $note_status && $is_resolved ) {
				continue;
			}
			if ( 'resolved' === $note_status && ! $is_resolved ) {
				continue;
			}

			$root_id = (int) $root->comment_ID;
			$block   = self::find_block_for_note( $root_id, $block_index );
			$key     = null === $block ? $unattached_keys : (string) $block['position'];
			$roots_by_group[ $key ][] = $root;
		}

		// Build groups in document order, with Unattached last.
		$groups = [];
		foreach ( $block_index as $block_entry ) {
			$key = (string) $block_entry['position'];
			if ( empty( $roots_by_group[ $key ] ) ) {
				continue;
			}
			$groups[] = self::build_group(
				$block_entry,
				$roots_by_group[ $key ],
				$replies,
				$reactions,
				$by_id,
				$viewer_id,
				$counts,
				$participants,
				$last_activity_gmt
			);
		}

		if ( ! empty( $roots_by_group[ $unattached_keys ] ) ) {
			$groups[] = self::build_group(
				[
					'block_name'  => '',
					'block_label' => __( 'Unattached', 'gt-notes-dashboard' ),
					'excerpt'     => '',
				],
				$roots_by_group[ $unattached_keys ],
				$replies,
				$reactions,
				$by_id,
				$viewer_id,
				$counts,
				$participants,
				$last_activity_gmt
			);
		}

		return [
			'groups'            => $groups,
			'counts'            => $counts,
			'participants'      => array_values( $participants ),
			'last_activity_gmt' => $last_activity_gmt,
		];
	}

	/**
	 * Walk parse_blocks() depth-first and collect every block carrying noteIds.
	 *
	 * @return array<int, array{block_name:string, block_label:string, excerpt:string, note_ids:int[], position:int}>
	 */
	private static function index_blocks( string $post_content ): array {
		if ( '' === trim( $post_content ) ) {
			return [];
		}
		$position = 0;
		$index    = [];
		self::walk_blocks( parse_blocks( $post_content ), $index, $position );
		return $index;
	}

	/**
	 * @param array<int, array<string,mixed>>                                                                $blocks
	 * @param array<int, array{block_name:string, block_label:string, excerpt:string, note_ids:int[], position:int}> $index
	 * @param int                                                                                             $position
	 */
	private static function walk_blocks( array $blocks, array &$index, int &$position ): void {
		foreach ( $blocks as $block ) {
			$name = isset( $block['blockName'] ) && is_string( $block['blockName'] ) ? $block['blockName'] : '';
			if ( '' !== $name ) {
				$metadata = $block['attrs']['metadata'] ?? null;
				$note_ids = self::extract_note_ids( $metadata );
				if ( ! empty( $note_ids ) ) {
					$index[] = [
						'block_name'  => $name,
						'block_label' => self::label_for_block( $name ),
						'excerpt'     => self::excerpt_for_block( $block ),
						'note_ids'    => $note_ids,
						'position'    => $position,
					];
					++$position;
				}
			}
			if ( ! empty( $block['innerBlocks'] ) && is_array( $block['innerBlocks'] ) ) {
				self::walk_blocks( $block['innerBlocks'], $index, $position );
			}
		}
	}

	/**
	 * `metadata.noteId` may be a scalar or an array (per Gutenberg
	 * getNoteIdsFromMetadata). Normalise to a list of positive ints.
	 *
	 * @param mixed $metadata
	 * @return int[]
	 */
	private static function extract_note_ids( $metadata ): array {
		if ( ! is_array( $metadata ) || ! isset( $metadata['noteId'] ) ) {
			return [];
		}
		$raw = $metadata['noteId'];
		if ( ! is_array( $raw ) ) {
			$raw = [ $raw ];
		}
		$out = [];
		foreach ( $raw as $value ) {
			$id = (int) $value;
			if ( $id > 0 ) {
				$out[] = $id;
			}
		}
		return $out;
	}

	/**
	 * @param array<int, array{block_name:string, block_label:string, excerpt:string, note_ids:int[], position:int}> $index
	 * @return array{block_name:string, block_label:string, excerpt:string, note_ids:int[], position:int}|null
	 */
	private static function find_block_for_note( int $note_id, array $index ): ?array {
		foreach ( $index as $entry ) {
			if ( in_array( $note_id, $entry['note_ids'], true ) ) {
				return $entry;
			}
		}
		return null;
	}

	private static function label_for_block( string $block_name ): string {
		$registry = WP_Block_Type_Registry::get_instance();
		$type     = $registry->get_registered( $block_name );
		if ( $type && ! empty( $type->title ) ) {
			return (string) $type->title;
		}
		// Fall back to the short name (e.g. "paragraph" from "core/paragraph").
		$short = substr( $block_name, (int) strrpos( $block_name, '/' ) + 1 );
		return ucfirst( str_replace( [ '-', '_' ], ' ', $short ) );
	}

	/**
	 * @param array<string,mixed> $block
	 */
	private static function excerpt_for_block( array $block ): string {
		$inner = isset( $block['innerHTML'] ) && is_string( $block['innerHTML'] ) ? $block['innerHTML'] : '';
		$text  = wp_strip_all_tags( $inner );
		$text  = trim( preg_replace( '/\s+/', ' ', $text ) ?? '' );
		if ( '' === $text ) {
			return '';
		}
		return wp_html_excerpt( $text, 140, '…' );
	}

	/**
	 * @param array{block_name:string, block_label:string, excerpt:string} $block
	 * @param WP_Comment[]                                                 $roots
	 * @param array<int, WP_Comment[]>                                     $replies   parent_id => replies
	 * @param array<int, WP_Comment[]>                                     $reactions parent_id => reactions
	 * @param array<int, WP_Comment>                                       $by_id
	 * @param int                                                          $viewer_id
	 * @param array{open:int,resolved:int,reactions:int}                   $counts
	 * @param array<int, array{id:int,name:string,avatar:string}>          $participants
	 * @param ?string                                                      $last_activity_gmt
	 * @return array{block_name:string, block_label:string, excerpt:string, threads:array<int, array<string,mixed>>}
	 */
	private static function build_group(
		array $block,
		array $roots,
		array $replies,
		array $reactions,
		array $by_id,
		int $viewer_id,
		array &$counts,
		array &$participants,
		?string &$last_activity_gmt
	): array {
		$threads = [];
		foreach ( $roots as $root ) {
			$thread = self::build_thread(
				$root,
				$replies,
				$reactions,
				$by_id,
				$viewer_id,
				$counts,
				$participants,
				$last_activity_gmt
			);
			$threads[] = $thread;
		}
		return [
			'block_name'  => $block['block_name'],
			'block_label' => $block['block_label'],
			'excerpt'     => $block['excerpt'],
			'threads'     => $threads,
		];
	}

	/**
	 * @param WP_Comment                                                  $root
	 * @param array<int, WP_Comment[]>                                    $replies
	 * @param array<int, WP_Comment[]>                                    $reactions
	 * @param array<int, WP_Comment>                                      $by_id
	 * @param int                                                         $viewer_id
	 * @param array{open:int,resolved:int,reactions:int}                  $counts
	 * @param array<int, array{id:int,name:string,avatar:string}>         $participants
	 * @param ?string                                                     $last_activity_gmt
	 * @return array<string,mixed>
	 */
	private static function build_thread(
		WP_Comment $root,
		array $replies,
		array $reactions,
		array $by_id,
		int $viewer_id,
		array &$counts,
		array &$participants,
		?string &$last_activity_gmt
	): array {
		$root_id       = (int) $root->comment_ID;
		$thread_status = '1' === $root->comment_approved ? 'resolved' : 'open';

		$built_replies = [];
		foreach ( $replies[ $root_id ] ?? [] as $reply ) {
			$built_replies[] = self::prepare_note(
				$reply,
				$reactions[ (int) $reply->comment_ID ] ?? [],
				$viewer_id,
				$counts,
				$participants,
				$last_activity_gmt
			);
		}

		$thread                  = self::prepare_note(
			$root,
			$reactions[ $root_id ] ?? [],
			$viewer_id,
			$counts,
			$participants,
			$last_activity_gmt
		);
		$thread['status']        = $thread_status;
		$thread['replies']       = $built_replies;

		return $thread;
	}

	/**
	 * @param WP_Comment                                              $note
	 * @param WP_Comment[]                                            $note_reactions
	 * @param int                                                     $viewer_id
	 * @param array{open:int,resolved:int,reactions:int}              $counts
	 * @param array<int, array{id:int,name:string,avatar:string}>     $participants
	 * @param ?string                                                 $last_activity_gmt
	 * @return array<string,mixed>
	 */
	private static function prepare_note(
		WP_Comment $note,
		array $note_reactions,
		int $viewer_id,
		array &$counts,
		array &$participants,
		?string &$last_activity_gmt
	): array {
		$author_id = (int) $note->user_id;
		$author    = self::author_info( $author_id );
		if ( $author_id > 0 && ! isset( $participants[ $author_id ] ) ) {
			$participants[ $author_id ] = $author;
		}
		if ( null === $last_activity_gmt || $note->comment_date_gmt > $last_activity_gmt ) {
			$last_activity_gmt = $note->comment_date_gmt;
		}

		return [
			'id'        => (int) $note->comment_ID,
			'author'    => $author,
			'date_gmt'  => mysql_to_rfc3339( $note->comment_date_gmt ),
			'content'   => (string) $note->comment_content,
			'reactions' => self::summarise_reactions(
				$note_reactions,
				$viewer_id,
				$counts,
				$participants,
				$last_activity_gmt
			),
		];
	}

	/**
	 * Flatten a note's reactions into { hex_key: { count, mine, users } }.
	 *
	 * Only approved reactions are counted — core enforces comment_approved='1'
	 * on insert, but we belt-and-brace here. Keys outside the authoritative
	 * set are ignored, which matches the client-side allow-list.
	 *
	 * @param WP_Comment[]                                         $reactions
	 * @param int                                                  $viewer_id
	 * @param array{open:int,resolved:int,reactions:int}           $counts
	 * @param array<int, array{id:int,name:string,avatar:string}>  $participants
	 * @param ?string                                              $last_activity_gmt
	 * @return array<string, array{count:int, mine:bool, users:array<int, array{id:int,name:string,avatar:string}>}>
	 */
	private static function summarise_reactions(
		array $reactions,
		int $viewer_id,
		array &$counts,
		array &$participants,
		?string &$last_activity_gmt
	): array {
		$allowed = gt_notes_dashboard_reaction_keys();
		$out     = [];
		foreach ( $reactions as $r ) {
			if ( '1' !== $r->comment_approved ) {
				continue;
			}
			$key = (string) $r->comment_content;
			if ( ! in_array( $key, $allowed, true ) ) {
				continue;
			}
			$user_id = (int) $r->user_id;
			$user    = self::author_info( $user_id );

			if ( ! isset( $out[ $key ] ) ) {
				$out[ $key ] = [
					'count' => 0,
					'mine'  => false,
					'users' => [],
				];
			}
			++$out[ $key ]['count'];
			++$counts['reactions'];
			if ( $user_id > 0 && $user_id === $viewer_id ) {
				$out[ $key ]['mine'] = true;
			}
			if ( $user_id > 0 ) {
				$out[ $key ]['users'][ $user_id ] = $user;
				if ( ! isset( $participants[ $user_id ] ) ) {
					$participants[ $user_id ] = $user;
				}
			}
			if ( null === $last_activity_gmt || $r->comment_date_gmt > $last_activity_gmt ) {
				$last_activity_gmt = $r->comment_date_gmt;
			}
		}

		// Drop user_id keys; the UI only needs the list.
		foreach ( $out as $key => $data ) {
			$out[ $key ]['users'] = array_values( $data['users'] );
		}
		return $out;
	}

	/**
	 * @return array{id:int, name:string, avatar:string}
	 */
	private static function author_info( int $user_id ): array {
		if ( $user_id <= 0 ) {
			return [
				'id'     => 0,
				'name'   => __( '(unknown)', 'gt-notes-dashboard' ),
				'avatar' => '',
			];
		}
		$user   = get_userdata( $user_id );
		$name   = $user ? (string) $user->display_name : '';
		$avatar = get_avatar_url( $user_id, [ 'size' => 48 ] );
		return [
			'id'     => $user_id,
			'name'   => '' !== $name ? $name : (string) $user_id,
			'avatar' => $avatar ? (string) $avatar : '',
		];
	}
}
