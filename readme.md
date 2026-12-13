# Native Maintenance

* **Contributors:** dhmskrn
* **Donate link:** https://paypal.me/dhimaskirana
* **Tags:** coming soon, coming soon page, maintenance, maintenance mode, under construction
* **Requires at least:** 7.2
* **Tested up to:** 7.2
* **Requires PHP:** 8.5
* **Stable tag:** 1.2.0
* **License:** GPLv2 or later
* **License URI:** https://www.gnu.org/licenses/gpl-2.0.html

A super simple, zero-configuration maintenance mode plugin using WordPress's native wp_die() screen.

## Description

Native Maintenance is an ultra-lightweight maintenance mode plugin powered by WordPress's native `wp_die()` interface. Simply activate the plugin to immediately display a clean maintenance notice to visitors while administrators continue working normally on both the front end and back end.

There are no bloated settings pages, database tables, or external assets. When maintenance is complete, simply deactivate the plugin.

### Features

* Uses WordPress's native, responsive `wp_die()` layout with zero front-end CSS/JS overhead
* Zero configuration required—activate to enable, deactivate to disable
* Administrators (`manage_options`) can still browse both the front end and back end normally
* Visual red indicator badge in the WordPress Admin Bar so you never forget maintenance mode is active
* Sends proper `503 Service Unavailable`, `Retry-After`, and `no-cache` HTTP headers so search engines and CDNs handle downtime properly
* Automatically restricts public REST API endpoints with a `503` status while maintenance mode is active
* Developer-friendly filter hooks for customizing messages, titles, headers, REST API access, and bypass rules

## Installation

1. Go to **Plugins > Add New** in your WordPress Dashboard.
2. Click the **Upload Plugin** button at the top.
3. Choose `native-maintenance.zip` from your computer and click **Install Now**.
4. Click **Activate Plugin** to immediately turn on maintenance mode.

Alternatively, install directly from the WordPress Plugin Directory:

1. Log in to your WordPress Dashboard.
2. Navigate to **Plugins > Add New**.
3. Search for **Native Maintenance**.
4. Click **Install Now** and then **Activate**.

## Frequently Asked Questions

### Can administrators still view the website while maintenance mode is active?
Yes. Logged-in users with the `manage_options` capability (Administrators) bypass the maintenance screen automatically and see a red **Maintenance Mode Active** indicator in the Admin Bar.

### Will maintenance mode hurt my SEO?
No. The plugin returns an HTTP `503 Service Unavailable` status code along with a `Retry-After` header (defaulting to 3600 seconds) and `no-cache` headers, signaling search engine crawlers and caching proxies not to cache or de-index your pages.

### Does this also protect public REST API endpoints during maintenance?
Yes. By default, unauthenticated requests to the WordPress REST API return a `503` `rest_maintenance_mode` error while the plugin is active. You can override this behavior via the `native_maintenance_block_rest_api` filter.

### How can I customize the maintenance screen without a settings page?
You can customize the text, page title, `Retry-After` duration, REST API restriction, and user bypass rules using the built-in WordPress filter hooks documented in the Developer Documentation section below.

## Screenshots

![The WordPress Admin Dashboard with the plugin active, showing the distinct red "Maintenance Mode Active" indicator badge in the top Admin Bar.](https://ps.w.org/native-maintenance/assets/screenshot-1.png)

![The front-end maintenance screen displayed to public visitors using WordPress's native, responsive wp_die() interface with a 503 HTTP status.](https://ps.w.org/native-maintenance/assets/screenshot-2.png)

## Developer Documentation & Filter Hooks

Although Native Maintenance requires zero setup, developers can customize its behavior by adding snippets to their theme's `functions.php` file or a custom site-specific plugin.

### 1. Customize the Maintenance Message (`native_maintenance_message`)

Change the HTML content displayed on the maintenance screen. Output is automatically sanitized via `wp_kses_post()`.

```php
add_filter( 'native_maintenance_message', function ( string $message ): string {
	return '<h1>Scheduled Maintenance</h1><p>We are upgrading our servers and will be back online at 5:00 PM UTC. Thank you for your patience!</p>';
} );
```

### 2. Customize the Browser Tab Title (`native_maintenance_title`)

Modify the HTML `<title>` tag of the maintenance page:

```php
add_filter( 'native_maintenance_title', function ( string $title ): string {
	return 'We Will Be Right Back!';
} );
```

### 3. Allow Specific Roles, IPs, or Secret URLs to Bypass (`native_maintenance_can_bypass`)

Allow Editors to preview the site, whitelist specific IP addresses, or share a secret preview link (`https://example.com/?preview=1`) with clients:

```php
add_filter( 'native_maintenance_can_bypass', function ( bool $can_bypass ): bool {
	// Allow Editors to bypass maintenance mode.
	if ( current_user_can( 'edit_pages' ) ) {
		return true;
	}

	// Allow visitors using ?preview=1 in the URL.
	if ( isset( $_GET['preview'] ) && '1' === $_GET['preview'] ) {
		return true;
	}

	// Allow a specific developer IP address.
	$allowed_ips = [ '203.0.113.42' ];
	$remote_ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
	if ( in_array( $remote_ip, $allowed_ips, true ) ) {
		return true;
	}

	return $can_bypass;
} );
```

### 4. Change the HTTP Retry-After Header (`native_maintenance_retry_after`)

Adjust how many seconds search engines should wait before re-crawling (set to `0` to omit the header):

```php
add_filter( 'native_maintenance_retry_after', function ( int $seconds ): int {
	return 1800; // 30 minutes
} );
```

### 5. Modify wp_die() Arguments (`native_maintenance_wp_die_args`)

Customize the arguments passed directly to WordPress's `wp_die()` function:

```php
add_filter( 'native_maintenance_wp_die_args', function ( array $args ): array {
	$args['response'] = 503;
	return $args;
} );
```

### 6. Allow Public REST API Access During Maintenance (`native_maintenance_block_rest_api`)

By default, unauthenticated REST API requests receive a `503` response. Return `false` to keep public REST endpoints accessible:

```php
add_filter( 'native_maintenance_block_rest_api', '__return_false' );
```

## Upgrade Notice

### 1.2.0
Updates minimum requirements to WordPress 7.2 and PHP 8.5, adds no-cache headers, and restricts unauthenticated REST API requests during maintenance mode.

### 1.1.0
Fixes an issue where logged-in administrators were blocked on the front end, adds a red Maintenance Mode Active indicator in the Admin Bar, sends the Retry-After HTTP header, and introduces developer filter hooks.

## Changelog

### 1.2.0
* Security & Compatibility: Raised minimum requirements to WordPress 7.2 and PHP 8.5, and declared `strict_types=1`.
* Added: Automatic `503` restriction for unauthenticated REST API requests during maintenance mode (configurable via `native_maintenance_block_rest_api`).
* Added: `nocache_headers()` call prior to `wp_die()` to prevent caching proxies and CDNs from caching the maintenance page.
* Improved: Modernized codebase to PHP 8.5 standards (typed class constants, `final` class declaration, and short array syntax).

### 1.1.0
* Fixed: Allow logged-in administrators (`manage_options`) to browse the front end while maintenance mode is active.
* Added: Visual red status badge in the WordPress Admin Bar when maintenance mode is active.
* Added: HTTP `Retry-After` header support for search engine crawlers.
* Added: Developer filter hooks (`native_maintenance_can_bypass`, `native_maintenance_message`, `native_maintenance_title`, `native_maintenance_retry_after`, `native_maintenance_wp_die_args`).
* Improved: Updated minimum PHP requirement to 7.4 and hardened output escaping for WordPress.org Plugin Check compliance.

### 1.0.0
* Initial release.