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
| Note ↔ block link | **Verify**: how the block references its note (likely the block's `metadata.noteId` attribute) | Needed for grouping by block and showing the block excerpt. |
| Open / resolved | **Verify**: how a note's resolved state is stored in 7.2 | Needed for the status filter. |

**Decided: fixed reaction set**, no custom emojis. Slugs → characters:
`heart` ❤️, `celebration` 🎉, `smile` 😄, `eyes` 👀, `rocket` 🚀.
**Verify** the exact slugs and whether core exposes the list (PHP constant,
filter such as `gutenberg_note_reaction_emojis`, or REST schema). If core
exposes it, read it from there instead of hardcoding; keep the mapping in one
module either way.

**Verify** in core 7.2:
- reactions are excluded from default comment queries and counts;
- reactions can't be read via `/wp/v2/comments/{id}` by users without
  `edit_post` on the parent post (this was raised in review of #76767).
Our own endpoint must enforce `edit_post` regardless.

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
- Avoid N+1: one `WP_Comment_Query` with `type__in => [ 'note', 'reaction' ]`
  and `post__in`, then group in PHP. Cache per request.

### Writing (phase 2)
Toggling a reaction, replying and resolving from the dashboard. Prefer core's
`/wp/v2/comments` endpoints for writes if they support these types; only add
our own routes if they don't.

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

1. Scaffold plugin, wp-env on 7.2, verify every **Verify** item against core
   source and record findings in this file.
2. REST `GET /posts` with tests (PHPUnit via wp-env).
3. Notes screen read-only with DataViews.
4. Dashboard widget.
5. Writes (reactions, replies, resolve), if agreed.
6. i18n, accessibility pass, readme.txt.
