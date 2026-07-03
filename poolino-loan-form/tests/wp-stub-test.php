<?php
/**
 * Poolino — تست دودی معماری صف (بدون نیاز به وردپرس واقعی)
 *
 * اجرا:  php -d zend.assertions=1 -d assert.exception=1 tests/wp-stub-test.php
 *
 * سناریوها: ثبت در حالت queue، جاروی صف، قفل صف، backoff و idempotency
 * کانال‌ها، بازیابی timeout، request_id ضد ثبت تکراری، nonce تمیز،
 * مهاجرت دیتابیس، فرمت‌های شماره، cooldown و honeypot.
 */

error_reporting(E_ALL);

define('ABSPATH', '/tmp/');
define('WP_DEBUG', true);
define('MINUTE_IN_SECONDS', 60);
define('POOLINO_KAVENEGAR_API_KEY', 'TEST-KAVE-KEY');
define('POOLINO_DIDAR_API_KEY', 'TEST-DIDAR-KEY');
define('POOLINO_DIDAR_PIPELINE_STAGE_ID', 'stage-configured');

$GLOBALS['http_log'] = [];
$GLOBALS['meta'] = [];
$GLOBALS['posts'] = [];          // id => post_type
$GLOBALS['next_id'] = 42;
$GLOBALS['transients'] = [];
$GLOBALS['options'] = [];
$GLOBALS['scheduled'] = [];      // رویدادهای کرون ثبت‌شده
$GLOBALS['json_out'] = null;
$GLOBALS['sms_fail'] = false;    // شبیه‌سازی خطای کاوه‌نگار
$GLOBALS['nonce_ok'] = true;
$GLOBALS['didar_existing_contact'] = null;

// ---- استاب‌های وردپرس -------------------------------------------------
function wp_remote_get($url, $args = []) {
    $GLOBALS['http_log'][] = ['GET', $url];
    $status = $GLOBALS['sms_fail'] ? 411 : 200;
    return ['body' => json_encode(['return' => ['status' => $status, 'message' => 'stub']]), 'response' => ['code' => 200]];
}
function wp_remote_post($url, $args = []) {
    $GLOBALS['http_log'][] = ['POST', $url, $args];
    if (strpos($url, 'PersonSearch') !== false) {
        $list = $GLOBALS['didar_existing_contact'] ? [$GLOBALS['didar_existing_contact']] : [];
        return ['body' => json_encode(['Response' => ['TotalCount' => count($list), 'List' => $list]]), 'response' => ['code' => 200]];
    }
    if (strpos($url, 'pipeline/list') !== false) {
        $resp = [['Id' => 'pipe-1', 'Title' => 'کاریز', 'Stages' => [['Id' => 'stage-auto', 'Title' => 'اول', 'Index' => 0]], 'Type' => 'Deal']];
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
function wp_date($f, $t = null) { return date($f, $t === null ? time() : $t); }
function get_transient($k) { return $GLOBALS['transients'][$k] ?? false; }
function set_transient($k, $v, $ttl) { $GLOBALS['transients'][$k] = $v; }
function delete_transient($k) { unset($GLOBALS['transients'][$k]); }
function get_option($k, $d = false) { return $GLOBALS['options'][$k] ?? $d; }
function update_option($k, $v, $a = false) { $GLOBALS['options'][$k] = $v; }
function delete_option($k) { unset($GLOBALS['options'][$k]); }
function sanitize_text_field($s) { return trim(preg_replace('/[\r\n\t]+/', ' ', strip_tags($s))); }
function wp_unslash($s) { return $s; }
function check_ajax_referer($a, $b, $die = true) { return $GLOBALS['nonce_ok']; }
function wp_send_json_success($d) { $GLOBALS['json_out'] = ['success' => true, 'data' => $d]; throw new ExitSim(); }
function wp_send_json_error($d, $c = 400) { $GLOBALS['json_out'] = ['success' => false, 'data' => $d, 'code' => $c]; throw new ExitSim(); }
class ExitSim extends Exception {}
function wp_insert_post($arr, $wp_error = false) {
    $id = $GLOBALS['next_id']++;
    $GLOBALS['posts'][$id] = $arr['post_type'];
    return $id;
}
function wp_delete_post($id, $force = false) { unset($GLOBALS['posts'][$id]); }
function get_post($id) {
    if (!isset($GLOBALS['posts'][$id])) { return null; }
    return (object) ['ID' => (int) $id, 'post_type' => $GLOBALS['posts'][$id]];
}
function update_post_meta($id, $k, $v) { $GLOBALS['meta']["$id:$k"] = $v; }
function delete_post_meta($id, $k) { unset($GLOBALS['meta']["$id:$k"]); }
function get_post_meta($id, $k, $single) { return $GLOBALS['meta']["$id:$k"] ?? ''; }
/** موتور کوچک meta_query: پشتیبانی از = ، <= (عددی) و NOT EXISTS با relation AND */
function get_posts($args) {
    $out = [];
    foreach (array_keys($GLOBALS['posts']) as $id) {
        if ($GLOBALS['posts'][$id] !== $args['post_type']) { continue; }
        $match = true;
        foreach (($args['meta_query'] ?? []) as $q) {
            if (!is_array($q) || !isset($q['key'])) { continue; }
            $has = array_key_exists("$id:{$q['key']}", $GLOBALS['meta']);
            $val = $has ? $GLOBALS['meta']["$id:{$q['key']}"] : null;
            $cmp = $q['compare'] ?? '=';
            if ($cmp === 'NOT EXISTS') { if ($has) { $match = false; break; } continue; }
            if (!$has) { $match = false; break; }
            if ($cmp === '=' && (string) $val !== (string) $q['value']) { $match = false; break; }
            if ($cmp === '<=' && !((float) $val <= (float) $q['value'])) { $match = false; break; }
        }
        if ($match) { $out[] = $id; }
    }
    sort($out);
    $limit = $args['numberposts'] ?? -1;
    return $limit > 0 ? array_slice($out, 0, $limit) : $out;
}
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
function current_user_can($cap) { return true; }
function add_meta_box($id, $t, $cb, $s, $c, $p) {}
function wp_schedule_single_event($t, $hook, $args = []) { $GLOBALS['scheduled'][] = [$hook, $args]; return true; }
function wp_next_scheduled($hook) { return false; }
function wp_schedule_event($t, $rec, $hook) { $GLOBALS['scheduled'][] = [$hook, 'recurring:' . $rec]; return true; }
function wp_clear_scheduled_hook($hook) {}
function spawn_cron() {}
function status_header($c) {}

/** استاب $wpdb برای قفل اتمیک (INSERT IGNORE روی options با کلید UNIQUE) */
class WPDB_Stub {
    public $options = 'wp_options';
    public function prepare($query, ...$args) {
        foreach ($args as $a) {
            $query = preg_replace('/%s/', "'" . $a . "'", $query, 1);
        }
        return $query;
    }
    public function query($sql) {
        if (preg_match("/INSERT IGNORE INTO .*VALUES \\('([^']+)', '([^']*)'/", $sql, $m)) {
            if (array_key_exists($m[1], $GLOBALS['options'])) { return 0; } // duplicate key
            $GLOBALS['options'][$m[1]] = $m[2];
            return 1;
        }
        return 0;
    }
}
$GLOBALS['wpdb'] = new WPDB_Stub();


// ---- لود ماژول ---------------------------------------------------------
require __DIR__ . '/../includes/poolino/poolino-loader.php';
echo "loader OK (mode=" . poolino_async_mode() . ")\n";
assert(poolino_async_mode() === 'queue', 'default mode must be queue');

function clear_volatile() {
    $GLOBALS['http_log'] = [];
    $GLOBALS['transients'] = [];
    $GLOBALS['scheduled'] = [];
    $GLOBALS['json_out'] = null;
    foreach (array_keys($GLOBALS['options']) as $k) {
        if (strpos($k, 'poolino_lock_') === 0) { unset($GLOBALS['options'][$k]); }
    }
}
function submit(array $post) {
    $_POST = array_merge(['poolino_website' => ''], $post);
    $_SERVER['REMOTE_ADDR'] = '1.2.3.4';
    try { poolino_handle_submit(); } catch (ExitSim $e) {}
    return $GLOBALS['json_out'];
}
function urls() { return array_column($GLOBALS['http_log'], 1); }
function meta($id, $k) { return $GLOBALS['meta']["$id:$k"] ?? ''; }

$valid = ['name' => 'علی محمدی', 'phone' => '09123456789', 'city' => 'تهران', 'amount' => '250000000'];

// ---- ۱) ثبت در حالت queue: پاسخ فوری، صفر فراخوانی خارجی ---------------
clear_volatile();
$out = submit($valid);
assert($out['success'] === true && $out['data']['code'] === 'P-42');
assert(count($GLOBALS['http_log']) === 0, 'queue mode: web request must make NO external calls');
assert(meta(42, '_poolino_job_status') === 'pending');
assert(meta(42, '_poolino_sms_status') === 'pending');
$kicked = array_column($GLOBALS['scheduled'], 0);
assert(in_array('poolino_queue_sweep', $kicked, true), 'sweep must be kicked');
echo "1) queue submit OK: instant response, zero external calls, job pending\n";

// ---- ۲) جاروی صف: پردازش کامل تا done -----------------------------------
$GLOBALS['http_log'] = [];
poolino_queue_sweep();
assert(meta(42, '_poolino_job_status') === 'done');
assert(meta(42, '_poolino_sms_status') === 'sent');
assert((int) meta(42, '_poolino_sms_sent_at') > 0, 'sms_sent_at must be set');
assert(meta(42, '_poolino_didar_status') === 'registered');
assert((int) meta(42, '_poolino_attempts') === 1);
assert(meta(42, '_poolino_next_retry') === '');
$u = urls();
assert(count(preg_grep('/kavenegar/', $u)) === 1);
assert(count(preg_grep('/PersonSearch/', $u)) === 1);
assert(count(preg_grep('/deal\/save/', $u)) === 1);
assert(count(preg_grep('/pipeline\/list/', $u)) === 0, 'stage from config: no auto-detect call');
echo "2) sweep OK: done after 1 attempt (sms+didar)\n";

// ---- ۳) قفل صف: اجرای همزمان دوم هیچ کاری نمی‌کند ------------------------
clear_volatile();
submit(['phone' => '09351111111'] + $valid); // job جدید 43
$GLOBALS['http_log'] = [];
assert(poolino_acquire_lock('sweep', 120) === true);
assert(poolino_acquire_lock('sweep', 120) === false, 'second acquire must fail (atomic)');
poolino_queue_sweep();
assert(meta(43, '_poolino_job_status') === 'pending', 'locked sweep must not process');
assert(count($GLOBALS['http_log']) === 0);
poolino_release_lock('sweep');
assert(poolino_acquire_lock('sweep', 120) === true, 'acquire after release');
// تصاحب قفل مرده
$GLOBALS['options']['poolino_lock_sweep'] = (string) (time() - 999);
assert(poolino_acquire_lock('sweep', 120) === true, 'stale lock takeover');
poolino_release_lock('sweep');
echo "3) atomic sweep lock OK: acquire/duplicate/release/takeover\n";

// ---- ۴) خطای کانال + backoff + idempotency در retry ----------------------
$GLOBALS['sms_fail'] = true;
poolino_queue_sweep(); // پردازش 43: پیامک fail، دیدار OK
assert(meta(43, '_poolino_job_status') === 'failed');
assert(meta(43, '_poolino_sms_status') === 'failed');
assert(meta(43, '_poolino_didar_status') === 'registered', 'didar channel independent of sms');
assert((int) meta(43, '_poolino_attempts') === 1);
$next = (int) meta(43, '_poolino_next_retry');
assert($next > time() && $next <= time() + 61, 'backoff #1 = 60s');

$GLOBALS['http_log'] = [];
poolino_queue_sweep(); // هنوز زمان retry نرسیده
assert(count($GLOBALS['http_log']) === 0, 'must respect next_retry');

$GLOBALS['sms_fail'] = false;
update_post_meta(43, '_poolino_next_retry', time() - 1);
$GLOBALS['http_log'] = [];
poolino_queue_sweep(); // retry: فقط پیامک — دیدار نباید تکرار شود
assert(meta(43, '_poolino_job_status') === 'done');
$u = urls();
assert(count(preg_grep('/kavenegar/', $u)) === 1, 'sms retried once');
assert(count(preg_grep('/deal\/save|PersonSearch|contact\/save/', $u)) === 0, 'didar must NOT repeat on retry');
echo "4) backoff + per-channel idempotency OK\n";

// ---- ۵) بازیابی timeout: job گیرکرده دوباره صف می‌شود --------------------
clear_volatile();
submit(['phone' => '09352222222'] + $valid); // job 44
update_post_meta(44, '_poolino_job_status', 'processing');
update_post_meta(44, '_poolino_processing_started', time() - 400);
$GLOBALS['http_log'] = [];
poolino_queue_sweep();
assert(meta(44, '_poolino_job_status') === 'done', 'stuck job must be recovered and processed');
echo "5) timeout recovery OK\n";

// ---- ۵ب) dead-letter: بعد از سقف تلاش، از چرخه خودکار خارج می‌شود --------
clear_volatile();
submit(['phone' => '09356666666'] + $valid); // job جدید
$dead_id = (int) str_replace('P-', '', $GLOBALS['json_out']['data']['code']);
update_post_meta($dead_id, '_poolino_attempts', poolino_queue_max_attempts() - 1);
$GLOBALS['sms_fail'] = true;
update_post_meta($dead_id, '_poolino_didar_status', 'registered'); // فقط کانال پیامک بماند
poolino_queue_sweep();
assert(meta($dead_id, '_poolino_job_status') === 'dead', 'must become dead at max attempts');
assert(meta($dead_id, '_poolino_next_retry') === '', 'dead has no auto retry');
assert(strpos(meta($dead_id, '_poolino_last_error'), 'پیامک') !== false, 'last_error recorded');
$GLOBALS['http_log'] = [];
poolino_queue_sweep();
assert(count($GLOBALS['http_log']) === 0, 'sweep must never pick dead jobs');
// «ارسال مجدد» دستی: ریست تلاش‌ها + پردازش
$GLOBALS['sms_fail'] = false;
update_post_meta($dead_id, '_poolino_attempts', 0);
delete_post_meta($dead_id, '_poolino_next_retry');
poolino_process_lead($dead_id);
assert(meta($dead_id, '_poolino_job_status') === 'done');
assert(meta($dead_id, '_poolino_last_error') === '', 'last_error cleared on success');
echo "5b) dead-letter + manual resurrect OK\n";

// ---- ۵ج) مبلغ دستکاری‌شده reject می‌شود، clamp نه -------------------------
clear_volatile();
$out = submit(['phone' => '09357777777', 'amount' => '999999999999'] + $valid);
assert($out['success'] === false && isset($out['data']['fields']['amount']), 'tampered amount must be rejected');
$out = submit(['phone' => '09357777777', 'amount' => '1000'] + $valid);
assert($out['success'] === false && isset($out['data']['fields']['amount']));
echo "5c) tampered amount rejected OK\n";

// ---- ۵د) مسیر سریع پیامک: فوری می‌رود، دیدار در صف می‌ماند، تکرار نمی‌شود --
clear_volatile();
submit(['phone' => '09358888888'] + $valid);
$fast_id = (int) str_replace('P-', '', $GLOBALS['json_out']['data']['code']);
$GLOBALS['http_log'] = [];
poolino_dispatch_sms_now($fast_id); // شبیه‌سازی بعد از fastcgi_finish_request
assert(meta($fast_id, '_poolino_sms_status') === 'sent', 'sms must be sent instantly');
assert(count(preg_grep('/kavenegar/', urls())) === 1);
assert(count(preg_grep('/didar/', urls())) === 0, 'didar must stay queued');
assert(meta($fast_id, '_poolino_job_status') === 'pending', 'job stays pending for didar');
$GLOBALS['http_log'] = [];
poolino_queue_sweep(); // جارو: فقط دیدار، بدون پیامک دوباره
assert(meta($fast_id, '_poolino_job_status') === 'done');
assert(count(preg_grep('/kavenegar/', urls())) === 0, 'no duplicate SMS from sweep');
assert(count(preg_grep('/deal\/save/', urls())) === 1);
echo "5d) SMS fast-path OK: instant sms, didar queued, no duplicates\n";

// ---- ۶) request_id: ثبت تکراری دفع می‌شود --------------------------------
clear_volatile();
$rid = 'req-abcdef1234567890';
$out1 = submit(['phone' => '09353333333', 'request_id' => $rid] + $valid); // 45
$posts_before = count($GLOBALS['posts']);
$out2 = submit(['phone' => '09353333333', 'request_id' => $rid] + $valid);
assert($out2['success'] === true && $out2['data']['code'] === $out1['data']['code'], 'same response for same request_id');
assert(count($GLOBALS['posts']) === $posts_before, 'no duplicate lead for same request_id');
echo "6) request_id dedupe OK ({$out1['data']['code']})\n";

// ---- ۷) nonce نامعتبر: JSON تمیز با کد مشخص ------------------------------
clear_volatile();
$GLOBALS['nonce_ok'] = false;
$out = submit($valid);
assert($out['success'] === false && $out['code'] === 403 && $out['data']['code'] === 'bad_nonce');
$GLOBALS['nonce_ok'] = true;
echo "7) clean nonce error OK: {$out['data']['message']}\n";

// ---- ۸) blocked_config دوباره برداشته می‌شود (مرحله اینجا تنظیم است) ------
clear_volatile();
submit(['phone' => '09354444444'] + $valid); // 46
update_post_meta(46, '_poolino_job_status', 'blocked_config');
update_post_meta(46, '_poolino_didar_status', 'blocked_config');
poolino_queue_sweep();
assert(meta(46, '_poolino_job_status') === 'done', 'blocked rows picked up once stage configured');
echo "8) blocked_config pickup OK\n";

// ---- ۹) مهاجرت v2: ردیف‌های قدیمی job_status می‌گیرند --------------------
$legacy_done = wp_insert_post(['post_type' => 'poolino_request']);
update_post_meta($legacy_done, '_poolino_sms_status', 'sent');
update_post_meta($legacy_done, '_poolino_didar_status', 'registered');
$legacy_fail = wp_insert_post(['post_type' => 'poolino_request']);
update_post_meta($legacy_fail, '_poolino_sms_status', 'failed');
poolino_maybe_migrate();
assert(meta($legacy_done, '_poolino_job_status') === 'done');
assert(meta($legacy_fail, '_poolino_job_status') === 'failed');
assert((int) get_option('poolino_db_version') === POOLINO_DB_VERSION);
echo "9) db migration OK\n";

// ---- ۱۰) cooldown شماره + نام نامعتبر + honeypot + فرمت شماره -------------
clear_volatile();
$out = submit(['phone' => '09355555555'] + $valid);
assert($out['success'] === true);
$out = submit(['phone' => '09355555555'] + $valid);
assert($out['success'] === false && $out['code'] === 429);

foreach (['123', 'ع ل', '...'] as $bad_name) {
    clear_volatile();
    $out = submit(['name' => $bad_name] + $valid);
    assert($out['success'] === false && isset($out['data']['fields']['name']), "name '$bad_name' must fail");
}

clear_volatile();
$out = submit($valid + ['poolino_website' => 'spam']);
$_POST = array_merge($valid, ['poolino_website' => 'spam']);
clear_volatile();
try { poolino_handle_submit(); } catch (ExitSim $e) {}
assert($GLOBALS['json_out']['success'] === true && count($GLOBALS['http_log']) === 0);

foreach (['9010742410' => '09010742410', '989010742410' => '09010742410', '۹۸۹۰۱۰۷۴۲۴۱۰' => '09010742410'] as $in => $expected) {
    clear_volatile();
    $out = submit(['phone' => $in] + $valid);
    assert($out['success'] === true, "phone $in should pass");
    $pid = (int) str_replace('P-', '', $out['data']['code']);
    assert(meta($pid, '_poolino_phone') === $expected, "phone $in normalized wrong");
}
echo "10) cooldown / names / honeypot / phone formats OK\n";

echo "\nALL QUEUE TESTS PASSED ✅\n";
