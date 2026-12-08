# WordPress.org assets

Contents of this folder are mirrored to the plugin's SVN `/assets/` directory
by `.github/workflows/wp-org-assets.yml` on every push to `main`.

Replace placeholders before first wporg release:

- `icon-128x128.png`, `icon-256x256.png` — plugin icon.
- `banner-772x250.png`, `banner-1544x500.png` — plugin banner.
- `screenshot-*.png` — referenced from `readme.txt` in order.
- `blueprints/blueprint.json` — Playground blueprint used by the "Live Preview" button.
