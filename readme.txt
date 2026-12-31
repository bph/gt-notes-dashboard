=== GT Notes Dashboard ===
Contributors: bph
Tags: notes, editorial, collaboration, block-editor, dashboard
Requires at least: 7.2
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.2.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One place in wp-admin to see every editorial note on posts you can edit, grouped by post and block, with replies and reactions.

== Description ==

GT Notes Dashboard surfaces the editorial notes feature introduced in WordPress 6.9 (and reactions added in 7.2) into a single admin screen. Editors see a post-first list of everything that still needs attention before publishing, with threaded replies and emoji reactions visible at a glance.

**What it does**

* A top-level **Notes** admin screen. Posts with open notes appear as cards, sorted by scheduled date. A right-hand panel shows the selected post's threads grouped by block, with the quoted block excerpt, replies, and reaction counts.
* Tabs for each post type that supports notes (Posts, Pages, and any CPT that opts in via `add_post_type_support`).
* **Act without leaving the dashboard:** toggle any of the seven emoji reactions, post a threaded reply, and resolve or reopen a note — each with an instant, optimistic update and an Undo for resolve.
* A **dashboard widget** with the most recent open threads and a deep link into the Notes screen.
* Public comments are never included.
* Permissions follow core: administrators and editors see all notes; authors and contributors see notes on posts they can edit; subscribers see none.

Writes use WordPress core's own comment endpoints, so capability checks, one-reaction-per-note, and resolved-thread guards behave exactly as they do in the editor.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install via the Plugins screen.
2. Activate through the **Plugins** menu.
3. Open **Notes** in the admin menu.

== Frequently Asked Questions ==

= Does this plugin store notes separately from core? =

No. Notes are standard WordPress comments with `comment_type = 'note'` (added in 6.9); reactions use `comment_type = 'reaction'` (added in 7.2). The plugin keeps no tables of its own: it reads these comments to build the dashboard, and when you reply, react, or resolve/reopen from the dashboard it writes to the same comments through WordPress core's own comment endpoints.

= The Notes screen is empty. How do I create a note? =

Notes are created in the block editor, not in this plugin. Open a post or page, select a block, and add an editorial note from the block toolbar (the core feature added in WordPress 6.9). Once a post has notes, it appears on the Notes dashboard. This plugin surfaces and lets you act on those notes; it does not add the note-authoring UI itself.

= Who can see what? =

Capability gating is per post: only users who can `edit_post` on a given post see notes on it. The dashboard screen itself requires `edit_posts`.

= Does it include public comments? =

No. Only comments of type `note` and `reaction`. Public comments never appear.

== Source code ==

Source, issue tracker, and development log: [github.com/bph/gt-notes-dashboard](https://github.com/bph/gt-notes-dashboard)

== Screenshots ==

1. The Notes screen: posts with notes on the left, the selected post's threads grouped by block on the right — with emoji reactions, threaded replies, and one-click Resolve/Reopen. Filter by open, resolved, or all.
2. The "Notes on your posts" dashboard widget: the most recent open threads with reaction counts and a deep link into the Notes screen.

== Changelog ==

= 0.2.0 =
* Posts list rebuilt on the WordPress DataViews component for sorting, filtering, and search.
* @-mention autocomplete in the note and reply composer, matching core's structured mention chips.
* Threads within a block now sort open-before-resolved, then by where their highlight appears in the block, then newest-first.
* Fully-resolved blocks sink below blocks with open threads.

= 0.1.0 =
* Initial release: post-first Notes screen, per-post-type tabs, block-grouped threads, and a dashboard widget.
* Reactions, threaded replies, and resolve/reopen directly from the dashboard, via core comment endpoints.
