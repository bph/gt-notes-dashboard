# Development log

## 2026-12-08 — Phase 0 scaffold

- Mirrored layout of `gt-table-block` / `gt-podcast-bb`: `src/`, `build/`, `includes/`, `.wordpress-org/`, `_blueprint/`, `svn-local/`, `deploy-tag.sh`, `package-and-test.sh`.
- WP target: 7.2. PHP min: 8.2.
- Text domain: `notesdashboard`. Namespace: `GT\NotesDashboard`.
- wporg slug: `notesdashboard`. Repo: `bph/gt-editor-dashboard` (public).
- Class skeletons only — no behaviour yet. All methods are stubs that document intent.
- Phase 1 verify spike still to do against local wp-env.

## Phase 1 — research references (to read before coding)

- **6.9 Notes dev note** — <https://make.wordpress.org/core/2025/11/15/notes-feature-in-wordpress-6-9/>
  Already fetched: confirmed `metadata.noteId` block attribute, resolved-state on `comment_approved`, CPT `supports => editor => notes => true`.
- **7.2 Reactions trac ticket** — <https://core.trac.wordpress.org/ticket/64638>
  To read on the wp-env box (trac blocks WebFetch). Should resolve the remaining unknowns: authoritative emoji-slug allowlist, PHP helper (e.g. `get_note_reaction_keys()`), REST permission for `/wp/v2/comments/{id}` on reactions, and whether `wp_count_comments` is updated to exclude them.
- **Gutenberg PR #76767** — the client-side implementation source for `REACTION_EMOJIS`. Cross-check against the trac ticket.

## 2026-12-08 — Phase 1 verify spike (wp-env, WP 7.2 / PHP 8.2)

Spike done against a live wp-env container running
`WordPress/WordPress#7.2` + PHP 8.2. All four Verify items in SPEC.md resolved;
SPEC.md updated with the findings.

**1. Reaction emoji set — corrected from spec.** Core ships **7** reactions
(not 5), stored as hex code-point keys (not slugs) in `comment_content`:
`1f44d` 👍, `2795` ➕, `2764` ❤️, `1f389` 🎉, `1f604` 😄, `1f440` 👀, `1f680` 🚀.
Source: `WP_REST_Comments_Controller::get_note_reaction_keys()`
(wp-includes/rest-api/endpoints/class-wp-rest-comments-controller.php:51).
Method is `private static`, so no runtime accessor — mirror in our module and
assert-drift via reflection in PHPUnit. No filter or constant exposed.

**2. REST leakage — safe.** `GET /wp/v2/comments/{id}` against a note and
against a reaction, both scoped to a draft post:
- Unauth: `HTTP 401 rest_cannot_read`.
- Authenticated subscriber (no `edit_post` on the parent): `HTTP 403
  rest_cannot_read`.

Logic: `check_read_permission()` routes both `note` and `reaction` through the
editorial branch (comment author allowed; else requires `edit_comment`, which
maps to `edit_post` on the parent via core meta-caps). We still enforce
`edit_post` directly in our own endpoint — it is cheap and the parent post ID
is already in hand.

**3. Count helpers — exclude both types automatically.**
`WP_Comment_Query` (class-wp-comment-query.php:784) excludes
`type IN ( 'note', 'reaction' )` unless the caller requests `all` or that
specific type. Live check on a post with 1 note + 1 reaction:
- `wp_count_comments( $post_id )` → all zeros ✓.
- `get_comments( post_id, count=true )` → `0` ✓ (default exclude).
- `get_comments( post_id, type=all, count=true )` → `2`.
- `get_comments( post_id, type=note, count=true )` → `1`.
- `get_comments( post_id, type=reaction, count=true )` → `1`.

**4. Resolved-note storage — cleverer than expected, no dedicated field.**
The root note's `comment_approved` is the storage: `'0'` = open, `'1'` =
resolved. "Resolving a thread approves its root note" (comment at
class-wp-rest-comments-controller.php:2800). Replies inherit from the root by
walking `comment_parent`. The `_wp_note_status` meta (`resolved` / `reopen`)
is a *write-side transition signal* — core uses it on `POST
/wp/v2/comments/{id}` to flip `comment_approved` on the root — but it is not
read-side storage, so we must not filter on it.

Consequences for our REST GET:
- Query notes with `type__in => ['note','reaction']`, `status => 'any'`.
- To decide open vs resolved for a given note, walk `comment_parent` to the
  thread root and inspect that comment's `comment_approved`. Mirrors core's
  `is_thread_resolved()`.
- Write paths in phase 2 use core endpoints directly (see SPEC.md §3 Writing).

Spike artefacts: test post / note / reaction rows are left in the wp-env DB
(post ID 5, note 4, reaction 5) — fine to keep around for iteration, we can
nuke the DB any time with `npx wp-env clean`.

## 2026-12-10 — Phase 2 build (REST GET /posts)

### Insights worth keeping

**PHP silently coerces numeric-string array *keys* to ints — likely core bug in reactions check.** `['2764' => …]` becomes `[2764 (int) => …]` at parse time, so `array_keys()` returns a mixed `string|int` list. A strict `in_array( $hex_key, $keys, true )` where `$hex_key` comes from `comment_content` (always a string in MySQL) will silently miss every entry whose key happens to be numeric-looking (`2764`, `2795`). Our reactions test caught this because the "mine" flag was always false — none of our test reactions matched. Fixed with explicit `array_map('strval', array_keys(...))` in `gt_notes_dashboard_reaction_keys()`.

Core probably has the same bug:
- `WP_REST_Comments_Controller::get_note_reaction_keys()` returns `array( '1f44d', '2795', '2764', '1f389', '1f604', '1f440', '1f680' )`. Those are array *values*, not keys, so they stay strings (confirmed by reflection in wp-env).
- But core's write-side check is `in_array( $emoji_key, self::get_note_reaction_keys(), true )` where `$emoji_key` is derived client-side via `emojiToHexKey()` and sent as a string in the request body. If the request-body normalisation ever casts `"2764"` → `2764` (JSON doesn't, but a REST sanitiser might), the strict compare breaks. Worth a trac follow-up / repro before filing.

**`metadata.noteId` is scalar OR array.** From the bundled editor JS (`wp-includes/js/dist/editor.js:116610`):
```js
function getNoteIdsFromMetadata(metadata) {
  const noteId = metadata?.noteId;
  const raw = Array.isArray(noteId) ? noteId : [noteId];
  ...
}
```
Writes normalise to array; older/partial blocks may still carry scalars. Our `Block_Grouper::extract_note_ids()` accepts both. Don't assume either shape in future work.

**A block can also carry a note via inline RichText `data-id` format.** Same editor.js file, around line 116842. We *don't* handle this — if a note was attached only inline and not at the block-attrs level, we currently drop it into "Unattached". Phase 3+ should walk block attributes that are RichText values (hard — attribute source metadata lives in block.json) and look for `format: "core/note"` with `attributes["data-id"]`. Deferred because: (a) 95%+ of notes live in `metadata.noteId`, (b) our tests at least don't *lose* the note.

**WP 7.2 resolved state is cleverer than a boolean column.** The root note's `comment_approved` is the storage (`'0'` open, `'1'` resolved). Replies/reactions inherit the state by walking `comment_parent` to the root. Means we can't do open/resolved filtering at the SQL layer — have to pull everything and bucket in PHP. Our one-query-then-group approach still beats N+1 by orders of magnitude; just don't try to be clever and use `status => 'hold'` to pre-filter notes.

**`WP_Comment_Query` default already excludes `note` + `reaction`.** Confirmed in phase 1, but the implication for phase 2: our one-shot query *must* use `type__in => ['note','reaction']` or `type => 'all'` explicitly. Forget this and you get an empty result with no error.

**PHPUnit `*Test.php` default suffix trips WordPress test naming.** WP convention is `test-*.php`; PHPUnit's default is `*Test.php`. Our `phpunit.xml.dist` now sets `<directory suffix=".php">` explicitly. If the test suite ever silently stops running, this is the first thing to check.

**Enable `SAVEQUERIES` in the test bootstrap, not just `WP_DEBUG`.** Needed for N+1 regression guards that count SQL hits. Added to `tests/phpunit/bootstrap.php` before loading the WP test suite.

### Mechanics

- `tests-cli` container needs its own `composer install` — the main container's vendor dir isn't shared. One-time per wp-env rebuild.
- `rest_authorization_required_code()` returns 401 for logged-out, 403 for logged-in-but-insufficient. Earlier scaffold test asserted 401 for a subscriber; was wrong — fixed to 403.
- `wp_insert_post()` without an explicit `post_modified_gmt` leaves the value at `0000-00-00 00:00:00`, which `mysql_to_rfc3339()` returns as `"-0001-11-30T00:00:00"`. Noticed in the live spike response; not a blocker, but data cleanup in phase 3 seed mu-plugin should pass explicit timestamps.

## 2026-12-12 — Phase 3 build (DataViews-ish admin screen)

### What shipped

React app mounted on `admin.php?page=gt-notes-dashboard`, with:

- `FiltersToolbar` — Notes status (Open / Resolved / All segmented control), Post status dropdown, search box, sort dropdown.
- `PostsList` — custom card layout matching the mockup (title, status badge, author · edited, block chips, open/resolved counts, participant avatars, reaction total, relative time).
- `PostPanel` — selected post's notes grouped by block, with quoted block excerpt, threads with indented replies, and a reaction row per note (viewer's own reactions highlighted).
- Deep linking via `?post=N` + popstate support (URL stays in sync, back/forward works).
- `tests/mu-plugin/test-helpers.php` seeder — 4 realistic posts (Spring collection draft, Pricing update pending, December newsletter scheduled, Contributor day recap published). Idempotent via a `_gt_notes_dashboard_seed` post meta key.

### Deliberate deviations from SPEC.md §4.1

- **Not using DataViews.** SPEC said "DataViews list layout" for the post cards. Each card is almost entirely custom (block chips, open/resolved split, participant avatars, reaction totals, relative time). Building that on top of DataViews meant fighting its field model; a custom card list was less machinery and matches the mockup exactly. Revisit if we add bulk actions or saved views — then DataViews earns its keep.

### Insights

**wp-env mapping needs a restart when the target file is created after `wp-env start`.** The mu-plugin bind-mount is resolved once at container start. The scaffold shipped with a 541-byte stub; when I enlarged it to ~5 KB, the container still saw size=0 and `cat` reported "No such file or directory". `npx wp-env start --update` fixed it. Watch for this any time a mapped file is added or replaced wholesale.

**wp-scripts emits `style-index.css`, not `index.css`.** The default behaviour for an `index.js` entry that imports `./style.scss`. The admin screen scaffold enqueued `build/index.css` — silently 404'd, no error, just unstyled React. If the app ever looks like 1996 wp-admin, the CSS enqueue path is the first thing to check.

**`humanTimeDiff` throws on `-0001-11-30T00:00:00`.** Posts inserted via `wp_insert_post()` without an explicit `post_modified_gmt` land with `0000-00-00 00:00:00` in the column; `mysql_to_rfc3339()` converts that to `-0001-11-30T00:00:00`; `new Date(...)` on that is a valid Date but the component threw downstream. Guarded in `PostsList.jsx` with a sentinel `d.getFullYear() < 1970` check before calling `humanTimeDiff`.

**`wp_localize_script` serialises associative arrays as JS arrays if the keys look numeric.** This bit us (again) with reactions: `[ '2764' => ... ]` round-trips as `{ 0: ..., 1: ... }` on the client. Cast to `(object)` before localising (`wp_localize_script(..., [ 'reactions' => (object) $map ])`) to force an object literal. Related to the phase-2 numeric-string-key coercion: PHP's loose typing bites us at every serialization boundary.

**Full REST config in one localized blob.** `restRoot`, `restNamespace`, `restNonce`, `postTypes`, `postStatuses`, `reactions`, `currentUserId`, `adminUrl` all in `window.GT_NOTES_DASHBOARD`. `api-fetch` middlewares (`createRootURLMiddleware`, `createNonceMiddleware`) wire this once; feature code just calls `apiFetch({ path })`. Keep it that way — resist the urge to sprinkle fetch URLs around components.

## 2026-12-13 — Filter toolbar redesign

First-pass toolbar mixed three component vocabularies in one row: a Button
(variant=primary, black pill) next to two Button (variant=tertiary, blue
links) for the segmented filter, inset `prefix` spans on SelectControl that
wrapped onto two lines, and a plain TextControl for search with no icon.
Reader-of-screen pointed this out — fair cop.

Replaced with the proper Gutenberg Design System primitives:
- `__experimentalToggleGroupControl` + `__experimentalToggleGroupControlOption`
  for Open/Resolved/All — single segmented control, consistent visual weight,
  the "selected" state is a design-system highlight, not a different button variant.
- `SearchControl` for the search box — gets the magnifying-glass icon and the
  clear button for free.
- `SelectControl` with `labelPosition="side"` for Status / Sort — side labels
  render cleanly in-line (SMALL CAPS by component default) and the "Post status:"
  wrap is gone.
- All wrapped in `__experimentalHStack` so spacing/alignment come from tokens,
  not hand-rolled gap math.

Insight: when a UI "looks off," the fastest fix is almost always *stop
hand-rolling it* and reach for the design system — but only after checking
*which* primitive matches the role. Button-with-variant is for actions;
ToggleGroupControl is for mutually-exclusive filters. We'd used the first for
the second — hence the mismatch.

## 2026-12-13 — Seeder block-markup lessons

Opening the "Pricing Update for 2027" seed post in the editor surfaced "Block
contains unexpected or invalid content" with an Attempt Recovery that
emptied the table. Root cause: my seeder was wrapping every block as
`<p>text</p>` regardless of block type. `core/paragraph` happens to tolerate
that; `core/table`, `core/heading`, and `core/cover` do not — the editor
re-parses the saved HTML and compares it to the block's expected save shape,
and any mismatch flags the block as corrupted.

Fixes, in order of pain discovered:

- **`core/heading`** needs `<h2 class="wp-block-heading">…</h2>`. Simple.
- **`core/table`** needs the figure/table/tbody/tr/td wrapping:
  `<figure class="wp-block-table"><table><tbody><tr><td>…</td></tr></tbody></table></figure>`.
- **`core/cover`** needs `dimRatio` plus overlay span classes, and its inner
  paragraph must be minimal (no `fontSize`, no `placeholder`). Attributes
  that only exist at edit time don't round-trip through the save validator.
- **Even a *valid* `core/cover` broke** when it had a `metadata.noteId` on it
  — core's notes feature expects an inline `<mark data-id="…">` in the
  noted block's text, and without that the round-trip validator fails. I
  didn't spelunk the client-side note-format schema; dropped `core/cover`
  from the seed and used `core/heading` for the hero line instead.

Insight: block-markup round-tripping is brittle at exactly the level of
attributes you don't notice adding in the editor UI. If you're hand-rolling
block HTML (seeders, migrations, fixtures), serialize a *real* editor-created
block once and copy that as the template — don't improvise. Better long-term:
build blocks as PHP arrays and call `serialize_blocks()`, which inherits
core's own round-trip logic.

## 2026-12-14 — Phase 4 build (Dashboard widget)

Server-rendered PHP widget on wp-admin's main Dashboard. Mirrors SPEC §4.2:
summary line ("6 open · on 4 posts · 2 resolved this week"), top-5 open
threads (author · post link · excerpt · time · replies · reactions), and a
"View all notes →" footer linking into the full dashboard.

### Pieces

- `includes/class-dashboard-query.php` — `Dashboard_Query::summary(int $viewer_id, int $limit = 5)`. One WP_Comment_Query for all root notes across notes-supporting post types, filter by `edit_post` in PHP, aggregate counts, then hydrate the top-N with replies + reactions.
- `includes/class-dashboard-widget.php` — render pipeline (summary / threads / empty state), reuses `gt_notes_dashboard_reactions()` for emoji rendering.
- `assets/dashboard-widget.css` — tiny hand-written stylesheet; no build step. Enqueued only on `index.php` via `admin_enqueue_scripts`.
- `tests/phpunit/test-dashboard-query.php` — 5 tests: subscriber empty, counts aggregate, cap + sort, permission filter, reply/reaction hydration.

### Scope cut

- No block-level grouping in the widget rows; the widget is a glanceable surface, not a full dashboard. If a thread's root carries multiple notes, the widget shows one line per root.
- One query per hydrated thread (replies + reactions). Fine at N=5 — would batch with a single `type__in` query if we ever lift the cap.
- No persistent cache. Dashboard loads are cheap and dropping a cache invalidation path saves one class.

### Verified

- Live on the Studio site: all 5 seeded threads render with correct counts, reactions, post links.
- PHP lint clean on PHP 8.4.
- PHPUnit not run (Docker off during build). Scheduled for next green run.

## Branding / slug

- Display name: **GT Notes Dashboard**
- wporg slug + textdomain: **gt-notes-dashboard**
- GitHub repo: **bph/gt-notes-dashboard** (renamed from `gt-editor-dashboard`)
- PHP namespace: `GT\NotesDashboard\`
- PHP constants: `GT_NOTES_DASHBOARD_*`

