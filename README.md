# GT Notes Dashboard

One place in wp-admin to see every editorial note on posts you can edit, grouped by post and block, with threaded replies and emoji reactions. Public comments are never included.

Requires WordPress 7.2 and PHP 8.2.

![The Notes screen — posts with open notes on the left, the selected post's threads grouped by block on the right, with reactions, threaded replies, and one-click resolve](.wordpress-org/screenshot-1.png)

![The "Notes on your posts" dashboard widget — the most recent open threads with reaction counts and a link into the Notes screen](.wordpress-org/screenshot-2.png)

## Status

v0.2.0. Posts list built on WordPress DataViews, with @-mention autocomplete and threads grouped by block. Resolve/reopen, reply, and react directly from the dashboard. See [`SPEC.md`](SPEC.md) for the product spec and [`development-log.md`](development-log.md) for build notes.

## Development

```bash
npm install
composer install
npm run start           # watch build for src/
npm run build           # production build to build/
composer test           # PHPUnit via wp-env
```

## Release

```bash
./package-and-test.sh      # build + copy to wp-env + Plugin Check gate
./deploy-tag.sh 0.1.0      # tag + commit to wordpress.org SVN
```

## License

GPL-2.0-or-later.
