<?php
/**
 * Poolino — تست حالت strict: مرحله کاریز تنظیم نشده = blocked_config
 *
 * اجرا:  php -d zend.assertions=1 -d assert.exception=1 tests/wp-stub-blocked-test.php
 *
 * جدا از تست اصلی است چون POOLINO_DIDAR_PIPELINE_STAGE_ID باید تعریف‌نشده
 * بماند (ثابت‌ها در یک پروسه قابل تغییر نیستند).
 */

error_reporting(E_ALL);

define('ABSPATH', '/tmp/');
define('WP_DEBUG', true);
define('MINUTE_IN_SECONDS', 60);
define('POOLINO_KAVENEGAR_API_KEY', 'TEST-KAVE-KEY');
define('POOLINO_DIDAR_API_KEY', 'TEST-DIDAR-KEY');
// عمداً: POOLINO_DIDAR_PIPELINE_STAGE_ID تعریف نمی‌شود؛ STAGE_AUTO هم پیش‌فرض false

$GLOBALS['http_log'] = [];
$GLOBALS['meta'] = [];
$GLOBALS['posts'] = [];
$GLOBALS['next_id'] = 42;
$GLOBALS['transients'] = [];
$GLOBALS['options'] = [];
$GLOBALS['scheduled'] = [];
$GLOBALS['json_out'] = null;

// همان استاب‌های تست اصلی
function wp_remote_get($url, $args = []) {
    $GLOBALS['http_log'][] = ['GET', $url];
    return ['body' => json_encode(['return' => ['status' => 200, 'message' => 'ok']]), 'response' => ['code' => 200]];
}
function wp_remote_post($url, $args = []) {
    $GLOBALS['http_log'][] = ['POST', $url, $args];
    return ['body' => json_encode(['Response' => ['Id' => 'fake']]), 'response' => ['code' => 200]];
}
function wp_remote_retrieve_body($r) { return $r['body']; }
function wp_remote_retrieve_response_code($r) { return $r['response']['code']; }
function is_wp_error($x) { return false; }
function wp_json_encode($d) { return json_encode($d, JSON_UNESCAPED_UNICODE); }
function number_format_i18n($n) { return number_format($n); }
function wp_date($f, $t = null) { return date($f, $t === null ? time() : $t); }
function get_transient($k) { return $GLOBALS['transients'][$k] ?? false; }
function set_transient($k, $v, $ttl) { $GLOBALS['transients'][$k] = $v; }
function delete_transient($k) { unset($GLOBALS['transients'][$k]); }
function get_option($k, $d = false) { return $GLOBALS['options'][$k] ?? $d; }
function update_option($k, $v, $a = false) { $GLOBALS['options'][$k] = $v; }
function delete_option($k) { unset($GLOBALS['options'][$k]); }
function sanitize_text_field($s) { return trim(strip_tags($s)); }
function wp_unslash($s) { return $s; }
function check_ajax_referer($a, $b, $die = true) { return true; }
function wp_send_json_success($d) { $GLOBALS['json_out'] = ['success' => true, 'data' => $d]; throw new ExitSim(); }
function wp_send_json_error($d, $c = 400) { $GLOBALS['json_out'] = ['success' => false, 'data' => $d, 'code' => $c]; throw new ExitSim(); }
class ExitSim extends Exception {}
function wp_insert_post($arr, $wp_error = false) { $id = $GLOBALS['next_id']++; $GLOBALS['posts'][$id] = $arr['post_type']; return $id; }
function get_post($id) { return isset($GLOBALS['posts'][$id]) ? (object) ['ID' => (int) $id, 'post_type' => $GLOBALS['posts'][$id]] : null; }
function update_post_meta($id, $k, $v) { $GLOBALS['meta']["$id:$k"] = $v; }
function delete_post_meta($id, $k) { unset($GLOBALS['meta']["$id:$k"]); }
function get_post_meta($id, $k, $single) { return $GLOBALS['meta']["$id:$k"] ?? ''; }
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
function add_action($h, $f, $p = 10, $n = 1) {}
function add_filter($h, $f, $p = 10, $n = 1) {}
function add_shortcode($tag, $fn) {}
function shortcode_atts($d, $a, $t = '') { return array_merge($d, (array) $a); }
function get_stylesheet_directory() { return __DIR__ . '/..'; }
function get_stylesheet_directory_uri() { return 'https://example.com'; }
function wp_register_style($h, $s, $d, $v) {}
function wp_register_script($h, $s, $d, $v, $f) {}
function wp_localize_script($h, $o, $d) {}
function wp_enqueue_style($h) {}
function wp_enqueue_script($h) {}
function wp_create_nonce($a) { return 'n'; }
function wp_nonce_url($u, $a) { return $u; }
function admin_url($p = '') { return 'https://example.com/wp-admin/' . $p; }
function esc_attr($s) { return htmlspecialchars($s, ENT_QUOTES); }
function esc_html($s) { return htmlspecialchars($s, ENT_QUOTES); }
function esc_url($s) { return $s; }
function is_admin() { return false; }
function current_user_can($cap) { return true; }
function add_meta_box($i, $t, $c, $s, $x, $p) {}
function wp_schedule_single_event($t, $h, $a = []) { return true; }
function wp_next_scheduled($h) { return false; }
function wp_schedule_event($t, $r, $h) { return true; }
function wp_clear_scheduled_hook($h) {}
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


require __DIR__ . '/../includes/poolino/poolino-loader.php';

assert(poolino_didar_stage_configured() === false, 'stage must be unconfigured in this scenario');

// ثبت + جارو
$_POST = ['name' => 'علی محمدی', 'phone' => '09123456789', 'city' => 'تهران', 'amount' => '250000000', 'poolino_website' => ''];
$_SERVER['REMOTE_ADDR'] = '1.1.1.1';
try { poolino_handle_submit(); } catch (ExitSim $e) {}
assert($GLOBALS['json_out']['success'] === true, 'کاربر نباید متوجه مشکل config شود');

poolino_queue_sweep();

assert(($GLOBALS['meta']['42:_poolino_sms_status'] ?? '') === 'sent', 'sms channel must still work');
assert(($GLOBALS['meta']['42:_poolino_didar_status'] ?? '') === 'blocked_config');
assert(($GLOBALS['meta']['42:_poolino_job_status'] ?? '') === 'blocked_config');

$didar_calls = preg_grep('/didar/', array_column($GLOBALS['http_log'], 1));
assert(count($didar_calls) === 0, 'no Didar call may happen without a configured stage');

// جاروی بعدی نباید ردیف blocked را بردارد (config هنوز خالی است)
$GLOBALS['http_log'] = [];
poolino_queue_sweep();
assert(count(preg_grep('/didar/', array_column($GLOBALS['http_log'], 1))) === 0);
assert(($GLOBALS['meta']['42:_poolino_job_status'] ?? '') === 'blocked_config');

// هشدار ادمین باید نمایش داده شود
ob_start();
poolino_stage_config_notice();
$notice = ob_get_clean();
assert(strpos($notice, 'متوقف') !== false && strpos($notice, 'POOLINO_DIDAR_PIPELINE_STAGE_ID') !== false);

echo "BLOCKED-CONFIG TESTS PASSED ✅ (sms sent, didar blocked, admin notice shown)\n";
