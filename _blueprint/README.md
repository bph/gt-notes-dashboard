# Development blueprint

The `blueprint.json` here points at the latest GitHub Release zip — use it when
testing the plugin against WordPress Playground during development.

The wporg-facing blueprint (used by the "Live Preview" button on the plugin
listing) lives at `.wordpress-org/blueprints/blueprint.json` and installs from
the wporg slug instead.

Phase 1 adds seed data (example posts with notes + reactions) via `runPHP`.

[User Switching](https://wordpress.org/plugins/user-switching/) is installed so
manual testing can easily switch between users (administrator, editor, author,
contributor, subscriber) to verify the per-post capability gating on notes.
