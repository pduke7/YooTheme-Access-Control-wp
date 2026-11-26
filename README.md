# YooTheme Access Control Plugin

This plugin restricts YooTheme Builder access to administrators only, blocking all other user roles from accessing YooTheme functionality. Since 1.1.0 it also hides and locks the pages that only administrators should touch (Builder pages and the core shop pages).

## Features

- **Role-based access control** - Only administrators can access YooTheme Builder
- **UI hiding** - YooTheme buttons are hidden from non-admin users (no flash)
- **Server-side security** - Direct URL access is blocked at the server level
- **Clean error messages** - Users see clear messages when access is denied
- **No redirect loops** - Properly handles redirects to prevent browser errors
- **Protected pages** (1.1.0) - Builder pages and core shop pages are hidden from non-admins and cannot be edited, deleted or published by them
- **Layout-safe saves** (1.1.0) - a non-admin save can never overwrite a stored Builder layout

## What it blocks

- YooTheme Builder button in post/page editors
- Direct YooTheme Builder URLs (admin-ajax.php)
- YooTheme menu in left admin sidebar
- Any YooTheme admin pages
- All YooTheme-related functionality

## Protected pages (1.1.0)

For every role except Administrator:

- **Which pages:** every page/post whose content holds a YooTheme Builder layout, the front page, the posts page, and the WooCommerce Shop, Cart, Checkout and My Account pages.
- **Locked:** no edit, delete or publish — on the edit screen, quick edit, bulk actions, REST API and the admin-bar "Edit page" link (WordPress capability check, so it holds everywhere).
- **Hidden:** removed from the Pages/Posts lists; the status counts (All / Published / Drafts) match what the user sees.
- **Why the save guard:** users without `unfiltered_html` (e.g. Shop Managers, Editors on multisite) save through WordPress' HTML filter, which unescapes the quotes inside the Builder JSON stored in `post_content` and breaks the layout. Stored layouts are now always kept.
- **Text pages stay editable** (terms, shipping & returns, privacy…), so clients keep managing their own content.

Add more pages per site:

```php
add_filter('yootheme_access_control_protected_ids', function ($ids) {
    $ids[] = 123; // page ID
    return $ids;
});
```

## User Roles Affected

**Blocked (cannot access YooTheme):**
- Editors
- Authors
- Contributors
- Subscribers
- Shop Managers (WooCommerce)
- Any custom roles

**Allowed (full access):**
- Administrators

## Installation

1. Upload the plugin to `/wp-content/plugins/yootheme-access-control/`
2. Activate the plugin through the 'Plugins' menu in WordPress
3. No configuration needed - works immediately

## Security

- **Server-side blocking** prevents direct URL access
- **CSS hiding** prevents UI elements from showing
- **JavaScript backup** ensures complete hiding
- **Proper redirect handling** prevents browser errors

## Requirements

- WordPress 5.0+ (tested up to 7.1)
- YooTheme Pro 4.x or 5.x
- PHP 7.4+

## Changelog

### 1.1.0 (2026-11-26)
- **Protected pages:** Builder pages (any page/post with a YooTheme layout) + front page, posts page and WooCommerce shop / cart / checkout / account pages are **locked** for non-admins (no edit, delete, publish — screens, quick edit, REST, admin bar) and **hidden** from their Pages/Posts lists (status counts adjusted).
- New filter `yootheme_access_control_protected_ids` for extra pages per site.
- **Fix:** a non-admin save could break a Builder layout (no `unfiltered_html` → WordPress unescapes the quotes in the layout JSON). Stored layouts are now kept.
- Tested on WordPress 7.1.5, WooCommerce 11.3.1, YooTheme Pro 5.0.56 as Shop Manager.

### 1.0.3
- Tested compatibility with WordPress 7.0 and YooTheme Pro v5.0.35
- Verified server-side blocking against YooTheme Pro 5.x URL scheme (`action=yootheme&yootheme=customizer`)
- Added block-editor button hiding (YooTheme Pro 5.x `.tm-editor` / `.tm-button`) — the classic-editor-only CSS did not cover the block editor, which is the WordPress default

### 1.0.2
- Tested compatibility with WordPress 6.9
- Tested compatibility with YooTheme Pro v5.x

### 1.0.1
- Security hardening: input sanitization for $_SERVER variables
- Added nonce verification for URL parameters
- Added proper output escaping with internationalization
- Fixed JavaScript compatibility (indexOf instead of includes)
- Removed invalid CSS :has-text() selector
- Added strict comparisons throughout
- Added WordPress plugin headers (Requires at least, Requires PHP, Tested up to)

### 1.0.0
- Initial release
- Role-based access control for YooTheme Builder
- CSS and JavaScript UI hiding
- Server-side URL blocking
- GitHub-based automatic updates

## Automatic Updates

This plugin supports automatic updates directly from GitHub. WordPress will check for new versions and notify you when updates are available.

### How Updates Work

- Plugin checks GitHub repository for new releases
- Updates are shown in WordPress admin (Plugins page)
- Click "Update Now" to install the latest version
- No need to manually download and upload files

### Creating a New Release (for developers)

To release a new version:

1. Update the version number in `yootheme-access-control.php` header (line 6)
2. Update `YOOTHEME_ACCESS_CONTROL_VERSION` constant (line 18)
3. Commit and push changes to the main branch
4. Create a new release on GitHub:
   - Go to: https://github.com/pduke7/YooTheme-Access-Control-wp/releases/new
   - Tag version: Use semantic versioning (e.g., `v1.0.1`, `v1.1.0`, `v2.0.0`)
   - Release title: Same as tag (e.g., `v1.0.1`)
   - Description: List changes in the release
   - Click "Publish release"
5. WordPress will detect the new version within 12 hours

**Note**: The tag must match the version in the plugin header for updates to work correctly.

## Support

For support, please contact the plugin author or open an issue on GitHub.

## License

GPL v2 or later 