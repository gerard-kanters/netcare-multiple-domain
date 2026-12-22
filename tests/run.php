<?php
/**
 * Standalone tests, without WordPress: php tests/run.php
 *
 * Every notice, warning or deprecation counts as a failure.
 */
if (PHP_SAPI !== 'cli') {
    exit;
}

error_reporting(E_ALL);
$failures = [];
set_error_handler(function ($no, $message, $file, $line) use (&$failures) {
    $failures[] = basename($file) . ":$line $message";
    return true;
});

define('ABSPATH', '/');
$options = [
    'home' => 'https://one.test',
    'multiple-domain-ignore-default-ports' => '1',
    'multiple-domain-add-canonical' => '1',
    'multiple-domain-domains' => [
        'one.test' => [ 'base' => null, 'lang' => null, 'protocol' => 'auto' ],
        'two.test' => [ 'base' => null, 'lang' => 'de_DE', 'protocol' => 'https' ],
        'Shop.test' => [ 'base' => '/shop/', 'lang' => null, 'protocol' => 'auto' ],
    ],
];

// The parts of WordPress used by the plugin.
function get_option($name) { return $GLOBALS['options'][$name] ?? false; }
function update_option($name, $value) { $GLOBALS['options'][$name] = $value; }
function add_option() {}
function add_action() {}
function add_filter() {}
function add_shortcode() {}
function do_action() {}
function register_activation_hook() {}
function plugin_basename($file) { return basename(dirname($file)) . '/' . basename($file); }
function wp_parse_args($args, $defaults) { return array_merge($defaults, (array) $args); }
function wp_parse_url($url) { return parse_url($url); }
function trailingslashit($value) { return rtrim($value, '/') . '/'; }
function home_url($path = '') { return '/' . ltrim($path, '/'); }
function get_locale() { return 'nl_NL'; }
function is_ssl() { return ($_SERVER['HTTPS'] ?? '') === 'on'; }
function esc_attr($value) { return htmlspecialchars((string) $value, ENT_QUOTES); }
function esc_html($value) { return esc_attr($value); }
function esc_url($value) { return esc_attr($value); }
function esc_html_e($value) { echo esc_html($value); }
function esc_attr_e($value) { echo esc_attr($value); }
function wp_kses_post($value) { return $value; }
function wp_json_encode($value, $flags = 0) { return json_encode($value, $flags); }
function wp_unslash($value) { return stripslashes($value); }
function wp_strip_all_tags($value) { return trim(strip_tags($value)); }
function sanitize_text_field($value) { return trim(strip_tags((string) $value)); }
function wp_safe_redirect($url) { throw new RuntimeException($url); }
function __($value) { return $value; }

$wp = (object) [ 'request' => 'en/page' ];
require dirname(__DIR__) . '/netcare-multiple-domain.php';

/** Create the plugin for a request, given as `$_SERVER` values. */
function request(array $server)
{
    foreach ([ 'HTTP_HOST', 'HTTP_X_HOST', 'HTTPS', 'REQUEST_URI' ] as $key) {
        unset($_SERVER[$key]);
    }
    $_SERVER = array_merge($_SERVER, $server);
    (new ReflectionProperty(MultipleDomain::class, 'instance'))->setValue(null, null);
    return MultipleDomain::instance();
}

function output(callable $callback)
{
    ob_start();
    $callback();
    return ob_get_clean();
}

function redirected(array $server)
{
    try {
        request($server)->redirect();
    } catch (RuntimeException $e) {
        return $e->getMessage();
    }
    return null;
}

function same($name, $expected, $actual)
{
    if ($expected !== $actual) {
        $GLOBALS['failures'][] = "$name: expected " . var_export($expected, true) . ', got ' . var_export($actual, true);
    }
}

// Current domain.
same('listed', 'two.test', request([ 'HTTP_HOST' => 'two.test' ])->getDomain());
same('upper case', 'two.test', request([ 'HTTP_HOST' => 'TWO.test' ])->getDomain());
same('default port', 'two.test', request([ 'HTTP_HOST' => 'two.test:443' ])->getDomain());
same('unlisted', 'one.test', request([ 'HTTP_HOST' => 'evil.test' ])->getDomain());
same('no request', 'one.test', request([])->getDomain());
same('X-Host ignored', 'one.test', request([ 'HTTP_HOST' => 'one.test', 'HTTP_X_HOST' => 'two.test' ])->getDomain());

// Domain replacement.
$md = request([ 'HTTP_HOST' => 'two.test', 'HTTPS' => 'on', 'REQUEST_URI' => '/about/' ]);
same('fixUrl', 'https://two.test/x', $md->fixUrl('http://one.test/x'));
same('fixUrl admin', 'https://one.test/wp-admin/x', $md->fixUrl('https://one.test/wp-admin/x'));
same('fixUrl other', 'https://other.test/', $md->fixUrl('https://other.test/'));
same('fixUrl relative', '/x', $md->fixUrl('/x'));
same('fixUrl null', null, $md->fixUrl(null));
same(
    'content',
    '<a href="https://two.test/a">https://two.test</a> https://one.test.evil/c',
    $md->fixContentUrls('<a href="https://one.test/a">http://one.test</a> https://one.test.evil/c')
);
same('upload dir', 'https://two.test/u', $md->fixUploadDir([ 'url' => 'https://one.test/u', 'baseurl' => '' ])['url']);
same('origins', true, in_array('https://one.test', $md->addAllowedOrigins([]), true));
same('body class', [ 'multiple-domain-two-test' ], $md->addDomainBodyClass([]));
same('shortcode', 'two.test', $md->shortcode());

// Head tags.
$tag = '<link rel="alternate" href="https://%s/en/page/" hreflang="%s" />';
same('hreflang', sprintf($tag, 'one.test', 'nl') . sprintf($tag, 'two.test', 'de-DE'), output([ $md, 'addHrefLangTags' ]));
same('canonical', '<link rel="canonical" href="https://one.test/en/page/" />', output([ $md, 'addCanonicalTag' ]));
same('canonical of WordPress', '', $md->getCanonicalUrl('https://one.test/'));
$md = request([ 'HTTP_HOST' => 'one.test', 'HTTPS' => 'on', 'REQUEST_URI' => '/en/page/' ]);
same('hreflang from path', sprintf($tag, 'one.test', 'en') . sprintf($tag, 'two.test', 'en'), output([ $md, 'addHrefLangTags' ]));
$md = request([ 'HTTP_HOST' => 'one.test', 'REQUEST_URI' => '/"><script>x' ]);
same('hreflang injection', false, strpos(output([ $md, 'addHrefLangTags' ]), 'script'));

// Base path.
same('base outside', '/shop', redirected([ 'HTTP_HOST' => 'shop.test', 'REQUEST_URI' => '/other/' ]));
same('base similar', '/shop', redirected([ 'HTTP_HOST' => 'shop.test', 'REQUEST_URI' => '/shopping/' ]));
same('base inside', null, redirected([ 'HTTP_HOST' => 'shop.test', 'REQUEST_URI' => '/shop/item/' ]));
same('base query', null, redirected([ 'HTTP_HOST' => 'shop.test', 'REQUEST_URI' => '/shop?x=1' ]));
same('base admin', null, redirected([ 'HTTP_HOST' => 'shop.test', 'REQUEST_URI' => '/wp-admin/' ]));
same('base cli', null, redirected([ 'HTTP_HOST' => 'shop.test' ]));
same('no base', null, redirected([ 'HTTP_HOST' => 'one.test', 'REQUEST_URI' => '/other/' ]));

// Settings.
$md = request([ 'HTTP_HOST' => 'one.test' ]);
$settings = new MultipleDomainSettings($md);
$saved = $settings->sanitizeDomainsSettings([
    [ 'host' => 'https://A.test:8080/path', 'base' => '/b', 'lang' => 'nl', 'protocol' => 'https' ],
    [ 'host' => '', 'base' => '/ignored' ],
    [ 'host' => 'b.test', 'protocol' => 'javascript' ],
]);
same('sanitize', [
    'a.test:8080' => [ 'base' => '/b', 'lang' => 'nl', 'protocol' => 'https' ],
    'b.test' => [ 'base' => null, 'lang' => null, 'protocol' => 'auto' ],
], $saved);
same('sanitize twice', $saved, $settings->sanitizeDomainsSettings($saved));
same('sanitize stored', $md->getDomains(), $settings->sanitizeDomainsSettings($md->getDomains()));
same('sanitize invalid', [], $settings->sanitizeDomainsSettings('x'));
$md->addDomain('x"><b>.test');
$html = output([ $settings, 'settingsFieldsForDomains' ]);
same('rows', 4, substr_count($html, 'class="multiple-domain-domain"'));
same('escaped', false, strpos($html, '"><b>'));
same('language', true, (bool) preg_match('/value="de_DE"\s+selected/', $html));
same('options', 2, preg_match_all('/^\s*checked$/m', output([ $settings, 'settingsFieldsForOptions' ])));

// Loading order.
$path = basename(dirname(__DIR__)) . '/netcare-multiple-domain.php';
update_option('active_plugins', [ 'a/a.php', $path, 'b/b.php' ]);
MultipleDomain::loadFirst();
same('load first', [ $path, 'a/a.php', 'b/b.php' ], get_option('active_plugins'));

if ($failures) {
    fwrite(STDERR, implode("\n", array_unique($failures)) . "\n");
    exit(1);
}
echo "OK\n";
