# GT Notes Dashboard

One place in wp-admin to see every editorial note on posts you can edit, grouped by post and block, with threaded replies and emoji reactions. Public comments are never included.

Requires WordPress 7.2 and PHP 8.2.

![Notes screen mockup — post cards on the left, selected post's notes grouped by block on the right](docs/mockups/notes-screen-posts-first.png)

## Status

v0.1 scaffold. Read-only dashboard. See [`SPEC.md`](SPEC.md) for the product spec and [`development-log.md`](development-log.md) for build notes.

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
