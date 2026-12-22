<?php

/*
Plugin Name: NetCare Multiple Domain
Description: Multiple domains in a single WordPress installation. Fork of Multiple Domain 1.0.7 by Gustavo Straube and goINPUT, maintained by NetCare.
Version:     1.1.0
Requires at least: 6.0
Requires PHP: 8.1
Author:      NetCare
Author URI:  https://netcare.nl
Update URI:  false
License:     GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Text Domain: multiple-domain
Domain Path: /languages
*/

if (!defined('ABSPATH')) {
    exit;
}

/*
 * The original plugin declares the same classes and constants. Step aside when
 * it is still active instead of causing a fatal error.
 */
if (class_exists('MultipleDomain', false)) {
    return;
}

/*
 * Loading classes.
 */
require __DIR__ . '/MultipleDomain.php';
require __DIR__ . '/MultipleDomainSettings.php';


/**
 * The plugin file name.
 *
 * This is used mainly to set hooks and other features that requires the base
 * plugin file name to work properly.
 *
 * @var   string
 * @since 0.8.3
 */
define('MULTIPLE_DOMAIN_PLUGIN', __FILE__);


/*
 * Register the activation method.
 */
register_activation_hook(MULTIPLE_DOMAIN_PLUGIN, [ MultipleDomain::class, 'activate' ]);


/*
 * Bootstrap...
 */
MultipleDomain::instance();


/**
 * The current domain.
 *
 * Since this value is checked against plugin settings, it may not reflect the
 * actual domain in `HTTP_HOST` element from `$_SERVER`. It also may include
 * the host port when it's different than 80 (default HTTP port) or 443
 * (default HTTPS port).
 *
 * @var   string
 * @since 1.0.2
 */
define('MULTIPLE_DOMAIN_DOMAIN', MultipleDomain::instance()->getDomain());


/**
 * The original domain set in WordPress installation.
 *
 * @var   string
 * @since 1.0.2
 */
define('MULTIPLE_DOMAIN_ORIGINAL_DOMAIN', MultipleDomain::instance()->getOriginalDomain());


/**
 * The current domain language.
 *
 * This value is the language associated with the current domain in the plugin
 * settings. No check is made to verifiy if it reflects the actual user
 * language or locale. Also, notice this constant may be `null` when no
 * language is set in the plugin config.
 *
 * @var   string
 * @since 1.0.2
 */
define('MULTIPLE_DOMAIN_DOMAIN_LANG', MultipleDomain::instance()->getDomainLang());


/**
 * Keeping back compability with prior versions.
 *
 * This constant will be removed in a future release.
 *
 * @var   string
 * @since 0.2
 * @see   MULTIPLE_DOMAIN_DOMAIN
 * @deprecated
 */
define('MULTPLE_DOMAIN_DOMAIN', MULTIPLE_DOMAIN_DOMAIN);


/**
 * Keeping back compability with prior versions.
 *
 * This constant will be removed in a future release.
 *
 * @var   string
 * @since 0.3
 * @see   MULTIPLE_DOMAIN_ORIGINAL_DOMAIN
 * @deprecated
 */
define('MULTPLE_DOMAIN_ORIGINAL_DOMAIN', MULTIPLE_DOMAIN_ORIGINAL_DOMAIN);


/**
 * Keeping back compability with prior versions.
 *
 * This constant will be removed in a future release.
 *
 * @var   string
 * @since 0.8
 * @see   MULTIPLE_DOMAIN_DOMAIN_LANG
 * @deprecated
 */
define('MULTPLE_DOMAIN_DOMAIN_LANG', MULTIPLE_DOMAIN_DOMAIN_LANG);
