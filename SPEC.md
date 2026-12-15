# Notes Dashboard — product & technical spec

Status: design agreed, ready for planning. Decisions made so far are marked
**Decided**; things to confirm against WordPress 7.2 source are marked **Verify**.

## 1. Goal

Editors get one place in wp-admin to see every editorial note on posts they can
edit, with threaded replies and emoji reactions, organised **by post**, so they
can see at a glance what stands between a post and publishing. Public comments
are never included.

## 2. Data model (WordPress core)

| Thing | Storage | Notes |
|---|---|---|
| Note | comment, `comment_type = 'note'` | Since 6.9. `WP_Comment_Query` excludes it unless `type` is `note` or `all`. Excluded from comment counts and the Comments list table. |
| Reply to a note | `note` with `comment_parent` = parent note ID | Threaded. |
| Reaction | comment, `comment_type = 'reaction'` | WordPress 7.2 (Gutenberg PR #76767). `comment_parent` = note ID, `comment_content` = emoji slug, `user_id` = reacting user. |
| Note ↔ block link | Block `metadata.noteId` attribute (6.9 dev note confirmed). | Parse blocks to group notes by block and render the block excerpt. |
| Open / resolved | **No dedicated field.** The root note's `comment_approved` is `'0'` for open and `'1'` for resolved — resolving the thread approves the root. Replies inherit through walking `comment_parent` to the root. See `WP_REST_Comments_Controller::is_thread_resolved()`. | For our query, use `status => 'hold'` for open and `'approve'` for resolved on the *root notes*, then fetch replies + reactions per thread. A `_wp_note_status` comment meta (`resolved` / `reopen`) exists as a transition signal on the edit endpoint; it is **not** how resolved state is stored, so don't filter on it. |

**Decided: fixed reaction set**, 7 emoji. Core stores each reaction as its
**hex code-point key** in `comment_content` (not a slug). Keys → characters:
`1f44d` 👍, `2795` ➕, `2764` ❤️, `1f389` 🎉, `1f604` 😄, `1f440` 👀, `1f680` 🚀.
Source of truth: `WP_REST_Comments_Controller::get_note_reaction_keys()` in
`wp-includes/rest-api/endpoints/class-wp-rest-comments-controller.php`.
That method is `private static`, so we cannot call it — mirror the list in our
own module and add a PHPUnit assertion that compares our copy against the core
file (via reflection) so drift fails loudly in CI.

Confirmed in core 7.2 (via source reading + live wp-env 7.2):
- `WP_Comment_Query` excludes `note` and `reaction` unless `type` is `all` or
  that specific type is requested (class-wp-comment-query.php:784–786).
- `wp_count_comments( $post_id )` returns zeros for a post whose only comments
  are a note + reaction — the exclusion propagates through `get_comment_count`
  → `get_comments` → `WP_Comment_Query`.
- `/wp/v2/comments/{id}` for a note or a reaction returns **401** unauth and
  **403** for an authenticated subscriber (no `edit_post` on the parent).
  `check_read_permission()` routes both types through the editorial path:
  comment author is allowed; otherwise `edit_comment` is required, which maps
  to `edit_post` on the parent via core meta-caps. Our own endpoint will still
  enforce `edit_post` directly — belt and braces, and it saves a meta-cap round
  trip when we already have the post ID.

## 3. REST API

Namespace `notes-dashboard/v1`.

### `GET /posts`
Posts that have notes, each with its notes nested and grouped by block.

Query args: `note_status` (`open` default | `resolved` | `all`),
`post_status` (any registered status, default any), `author`, `search`,
`orderby` (`activity` default | `scheduled`), `page`, `per_page`.

Response item (shape, not final):
```json
{
  "id": 123,
  "title": "Spring Collection Launch",
  "status": "draft",
  "scheduled": null,
  "author": { "id": 4, "name": "Maya Chen", "avatar": "…" },
  "modified_gmt": "…",
  "edit_link": "…",
  "preview_link": "…",
  "counts": { "open": 2, "resolved": 1, "reactions": 4 },
  "participants": [ { "id": 4, "name": "…", "avatar": "…" } ],
  "last_activity_gmt": "…",
  "groups": [
    {
      "block_name": "core/cover",
      "block_label": "Cover",
      "excerpt": "Spring is here: meet the new collection.",
      "threads": [
        {
          "id": 991, "status": "open",
          "author": { … }, "date_gmt": "…", "content": "…",
          "reactions": { "heart": { "count": 2, "mine": false, "users": [ … ] } },
          "replies": [ { "id": 992, … , "reactions": { … } } ]
        }
      ]
    }
  ]
}
```

Rules:
- Only posts where `current_user_can( 'edit_post', $id )`. Route permission:
  `edit_posts`.
- Only post types that support notes.
- Groups in document order (parse blocks, match note IDs). Notes whose block
  was deleted go into an "Unattached" group at the end.
- Avoid N+1: one `WP_Comment_Query` with `type__in => [ 'note', 'reaction' ]`,
  `status => 'any'` (notes use `0`/`1` for open/resolved; reactions are always
  `1`), `post__in`, then group in PHP. Cache per request.
- `note_status` filter is applied after the query by walking each note to its
  thread root and checking the root's `comment_approved` — matches core's
  `is_thread_resolved()` logic.

### Writing (phase 2)
Toggling a reaction, replying and resolving from the dashboard. Core's
`/wp/v2/comments` endpoint supports all three in 7.2:
- **React** — `POST /wp/v2/comments` with `type=reaction`, `parent=<note id>`,
  `post=<post id>`, `content=<hex key>`. Core enforces one reaction per user
  per note, attachment-to-same-post, blocks on trashed/spam/resolved notes.
- **Unreact** — `DELETE /wp/v2/comments/{id}` on the user's own reaction.
- **Reply** — `POST /wp/v2/comments` with `type=note`, `parent=<root id>`.
- **Resolve / reopen** — `POST /wp/v2/comments/{id}` with `status = approved`
  (resolve) or `status = hold` (reopen) on the **root note**. Core's comments
  controller maps the `status` param onto `comment_approved` via
  `wp_set_comment_status()` (see `handle_status_param()`). The
  `_wp_note_status` meta is only a transition signal/audit field — core does
  **not** flip `comment_approved` from it, so don't rely on writing the meta.

Use the core endpoints. No custom write routes.

## 4. Screens

### 4.1 Notes screen (main) — **Decided: "posts first" layout**
Mockup: `docs/mockups/Notes-screen.dc.html`.

- Admin menu item "Notes" (placement open: top level vs under Posts).
- Header: title, one-line summary ("4 posts with open notes. Public comments
  are not shown.").
- Toolbar filters: **Notes: Open** (default) / Resolved / All, Post status,
  Author; search; sort (Latest activity default).
- Middle: **post cards** (DataViews list layout), one per post: title, post
  status badge (Draft, Pending review, Scheduled · date, Published), author ·
  last edited, chips for blocks with notes, open count, resolved count,
  participant avatars, total reactions, last activity. Selected card is
  highlighted.
- Right panel for the selected post: title + status, **Open in editor**,
  **Preview**; notes grouped by block with a quoted block excerpt; threads
  with indented replies; each message shows the five reaction toggles (count
  + whether I reacted); resolved notes hidden behind "Show N resolved notes".
- Deep link: `admin.php?page=notes-dashboard&post=123` selects a post.

### 4.2 Dashboard widget — **Decided**
Mockup: `docs/mockups/Dashboard-widget.dc.html`.

- "Notes on your posts": summary ("6 open notes on 4 posts · 2 resolved this
  week"), the 4–5 most recent open threads (author, post link, time, text,
  reply count, reactions), "View all notes" link.
- Post links deep-link into the Notes screen with that post selected.
- Server-rendered PHP is fine; no React needed.

## 5. Open questions / edge cases to design during planning

1. Card for a post with only resolved notes (visible under Resolved/All).
2. Post with many notes: collapse all but the latest thread per block?
3. Empty state when there are no open notes.
4. Default sort: latest activity vs scheduled soonest.
5. Narrow screens: cards and panel stack; panel becomes a drawer?
6. Menu placement and capability for the screen (`edit_posts`?).
7. Phase 2 writes (react, reply, resolve) from the dashboard, or read-only v1?

## 6. Suggested phases

### v1 — shipping the dashboard

1. ✅ Scaffold plugin, wp-env on 7.2, verify every **Verify** item against core
   source and record findings in this file.
2. ✅ REST `GET /posts` with tests (PHPUnit via wp-env).
3. ✅ Notes screen read-only with DataViews.
4. ✅ Dashboard widget.
5. Writes (reactions, replies, resolve), if agreed.
6. i18n, accessibility pass, readme.txt.

### v2 — AI / automation surface

Everything in v1 is wp-admin-facing. v2 exposes the same capabilities through
the **WordPress Abilities API** (shipping as part of core / the WP MCP
adapter), so editorial agents and automations can reach the dashboard without
scraping the UI.

7. **Abilities integration.** Register one ability per capability, each with
   a JSON schema and an `edit_post` permission check on every affected post
   so the ability contract matches the REST contract. Candidate set:

   | Ability | Read/write | Mirrors |
   |---|---|---|
   | `notes-dashboard/list-posts-with-notes` | read | `GET /posts` (phase 2) |
   | `notes-dashboard/get-post-notes` | read | single-post slice of same |
   | `notes-dashboard/resolve-note` | write | `POST /wp/v2/comments/{id}` with `status=approved` |
   | `notes-dashboard/reopen-note` | write | same, `status=hold` |
   | `notes-dashboard/reply-to-note` | write | `POST /wp/v2/comments` (type `note`, parent) |
   | `notes-dashboard/toggle-reaction` | write | `POST`/`DELETE /wp/v2/comments` (type `reaction`) |

   Implementation notes:
   - Read abilities return the same shape as the REST endpoint — one JSON
     schema, used by both.
   - Write abilities are thin wrappers over core's `/wp/v2/comments`. They
     exist so the agent gets an ability-shaped contract (describe-find-call)
     without having to know core's comment-type conventions.
   - Each write ability is marked non-read-only so the MCP adapter prompts
     for approval; reads are marked read-only.
   - Capability check is `edit_post` on the affected post, matching v1.

8. **Docs + MCP smoke test.** Add a readme section with discovery output
   (`mcp-adapter-discover-abilities`) and example calls through
   `execute_remote_ability`. Verify each ability round-trips against a
   wp-env site.

Nothing in v2 changes the v1 data model or storage. If we decide the write
flow should stay admin-only for policy reasons, v2 can ship read abilities
alone.
