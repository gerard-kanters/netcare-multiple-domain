# NetCare Multiple Domain

Serve a single WordPress installation from more than one domain. Links, media and other URLs automatically use the domain the visitor is on, so navigation stays within that domain.

This is a maintained fork of [Multiple Domain](https://wordpress.org/plugins/multiple-domain/) 1.0.7, which has had no release since April 2021. It uses the same settings, constants, classes and shortcode, so it works as a drop-in replacement.

- Requires WordPress 6.0 and PHP 8.1 or later
- Tested with WordPress 7.2 on PHP 8.5; the standalone test also passes on PHP 8.6

All domains share the same theme, plugins and content. If you need those to differ per domain, use [WordPress Multisite](https://developer.wordpress.org/advanced-administration/multisite/create-network/).

## Installation

1. Point the extra domains to your server. The plugin does not set up DNS, certificates or the web server.
2. Copy the plugin to `wp-content/plugins/netcare-multiple-domain`.
3. When replacing the original plugin, deactivate it first. The settings are kept.
4. Activate the plugin and add your domains under **Settings > General**.

Add every domain the site is served from, including the original one and any `www` variation. Requests on an unlisted domain get URLs of the original domain.

## Settings per domain

- **Protocol**: force `http` or `https`, or keep the protocol of the original URL (`auto`).
- **Base path**: optional. Requests outside this path are redirected to it.
- **Language**: optional, used for the `hreflang` tags.

The `hreflang` language is taken from a language code at the start of the URL path (`/en/...`), then from the domain setting and finally from the site language.

## For developers

| Name | Purpose |
| --- | --- |
| `MULTIPLE_DOMAIN_DOMAIN` | Current domain, or the original domain when the current one is not listed |
| `MULTIPLE_DOMAIN_ORIGINAL_DOMAIN` | Domain WordPress was installed on |
| `MULTIPLE_DOMAIN_DOMAIN_LANG` | Language set for the current domain, may be `null` |
| `MULTIPLE_DOMAIN_TRUST_X_HOST` | Define as `true` only behind a proxy that sets the `X-Host` header |
| `[multiple_domain]` | Shortcode that shows the current domain |
| `%%multiple_domain%%` | Yoast SEO variable with the current domain |
| `multiple_domain_redirect` | Action with the current domain as argument, for custom redirects |

The body also gets a class for the current domain, such as `multiple-domain-example-com`.

To disable the `hreflang` tags:

```php
add_action('init', function () {
    remove_action('wp_head', [ MultipleDomain::instance(), 'addHrefLangTags' ]);
});
```

Run the tests with `php tests/run.php`.

## Locked out of the admin?

A wrong domain or base path can redirect you away from the admin. Remove the domain settings with WP-CLI and add them again:

```
wp option delete multiple-domain-domains --skip-plugins
```

Without WP-CLI, rename the plugin directory to disable the plugin. The settings stay in the database.

## Changelog

### 1.1.1

- Fixed domain settings being saved as an empty list when the option did not exist yet or `storeDomains()` was used in the admin.
- Fixed domains in upper case not being recognized. A pasted URL is reduced to its domain.
- Fixed a base path such as `/shop` also accepting `/shopping`, and WP-CLI being redirected.
- Fixed a duplicate `hreflang` tag for the original domain.
- Escaped all output in the settings screen and sanitized request headers.
- Cleaned up the docblocks and unused code.

### 1.1.0

- Forked from Multiple Domain 1.0.7.
- Fixed deprecations and warnings on PHP 8.1 up to 8.6.
- Fixed warnings on URLs without a host.
- Fixed `hreflang` using any first path segment as the language; the value is now validated and escaped.
- The `X-Host` header is ignored unless `MULTIPLE_DOMAIN_TRUST_X_HOST` is `true`.
- Escaped and sanitized the domain settings.
- Removed the `MULTIPLE_DOMAIN_LOW_MEMORY` option.

The history before the fork is on the [original plugin page](https://wordpress.org/plugins/multiple-domain/#developers).

## Credits and license

Created by Gustavo Straube, later maintained by goINPUT IT Solutions, with contributions from Clay Allsopp, Alexander Nosov, João Faria, Raphael Stäbler, Tobias Keller and Maxime Granier. Licensed under the [GPLv2](LICENSE) or later.
