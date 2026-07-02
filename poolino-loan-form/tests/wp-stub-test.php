<?php
/**
 * Poolino — تست دودی ماژول بدون نیاز به وردپرس واقعی
 *
 * اجرا:  php -d zend.assertions=1 -d assert.exception=1 tests/wp-stub-test.php
 *
 * توابع وردپرس استاب می‌شوند، کل ماژول لود می‌شود و مسیر کامل ثبت
 * (اعتبارسنجی ← ذخیره ← ارسال پس‌زمینه: کاوه‌نگار + دیدار) شبیه‌سازی
 * و ادعاها (assert) بررسی می‌شوند.
 */

error_reporting(E_ALL);

define('ABSPATH', '/tmp/');
define('WP_DEBUG', true);
define('MINUTE_IN_SECONDS', 60);
define('POOLINO_KAVENEGAR_API_KEY', 'TEST-KAVE-KEY');
define('POOLINO_DIDAR_API_KEY', 'TEST-DIDAR-KEY');

$GLOBALS['http_log'] = [];
$GLOBALS['meta'] = [];
$GLOBALS['transients'] = [];
$GLOBALS['options'] = [];
$GLOBALS['json_out'] = null;
$GLOBALS['didar_existing_contact'] = null; // شبیه‌سازی مخاطب موجود در دیدار

// ---- استاب‌های وردپرس -------------------------------------------------
function wp_remote_get($url, $args = []) {
    $GLOBALS['http_log'][] = ['GET', $url, $args];
    return ['body' => json_encode(['return' => ['status' => 200, 'message' => 'ok']]), 'response' => ['code' => 200]];
}
function wp_remote_post($url, $args = []) {
    $GLOBALS['http_log'][] = ['POST', $url, $args];
    if (strpos($url, 'PersonSearch') !== false) {
        $list = $GLOBALS['didar_existing_contact'] ? [$GLOBALS['didar_existing_contact']] : [];
        return ['body' => json_encode(['Response' => ['TotalCount' => count($list), 'List' => $list]]), 'response' => ['code' => 200]];
    }
    if (strpos($url, 'pipeline/list') !== false) {
        $resp = [['Id' => 'pipe-1', 'Title' => 'کاریز', 'Stages' => [['Id' => 'stage-first', 'Title' => 'مرحله اول', 'Index' => 0]], 'Type' => 'Deal']];
        return ['body' => json_encode(['Response' => $resp]), 'response' => ['code' => 200]];
    }
    if (strpos($url, 'deal/save') !== false) {
        $sent = json_decode($args['body'], true);
        if (empty($sent['Deal']['PipelineStageId'])) {
            return ['body' => json_encode(['Error' => 'PipelineStageId could not be null']), 'response' => ['code' => 400]];
        }
    }
    $resp = ['Id' => 'fake-guid-' . count($GLOBALS['http_log'])];
    return ['body' => json_encode(['Response' => $resp]), 'response' => ['code' => 200]];
}
function wp_remote_retrieve_body($r) { return $r['body']; }
function wp_remote_retrieve_response_code($r) { return $r['response']['code']; }
function is_wp_error($x) { return $x instanceof WP_Error; }
class WP_Error { public function get_error_message() { return 'stub error'; } }
function wp_json_encode($d) { return json_encode($d, JSON_UNESCAPED_UNICODE); }
function number_format_i18n($n) { return number_format($n); }
function wp_date($f) { return date($f); }
function get_transient($k) { return $GLOBALS['transients'][$k] ?? false; }
function set_transient($k, $v, $ttl) { $GLOBALS['transients'][$k] = $v; }
function delete_transient($k) { unset($GLOBALS['transients'][$k]); }
function get_option($k, $d = false) { return $GLOBALS['options'][$k] ?? $d; }
function update_option($k, $v, $a = false) { $GLOBALS['options'][$k] = $v; }
function delete_option($k) { unset($GLOBALS['options'][$k]); }
function sanitize_text_field($s) { return trim(preg_replace('/[\r\n\t]+/', ' ', strip_tags($s))); }
function wp_unslash($s) { return $s; }
function check_ajax_referer($a, $b) { return true; }
function wp_send_json_success($d) { $GLOBALS['json_out'] = ['success' => true, 'data' => $d]; throw new ExitSim(); }
function wp_send_json_error($d, $c = 400) { $GLOBALS['json_out'] = ['success' => false, 'data' => $d, 'code' => $c]; throw new ExitSim(); }
class ExitSim extends Exception {}
function wp_insert_post($arr, $wp_error = false) { return 42; }
function get_post($id) { return (object) ['ID' => (int) $id, 'post_type' => 'poolino_request']; }
function update_post_meta($id, $k, $v) { $GLOBALS['meta']["$id:$k"] = $v; }
function get_post_meta($id, $k, $single) { return $GLOBALS['meta']["$id:$k"] ?? ''; }
function register_post_type($t, $a) {}
function add_action($h, $f, $p = 10, $n = 1) { $GLOBALS['hooks'][$h][] = $f; }
function add_filter($h, $f, $p = 10, $n = 1) {}
function add_shortcode($tag, $fn) { $GLOBALS['shortcodes'][$tag] = $fn; }
function shortcode_atts($defaults, $atts, $tag = '') { return array_merge($defaults, (array) $atts); }
function get_stylesheet_directory() { return __DIR__ . '/..'; }
function get_stylesheet_directory_uri() { return 'https://example.com/wp-content/themes/child'; }
function wp_register_style($h, $s, $d, $v) {}
function wp_register_script($h, $s, $d, $v, $f) {}
function wp_localize_script($h, $o, $d) {}
function wp_enqueue_style($h) {}
function wp_enqueue_script($h) {}
function wp_create_nonce($a) { return 'nonce123'; }
function wp_nonce_url($u, $a) { return $u . '&_wpnonce=x'; }
function admin_url($p = '') { return 'https://example.com/wp-admin/' . $p; }
function esc_attr($s) { return htmlspecialchars($s, ENT_QUOTES); }
function esc_html($s) { return htmlspecialchars($s, ENT_QUOTES); }
function esc_url($s) { return $s; }
function is_admin() { return false; }
function add_meta_box($id, $t, $cb, $s, $c, $p) {}
// شبیه‌سازی WP-Cron: رویداد بلافاصله اجرا می‌شود
function wp_schedule_single_event($t, $hook, $args = []) {
    if ($hook === 'poolino_dispatch_lead') { poolino_dispatch_lead($args[0]); }
    return true;
}
function spawn_cron() {}

// ---- لود ماژول ---------------------------------------------------------
require __DIR__ . '/../includes/poolino/poolino-loader.php';
echo "loader OK\n";

function reset_state() {
    $GLOBALS['http_log'] = [];
    $GLOBALS['meta'] = [];
    $GLOBALS['transients'] = [];
    $GLOBALS['json_out'] = null;
}

function submit(array $post) {
    $_POST = $post + ['poolino_website' => ''];
    $_SERVER['REMOTE_ADDR'] = '1.2.3.4';
    try { poolino_handle_submit(); } catch (ExitSim $e) {}
    return $GLOBALS['json_out'];
}

$valid = ['name' => 'علی محمدی', 'phone' => '۰۹۱۲۳۴۵۶۷۸۹', 'city' => 'تهران', 'amount' => '250000000'];

// ---- ۱) رندر شورت‌کد ---------------------------------------------------
$html = call_user_func($GLOBALS['shortcodes']['poolino_loan_form'], ['default' => '250000000']);
assert(strpos($html, 'poolino-form') !== false);
assert(strpos($html, 'poolino-form__error') !== false);
assert(strpos($html, 'poolino-form__consent') !== false);
echo "1) shortcode render OK\n";

// ---- ۲) مسیر موفق: پاسخ فوری + ارسال پس‌زمینه --------------------------
reset_state();
$out = submit($valid);
assert($out['success'] === true);
assert($out['data']['code'] === 'P-42');
$urls = array_column($GLOBALS['http_log'], 1);
assert(count(preg_grep('/PersonSearch/', $urls)) === 1, 'must search for existing contact');
assert(count(preg_grep('/contact\/save/', $urls)) === 1, 'no duplicate found -> create contact');
assert(count(preg_grep('/deal\/save/', $urls)) === 1);
assert($GLOBALS['meta']['42:_poolino_sms_status'] === 'sent');
assert($GLOBALS['meta']['42:_poolino_didar_status'] === 'registered');
assert($GLOBALS['meta']['42:_poolino_phone'] === '09123456789');
echo "2) happy path OK (code {$out['data']['code']})\n";

// ---- ۳) محدودیت شماره: همان شماره دوباره = 429 --------------------------
$out = submit($valid); // transients نگه داشته شده
assert($out['success'] === false && $out['code'] === 429);
echo "3) phone cooldown OK: {$out['data']['message']}\n";

// شماره متفاوت باید عبور کند
$out = submit(['name' => 'رضا احمدی', 'phone' => '09355555555', 'city' => 'شیراز', 'amount' => '100000000'] );
assert($out['success'] === true);
echo "3b) different phone passes OK\n";

// ---- ۴) بدون مخاطب تکراری: مخاطب موجود در دیدار → contact/save صدا زده نشود
reset_state();
$GLOBALS['didar_existing_contact'] = ['Id' => 'existing-contact-1', 'MobilePhone' => '09123456789'];
$out = submit($valid);
$urls = array_column($GLOBALS['http_log'], 1);
assert(count(preg_grep('/contact\/save/', $urls)) === 0, 'existing contact must be reused');
assert($GLOBALS['meta']['42:_poolino_didar_contact_id'] === 'existing-contact-1');
assert($GLOBALS['meta']['42:_poolino_didar_status'] === 'registered');
$GLOBALS['didar_existing_contact'] = null;
echo "4) didar dedupe OK (reused existing contact)\n";

// ---- ۵) ارسال مجدد idempotent: پیامکِ ارسال‌شده دوباره نمی‌رود ----------
$before = count(preg_grep('/kavenegar/', array_column($GLOBALS['http_log'], 1)));
poolino_dispatch_lead(42); // retry
$after = count(preg_grep('/kavenegar/', array_column($GLOBALS['http_log'], 1)));
assert($before === $after, 'sent SMS must not be resent on retry');
echo "5) retry idempotent OK\n";

// ---- ۶) نام بدون حرف رد شود ---------------------------------------------
reset_state();
foreach (['123', '12علی', 'ع ل', '...'] as $bad_name) {
    $GLOBALS['json_out'] = null;
    $out = submit(['name' => $bad_name] + $valid);
    assert($out['success'] === false && isset($out['data']['fields']['name']), "name '$bad_name' must fail");
}
echo "6) invalid names rejected OK\n";

// ---- ۷) فرمت‌های شماره --------------------------------------------------
foreach ([
    '9010742410'       => '09010742410',
    '989010742410'     => '09010742410',
    '09010742410'      => '09010742410',
    '+98 901-074-2410' => '09010742410',
    '00989010742410'   => '09010742410',
    '۹۸۹۰۱۰۷۴۲۴۱۰'     => '09010742410',
] as $in => $expected) {
    reset_state();
    $out = submit(['phone' => $in] + $valid);
    assert($out['success'] === true, "phone $in should pass");
    assert($GLOBALS['meta']['42:_poolino_phone'] === $expected, "phone $in normalized wrong");
}
foreach (['0912345', '99010742410', '979010742410', '091234567890'] as $bad) {
    reset_state();
    $out = submit(['phone' => $bad] + $valid);
    assert($out['success'] === false, "phone $bad should fail");
}
echo "7) phone formats OK\n";

// ---- ۸) Honeypot: بدون هیچ فراخوانی خارجی --------------------------------
reset_state();
$out = submit($valid + ['poolino_website' => 'spam']);
// چون union arrays کلید تکراری را از سمت چپ نگه می‌دارد، صریح ست می‌کنیم:
$_POST['poolino_website'] = 'spam';
reset_state();
$_POST = array_merge($valid, ['poolino_website' => 'spam']);
try { poolino_handle_submit(); } catch (ExitSim $e) {}
assert($GLOBALS['json_out']['success'] === true);
assert(count($GLOBALS['http_log']) === 0, 'honeypot must not trigger HTTP calls');
echo "8) honeypot OK\n";

echo "\nALL TESTS PASSED ✅\n";
