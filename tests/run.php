<?php
/**
 * Standalone check without WordPress: php tests/run.php [path to plugin file]
 *
 * Prints the plugin output as JSON, so two versions can be compared. Every
 * notice, warning or deprecation is a failure (exit code 1).
 */
error_reporting(E_ALL);
$issues = [];
set_error_handler(function ($no, $msg, $file, $line) use (&$issues) {
    $issues[] = basename($file) . ":$line $msg";
    return true;
});

define('ABSPATH', '/');
$plugin = $argv[1] ?? dirname(__DIR__) . '/netcare-multiple-domain.php';
define('WP_PLUGIN_DIR', dirname($plugin, 2));
$options = [
    'home' => 'https://one.test',
    'multiple-domain-ignore-default-ports' => '1',
    'multiple-domain-add-canonical' => '1',
    'multiple-domain-domains' => [
        'one.test' => [ 'base' => null, 'lang' => null, 'protocol' => 'auto' ],
        'two.test' => [ 'base' => null, 'lang' => 'de', 'protocol' => 'https' ],
    ],
];
function get_option($n) { return $GLOBALS['options'][$n] ?? false; }
function add_option() {}
function update_option() {}
function add_action() {}
function add_filter() {}
function add_shortcode() {}
function do_action() {}
function register_activation_hook() {}
function plugin_basename($f) { return basename(dirname($f)) . '/' . basename($f); }
function wp_parse_args($a, $d) { return array_merge($d, (array) $a); }
function trailingslashit($s) { return rtrim($s, '/') . '/'; }
function add_query_arg($a, $u) { return $u; }
function home_url($p = '') { return '/' . ltrim($p, '/'); }
function get_locale() { return 'nl_NL'; }
function esc_attr($s) { return htmlspecialchars((string) $s, ENT_QUOTES); }
function esc_html($s) { return esc_attr($s); }
function esc_url($s) { return esc_attr($s); }
function sanitize_text_field($s) { return trim(strip_tags((string) $s)); }
function __($s) { return $s; }
function _e($s) { echo $s; }
function wp_cache_get() { return false; }
function wp_cache_set() {}

$_SERVER = array_merge($_SERVER, json_decode(getenv('REQ') ?: '{}', true));
$wp = (object) [ 'request' => 'en/page' ];
require $plugin;

$md = MultipleDomain::instance();
$settings = new MultipleDomainSettings($md);
$capture = function ($f) { ob_start(); $f(); return ob_get_clean(); };
$html = '<a href="https://one.test/a">x</a> http://two.test/b https://one.test.evil/c https://other.test';

echo json_encode([
    'domain' => [ MULTIPLE_DOMAIN_DOMAIN, MULTIPLE_DOMAIN_ORIGINAL_DOMAIN, MULTIPLE_DOMAIN_DOMAIN_LANG, $md->shortcode() ],
    'fixUrl' => array_map([ $md, 'fixUrl' ], [ 'https://one.test/x', 'https://one.test/wp-admin/x', 'https://other.test/', '/relative', '' ]),
    'content' => $md->fixContentUrls($html),
    'upload' => $md->fixUploadDir([ 'url' => 'https://one.test/u', 'baseurl' => 'https://one.test/b' ]),
    'origins' => $md->addAllowedOrigins([]),
    'body' => $md->addDomainBodyClass([]),
    'redirect' => $md->redirect(),
    'canonical' => $capture([ $md, 'addCanonicalTag' ]),
    'hreflang' => $capture([ $md, 'addHrefLangTags' ]),
    'sanitize' => $settings->sanitizeDomainsSettings([ [ 'host' => 'https://a.test', 'protocol' => 'https' ], [ 'host' => '' ] ]),
    'admin' => md5($capture([ $settings, 'settingsFieldsForDomains' ]) . $capture([ $settings, 'settingsFieldsForOptions' ])),
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";

if ($issues) {
    fwrite(STDERR, implode("\n", array_unique($issues)) . "\n");
    exit(1);
}
