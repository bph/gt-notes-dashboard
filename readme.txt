=== Editor Notes Dashboard ===
Contributors: bph
Tags: notes, editorial, collaboration, block-editor, dashboard
Requires at least: 7.2
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 0.1.0
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

One place in wp-admin to see every editorial note on posts you can edit, grouped by post and block, with replies and reactions.

== Description ==

Editor Notes Dashboard surfaces the editorial notes feature introduced in WordPress 6.9 (and reactions added in 7.2) into a single admin screen. Editors see a post-first list of everything that still needs attention before publishing, with threaded replies and emoji reactions visible at a glance.

**What it does**

* A top-level **Notes** admin screen. Posts with open notes appear as cards, sorted by scheduled date. A right-hand panel shows the selected post's threads grouped by block, with the quoted block excerpt, replies, and reaction counts.
* Tabs for each post type that supports notes (Posts, Pages, and any CPT that opts in via `add_post_type_support`).
* A **dashboard widget** with the most recent open threads and a deep link into the Notes screen.
* Public comments are never included.
* Permissions follow core: administrators and editors see all notes; authors and contributors see notes on posts they can edit; subscribers see none.

**What it does not do (yet)**

v0.1 is read-only. Reacting, replying, and marking resolved happen in the editor. Write actions from the dashboard are planned for v0.2.

== Installation ==

1. Upload the plugin folder to `/wp-content/plugins/` or install via the Plugins screen.
2. Activate through the **Plugins** menu.
3. Open **Notes** in the admin menu.

== Frequently Asked Questions ==

= Does this plugin store notes separately from core? =

No. Notes are standard WordPress comments with `comment_type = 'note'` (added in 6.9); reactions use `comment_type = 'reaction'` (added in 7.2). The plugin only reads and displays them.

= Who can see what? =

Capability gating is per post: only users who can `edit_post` on a given post see notes on it. The dashboard screen itself requires `edit_posts`.

= Does it include public comments? =

No. Only comments of type `note` and `reaction`. Public comments never appear.

== Source code ==

Source, issue tracker, and development log: https://github.com/bph/gt-editor-dashboard

== Changelog ==

= 0.1.0 =
* Initial scaffold. Read-only Notes screen and dashboard widget.
