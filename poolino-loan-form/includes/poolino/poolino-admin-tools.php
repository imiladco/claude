<?php

/**
 * Poolino — صفحه «تست اتصال‌ها» در پیشخوان وردپرس
 * File: includes/poolino/poolino-admin-tools.php (در child theme)
 *
 * مخصوص هاست اشتراکی بدون ترمینال: کلید کاوه‌نگار و دیدار را با یک کلیک
 * از پیشخوان تست می‌کند (فقط برای مدیر سایت).
 *
 * منو: درخواست‌های تسهیلات ← تست اتصال‌ها
 */

if (!defined('ABSPATH')) {
    exit;
}

function poolino_admin_tools_menu()
{
    add_submenu_page(
        'edit.php?post_type=poolino_request',
        'تست اتصال‌های پولینو',
        'تست اتصال‌ها',
        'manage_options',
        'poolino-tools',
        'poolino_render_admin_tools'
    );
}
add_action('admin_menu', 'poolino_admin_tools_menu');

/**
 * نمایش امن کلید: فقط ۴ کاراکتر اول + طول.
 */
function poolino_mask_key($key)
{
    $key = (string) $key;
    $len = strlen($key);
    if ($len === 0) {
        return '— خالی —';
    }
    return substr($key, 0, 4) . '…' . ' (طول: ' . $len . ')';
}

/**
 * تست کلید دیدار با یک جستجوی خالی (چیزی در CRM ثبت نمی‌شود).
 *
 * @return array{ok:bool,title:string,detail:string}
 */
function poolino_test_didar_key()
{
    $api_key = defined('POOLINO_DIDAR_API_KEY') ? trim(POOLINO_DIDAR_API_KEY) : '';

    if ($api_key === '' || $api_key === 'YOUR-DIDAR-API-KEY') {
        return array(
            'ok'     => false,
            'title'  => 'کلید دیدار تنظیم نشده است',
            'detail' => 'در فایل poolino-config.php مقدار POOLINO_DIDAR_API_KEY هنوز placeholder است. کلید واقعی را جایگزین کنید.',
        );
    }

    $url = rtrim(POOLINO_DIDAR_BASE_URL, '/') . '/contact/PersonSearch?apikey=' . rawurlencode($api_key);

    $response = wp_remote_post($url, array(
        'timeout'   => 20,
        'sslverify' => POOLINO_SSLVERIFY,
        'headers'   => array('Content-Type' => 'application/json; charset=utf-8'),
        'body'      => wp_json_encode(array('Criteria' => new stdClass(), 'From' => 0, 'Limit' => 1)),
    ));

    if (is_wp_error($response)) {
        return array(
            'ok'     => false,
            'title'  => 'خطای اتصال به دیدار',
            'detail' => $response->get_error_message()
                . ' — اگر Timeout است، احتمالاً IP سرور هاست شما به app.didar.me دسترسی ندارد؛ از پشتیبانی هاست بپرسید.',
        );
    }

    $code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);

    if ($code === 200 && strpos($body, 'Response') !== false) {
        return array(
            'ok'     => true,
            'title'  => 'کلید دیدار معتبر است ✅',
            'detail' => 'اتصال و احراز هویت برقرار شد؛ ثبت مخاطب/معامله باید کار کند.',
        );
    }

    if ($code === 401 || $code === 403) {
        return array(
            'ok'     => false,
            'title'  => "دیدار کلید را نپذیرفت (HTTP {$code})",
            'detail' => 'چک‌لیست: ۱) کلید حتماً از مسیر «تنظیمات ← اتصال به سرورهای دیگر ← اتصال به دیدار ← ایجاد API جدید» ساخته شده باشد '
                . '(توکن وب‌هوک/فرم‌ساز کار نمی‌کند) ۲) کلید کامل و بدون فاصله کپی شده باشد '
                . '۳) پلن (اشتراک) دیدار شما دسترسی API داشته باشد — از پشتیبانی دیدار استعلام بگیرید.',
        );
    }

    return array(
        'ok'     => false,
        'title'  => "پاسخ غیرمنتظره از دیدار (HTTP {$code})",
        'detail' => 'بدنه پاسخ: ' . esc_html(mb_substr($body, 0, 300)),
    );
}

/**
 * تست کلید کاوه‌نگار با متد account/info (پیامکی ارسال نمی‌شود).
 *
 * @return array{ok:bool,title:string,detail:string}
 */
function poolino_test_kavenegar_key()
{
    $api_key = defined('POOLINO_KAVENEGAR_API_KEY') ? trim(POOLINO_KAVENEGAR_API_KEY) : '';

    if ($api_key === '' || $api_key === 'YOUR-KAVENEGAR-API-KEY') {
        return array(
            'ok'     => false,
            'title'  => 'کلید کاوه‌نگار تنظیم نشده است',
            'detail' => 'در فایل poolino-config.php مقدار POOLINO_KAVENEGAR_API_KEY هنوز placeholder است. کلید واقعی را جایگزین کنید.',
        );
    }

    $response = wp_remote_get("https://api.kavenegar.com/v1/{$api_key}/account/info.json", array(
        'timeout'   => 20,
        'sslverify' => POOLINO_SSLVERIFY,
    ));

    if (is_wp_error($response)) {
        return array(
            'ok'     => false,
            'title'  => 'خطای اتصال به کاوه‌نگار',
            'detail' => $response->get_error_message()
                . ' — اگر Timeout است، احتمالاً IP سرور به api.kavenegar.com دسترسی ندارد.',
        );
    }

    $body   = json_decode(wp_remote_retrieve_body($response), true);
    $status = isset($body['return']['status']) ? (int) $body['return']['status'] : 0;

    if ($status === 200) {
        $credit = isset($body['entries']['remaincredit']) ? number_format_i18n($body['entries']['remaincredit']) : '؟';
        return array(
            'ok'     => true,
            'title'  => 'کلید کاوه‌نگار معتبر است ✅',
            'detail' => "اعتبار باقیمانده حساب: {$credit} ریال. برای تست کامل، از فرم «ارسال پیامک آزمایشی» پایین استفاده کنید.",
        );
    }

    $message = isset($body['return']['message']) ? $body['return']['message'] : 'بدون پیام';
    return array(
        'ok'     => false,
        'title'  => "کاوه‌نگار کلید را نپذیرفت (status={$status})",
        'detail' => $message,
    );
}

/**
 * فهرست کاریزها و مراحل دیدار + مرحله‌ای که معامله‌های جدید به آن می‌روند.
 * (کش مرحله را هم تازه می‌کند.)
 *
 * @return array{ok:bool,title:string,detail:string}
 */
function poolino_show_didar_stages()
{
    $pipelines = poolino_didar_request('pipeline/list/0', array());

    if (!is_array($pipelines)) {
        return array(
            'ok'     => false,
            'title'  => 'دریافت فهرست کاریزها ناموفق بود',
            'detail' => 'ابتدا «تست کلید دیدار» را بزنید؛ اگر کلید سالم است، جزئیات در error_log ثبت شده.',
        );
    }

    $active = poolino_didar_get_stage_id(true); // تازه‌سازی کش

    $html = '<table class="widefat striped" style="max-width:720px;margin-top:8px">'
        . '<thead><tr><th>کاریز</th><th>مرحله</th><th>شناسه (PipelineStageId)</th><th></th></tr></thead><tbody>';

    foreach ($pipelines as $pipeline) {
        if (!is_array($pipeline) || empty($pipeline['Stages'])) {
            continue;
        }
        foreach ($pipeline['Stages'] as $stage) {
            $is_active = (isset($stage['Id']) && $stage['Id'] === $active);
            $html .= '<tr>'
                . '<td>' . esc_html($pipeline['Title']) . '</td>'
                . '<td>' . esc_html($stage['Title']) . '</td>'
                . '<td><code>' . esc_html($stage['Id']) . '</code></td>'
                . '<td>' . ($is_active ? '← معامله‌های جدید اینجا ثبت می‌شوند ✅' : '') . '</td>'
                . '</tr>';
        }
    }
    $html .= '</tbody></table>'
        . '<p>برای انتخاب مرحله‌ای دیگر، شناسه‌اش را در poolino-config.php بگذارید: '
        . '<code>define(\'POOLINO_DIDAR_PIPELINE_STAGE_ID\', \'شناسه\');</code></p>';

    return array(
        'ok'     => ($active !== ''),
        'title'  => ($active !== '') ? 'کاریزها و مراحل دیدار' : 'هیچ مرحله‌ای پیدا نشد — در دیدار یک کاریز معامله بسازید',
        'detail' => $html,
    );
}

/**
 * فهرست کاربران دیدار با شناسه — برای انتخاب مسئول (OwnerId) سرنخ‌ها.
 *
 * @return array{ok:bool,title:string,detail:string}
 */
function poolino_show_didar_users()
{
    $users = poolino_didar_request('User/List', array());

    if (!is_array($users)) {
        return array(
            'ok'     => false,
            'title'  => 'دریافت فهرست کاربران ناموفق بود',
            'detail' => 'ابتدا «تست کلید دیدار» را بزنید؛ اگر کلید سالم است، جزئیات در error_log ثبت شده.',
        );
    }

    $active = defined('POOLINO_DIDAR_OWNER_ID') ? POOLINO_DIDAR_OWNER_ID : '';

    $html = '<table class="widefat striped" style="max-width:720px;margin-top:8px">'
        . '<thead><tr><th>نام</th><th>ایمیل</th><th>شناسه (OwnerId)</th><th></th></tr></thead><tbody>';

    foreach ($users as $user) {
        if (!is_array($user)) {
            continue;
        }
        // شناسه مسئول همان فیلد UserId است (نه Id) — معامله‌های دیدار
        // مقدار OwnerId را با UserId کاربر پر می‌کنند
        $owner_id = isset($user['UserId']) ? $user['UserId'] : '';
        $usable   = ($owner_id !== '' && $owner_id !== '00000000-0000-0000-0000-000000000000');

        $is_active = ($usable && $owner_id === $active);
        $html .= '<tr>'
            . '<td>' . esc_html(isset($user['DisplayName']) ? $user['DisplayName'] : '-') . '</td>'
            . '<td>' . esc_html(isset($user['UserName']) ? $user['UserName'] : '-') . '</td>'
            . '<td>' . ($usable ? '<code>' . esc_html($owner_id) . '</code>' : '— (دعوت هنوز پذیرفته نشده)') . '</td>'
            . '<td>' . ($is_active ? '← مسئول فعلی سرنخ‌ها ✅' : '') . '</td>'
            . '</tr>';
    }
    $html .= '</tbody></table>'
        . '<p>شناسه کاربری که با آن وارد پنل دیدار می‌شوید را در poolino-config.php بگذارید تا '
        . 'مخاطب‌ها و معامله‌های فرم به نام او ثبت شوند و در پنل ببینیدشان: '
        . '<code>define(\'POOLINO_DIDAR_OWNER_ID\', \'شناسه\');</code></p>';

    return array(
        'ok'     => true,
        'title'  => 'کاربران دیدار',
        'detail' => $html,
    );
}

/**
 * حذف کامل داده‌های ماژول (معادل uninstall برای ماژول داخل پوسته).
 *
 * @return array{ok:bool,title:string,detail:string}
 */
function poolino_cleanup_all_data()
{
    $deleted = 0;

    do {
        $batch = get_posts(array(
            'post_type'   => 'poolino_request',
            'post_status' => 'any',
            'numberposts' => 100,
            'fields'      => 'ids',
        ));
        foreach ($batch as $post_id) {
            wp_delete_post($post_id, true);
            $deleted++;
        }
    } while (count($batch) === 100);

    delete_option('poolino_didar_stage_id');
    delete_option('poolino_db_version');
    delete_transient('poolino_sweep_lock');
    wp_clear_scheduled_hook('poolino_queue_sweep');
    wp_clear_scheduled_hook('poolino_dispatch_lead');

    return array(
        'ok'     => true,
        'title'  => 'داده‌های ماژول حذف شد',
        'detail' => "{$deleted} درخواست به‌همراه optionها و زمان‌بندی‌های کرون حذف شدند. "
            . 'برای حذف کامل، فایل‌های ماژول و خط require در functions.php را هم بردارید. '
            . '(کلیدهای API داخل poolino-config.php دست نخورده‌اند.)',
    );
}

/**
 * رندر صفحه و پردازش دکمه‌های تست.
 */
function poolino_render_admin_tools()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $results = array();

    if (!empty($_POST['poolino_tool'])) {
        check_admin_referer('poolino_tools');
        $tool = sanitize_key(wp_unslash($_POST['poolino_tool']));

        if ($tool === 'cleanup' && !empty($_POST['confirm_cleanup'])) {
            $results[] = poolino_cleanup_all_data();
        } elseif ($tool === 'didar') {
            $results[] = poolino_test_didar_key();
        } elseif ($tool === 'stages') {
            $results[] = poolino_show_didar_stages();
        } elseif ($tool === 'users') {
            $results[] = poolino_show_didar_users();
        } elseif ($tool === 'kavenegar') {
            $results[] = poolino_test_kavenegar_key();
        } elseif ($tool === 'sms') {
            $name   = isset($_POST['test_name']) ? sanitize_text_field(wp_unslash($_POST['test_name'])) : 'تست پولینو';
            $mobile = isset($_POST['test_mobile']) ? preg_replace('/\D/', '', poolino_normalize_digits(sanitize_text_field(wp_unslash($_POST['test_mobile'])))) : '';

            if (!preg_match('/^09\d{9}$/', $mobile)) {
                $results[] = array('ok' => false, 'title' => 'شماره نامعتبر', 'detail' => 'شماره موبایل را به شکل 09123456789 وارد کنید.');
            } else {
                $sent = poolino_send_submit_sms($name, $mobile);
                $results[] = $sent
                    ? array('ok' => true, 'title' => 'پیامک آزمایشی ارسال شد ✅', 'detail' => "قالب «" . POOLINO_SMS_TEMPLATE . "» به {$mobile} ارسال شد.")
                    : array('ok' => false, 'title' => 'ارسال پیامک ناموفق بود', 'detail' => 'جزئیات (کد خطای کاوه‌نگار) در error_log ثبت شد. اگر خطا 431 است، قالب را با %token10 بسازید و POOLINO_SMS_TOKEN_PARAM را token10 کنید. اگر 424 است، قالبی به نام «' . POOLINO_SMS_TEMPLATE . '» در پنل کاوه‌نگار وجود ندارد یا تایید نشده.');
            }
        }
    }

    $kavenegar_key = defined('POOLINO_KAVENEGAR_API_KEY') ? trim(POOLINO_KAVENEGAR_API_KEY) : '';
    $didar_key     = defined('POOLINO_DIDAR_API_KEY') ? trim(POOLINO_DIDAR_API_KEY) : '';
    $kavenegar_set = ($kavenegar_key !== '' && $kavenegar_key !== 'YOUR-KAVENEGAR-API-KEY');
    $didar_set     = ($didar_key !== '' && $didar_key !== 'YOUR-DIDAR-API-KEY');
    ?>
    <div class="wrap" dir="rtl">
        <h1>تست اتصال‌های پولینو</h1>

        <?php foreach ($results as $r) : ?>
            <div class="notice <?php echo $r['ok'] ? 'notice-success' : 'notice-error'; ?>" style="padding:12px">
                <strong><?php echo esc_html($r['title']); ?></strong>
                <p style="margin:6px 0 0"><?php echo wp_kses_post($r['detail']); ?></p>
            </div>
        <?php endforeach; ?>

        <h2>وضعیت تنظیمات (poolino-config.php)</h2>
        <table class="widefat striped" style="max-width:720px">
            <tbody>
            <tr>
                <td>کلید کاوه‌نگار</td>
                <td><?php echo $kavenegar_set ? '✅ ' . esc_html(poolino_mask_key($kavenegar_key)) : '❌ تنظیم نشده (placeholder)'; ?></td>
            </tr>
            <tr>
                <td>قالب پیامک / پارامتر توکن</td>
                <td><code><?php echo esc_html(POOLINO_SMS_TEMPLATE); ?></code> / <code>%<?php echo esc_html(POOLINO_SMS_TOKEN_PARAM); ?></code></td>
            </tr>
            <tr>
                <td>کلید دیدار</td>
                <td><?php echo $didar_set ? '✅ ' . esc_html(poolino_mask_key($didar_key)) : '❌ تنظیم نشده (placeholder)'; ?></td>
            </tr>
            </tbody>
        </table>

        <h2>تست‌ها</h2>
        <p>هیچ‌کدام از دو تست اول چیزی ثبت یا ارسال نمی‌کنند؛ فقط اعتبار کلید را می‌سنجند.</p>

        <form method="post" style="display:inline-block;margin-left:8px">
            <?php wp_nonce_field('poolino_tools'); ?>
            <input type="hidden" name="poolino_tool" value="kavenegar">
            <button class="button button-primary">تست کلید کاوه‌نگار</button>
        </form>

        <form method="post" style="display:inline-block;margin-left:8px">
            <?php wp_nonce_field('poolino_tools'); ?>
            <input type="hidden" name="poolino_tool" value="didar">
            <button class="button button-primary">تست کلید دیدار</button>
        </form>

        <form method="post" style="display:inline-block;margin-left:8px">
            <?php wp_nonce_field('poolino_tools'); ?>
            <input type="hidden" name="poolino_tool" value="stages">
            <button class="button">کاریزها و مراحل دیدار</button>
        </form>

        <form method="post" style="display:inline-block">
            <?php wp_nonce_field('poolino_tools'); ?>
            <input type="hidden" name="poolino_tool" value="users">
            <button class="button">کاربران دیدار</button>
        </form>

        <h2 style="margin-top:28px">منطقه خطر</h2>
        <p>حذف همه درخواست‌ها + تنظیمات ذخیره‌شده + زمان‌بندی‌های کرون این ماژول. برگشت‌پذیر نیست.</p>
        <form method="post" onsubmit="return confirm('همه درخواست‌های تسهیلات برای همیشه حذف می‌شوند. مطمئن هستید؟');">
            <?php wp_nonce_field('poolino_tools'); ?>
            <input type="hidden" name="poolino_tool" value="cleanup">
            <label style="display:block;margin-bottom:8px">
                <input type="checkbox" name="confirm_cleanup" value="1" required>
                می‌دانم همه داده‌های ماژول حذف می‌شود
            </label>
            <button class="button" style="border-color:#d63638;color:#d63638">🗑 حذف کامل داده‌های ماژول</button>
        </form>

        <h2 style="margin-top:28px">ارسال پیامک آزمایشی</h2>
        <p>یک پیامک واقعی با قالب <code><?php echo esc_html(POOLINO_SMS_TEMPLATE); ?></code> ارسال می‌کند (از اعتبار حساب کم می‌شود).</p>
        <form method="post">
            <?php wp_nonce_field('poolino_tools'); ?>
            <input type="hidden" name="poolino_tool" value="sms">
            <input type="text" name="test_name" placeholder="نام و نام خانوادگی تست" value="علی محمدی">
            <input type="text" name="test_mobile" placeholder="09123456789" style="direction:ltr">
            <button class="button">ارسال پیامک آزمایشی</button>
        </form>
    </div>
    <?php
}
