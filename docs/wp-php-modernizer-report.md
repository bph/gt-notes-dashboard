# wp-php-modernizer report

Last run: **2026-12-14** against `main` with [ryanwelcher/wp-php-modernizer](https://github.com/ryanwelcher/wp-php-modernizer) (Rector in dry-run mode with WordPress 7.2 stubs loaded).

Our plugin header requires **PHP 8.2**, so any suggestion labeled 8.3 or higher is **not actionable** without raising the floor.

## Summary

| PHP version | Count | Actionable now |
|---|---|---|
| 8.3 | 3 | ❌ above our 8.2 floor |
| 8.4 | 1 | ❌ above WordPress' recommended 8.3 |
| **Total** | **4** | **0 actionable** |

All 8 suggestions that fit under our PHP 8.2 floor (3× `??=`, 5× first-class callable syntax) were applied in 20cafee (or whichever commit adopts this report).

## Remaining suggestions by file

### `includes/class-admin-screen.php`
- `[8.3]` Line 19 — Add types to class constants

### `includes/class-dashboard-widget.php`
- `[8.3]` Line 18 — Add types to class constants

### `includes/class-plugin.php`
- `[8.4]` Line 53 — Use `array_any()` *(above recommended)*

### `includes/class-rest-posts-controller.php`
- `[8.3]` Line 29 — Add types to class constants

## Regenerate locally

```bash
composer global config repositories.wp-php-modernizer vcs https://github.com/ryanwelcher/wp-php-modernizer
composer global require ryanwelcher/wp-php-modernizer:dev-trunk
wp-php-modernizer . --html=docs/wp-php-modernizer-report.html
```

The `--html` form includes before/after code snippets and prose explanations for each suggestion. We don't commit the HTML (GitHub serves it as `text/plain` so it doesn't render), but it's useful locally.
