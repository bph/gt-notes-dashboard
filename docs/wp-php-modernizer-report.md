# wp-php-modernizer report

Last run: **2026-12-14** against `main` with [ryanwelcher/wp-php-modernizer](https://github.com/ryanwelcher/wp-php-modernizer) (Rector in dry-run mode with WordPress 7.2 stubs loaded).

Our plugin header requires **PHP 8.2**, so any suggestion labeled 8.3 or higher is **not actionable** without raising the floor. 7.4 and 8.1 ones are free improvements.

## Summary

| PHP version | Count | Actionable now |
|---|---|---|
| 7.4 | 3 | ✅ |
| 8.1 | 5 | ✅ |
| 8.3 | 3 | ❌ above our 8.2 floor |
| 8.4 | 1 | ❌ above WordPress' recommended 8.3 |
| **Total** | **12** | **8 actionable** |

## Suggestions by file

### `includes/class-admin-screen.php`
- `[8.3]` Line 19 — Add types to class constants
- `[8.1]` Line 28 — Use first-class callable syntax

### `includes/class-block-grouper.php`
- `[7.4]` Lines 445, 451, 459 — Use the `??=` operator

### `includes/class-dashboard-widget.php`
- `[8.3]` Line 18 — Add types to class constants
- `[8.1]` Line 28 — Use first-class callable syntax

### `includes/class-notes-query.php`
- `[8.1]` Line 44 — Use first-class callable syntax

### `includes/class-plugin.php`
- `[8.4]` Line 53 — Use `array_any()` *(above recommended)*

### `includes/class-rest-posts-controller.php`
- `[8.3]` Line 29 — Add types to class constants
- `[8.1]` Line 39 — Use first-class callable syntax

### `includes/reactions.php`
- `[8.1]` Line 56 — Use first-class callable syntax

## Regenerate locally

```bash
composer global config repositories.wp-php-modernizer vcs https://github.com/ryanwelcher/wp-php-modernizer
composer global require ryanwelcher/wp-php-modernizer:dev-trunk
wp-php-modernizer . --html=docs/wp-php-modernizer-report.html
```

The `--html` form includes before/after code snippets and prose explanations for each suggestion. We don't commit the HTML (GitHub serves it as `text/plain` so it doesn't render), but it's useful locally.
