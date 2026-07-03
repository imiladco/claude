<?php

/**
 * Poolino — صف ارسال پیامک و ثبت دیدار
 * File: includes/poolino/poolino-dispatch.php (در child theme)
 *
 * معماری: هر درخواست یک «job» است روی همان CPT با متاهای:
 *   _poolino_job_status         pending | processing | done | failed | blocked_config
 *   _poolino_attempts           تعداد تلاش‌ها
 *   _poolino_next_retry         زمان تلاش بعدی (timestamp؛ خالی = دستی)
 *   _poolino_processing_started زمان شروع پردازش (برای بازیابی timeout)
 *   _poolino_sms_status / _poolino_sms_sent_at   وضعیت مستقل کانال پیامک
 *   _poolino_didar_status / _poolino_didar_deal_id  وضعیت مستقل کانال دیدار
 *
 * جاروی صف (poolino_queue_sweep) هر دقیقه با WP-Cron اجرا می‌شود:
 * قفل سراسری، سقف batch، backoff نمایی، بازیابی jobهای گیرکرده.
 *
 * ملاحظه مقیاس: این صف بر post_meta است — برای هاست اشتراکی و حجم کم/متوسط
 * مناسب است؛ برای حجم سنگین به custom table یا Action Scheduler مهاجرت کنید
 * (فقط بدنه همین فایل عوض می‌شود، رابط poolino_process_lead ثابت می‌ماند).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * قفل اتمیک به سبک WP_Upgrader::create_lock — بر پایه INSERT IGNORE روی
 * wp_options که ایندکس UNIQUE دارد؛ برخلاف transient در برابر race امن است.
 *
 * @param string $name    نام قفل (بدون پیشوند)
 * @param int    $timeout عمر قفل (ثانیه) — قفل مرده بعد از آن قابل تصاحب است
 * @return bool
 */
function poolino_acquire_lock($name, $timeout)
{
    global $wpdb;
    $option = 'poolino_lock_' . $name;

    $acquired = $wpdb->query($wpdb->prepare(
        "INSERT IGNORE INTO `{$wpdb->options}` (`option_name`, `option_value`, `autoload`) VALUES (%s, %s, 'no')",
        $option,
        (string) time()
    ));

    if ($acquired) {
        return true;
    }

    // قفل موجود ولی منقضی (پروسه صاحبش مرده) → تصاحب
    $stored = (int) get_option($option, 0);
    if ($stored > 0 && $stored < time() - $timeout) {
        update_option($option, (string) time(), false);
        return true;
    }

    return false;
}

function poolino_release_lock($name)
{
    delete_option('poolino_lock_' . $name);
}

/** فاصله تلاش‌های مجدد (ثانیه): ۱ دقیقه، ۵ دقیقه، ۳۰ دقیقه، ۲ ساعت */
function poolino_backoff_delays()
{
    return array(60, 300, 1800, 7200);
}

function poolino_async_mode()
{
    $mode = defined('POOLINO_ASYNC_MODE') ? POOLINO_ASYNC_MODE : 'queue';
    return in_array($mode, array('queue', 'inline'), true) ? $mode : 'queue';
}

function poolino_queue_batch()
{
    return max(1, defined('POOLINO_QUEUE_BATCH') ? (int) POOLINO_QUEUE_BATCH : 5);
}

function poolino_queue_max_attempts()
{
    return max(1, defined('POOLINO_QUEUE_MAX_ATTEMPTS') ? (int) POOLINO_QUEUE_MAX_ATTEMPTS : 5);
}

/**
 * پردازش کامل یک درخواست: پیامک + ثبت دیدار + وضعیت job.
 *
 * Idempotent — کانال‌ها مستقل‌اند: پیامکِ ارسال‌شده هرگز تکرار نمی‌شود
 * (چک _poolino_sms_status) و مخاطب دیدار با جستجوی شماره تکراری نمی‌شود.
 *
 * @param int $post_id شناسه پست poolino_request
 * @return string وضعیت نهایی job ('' اگر پست نامعتبر یا قفل باشد)
 */
function poolino_process_lead($post_id)
{
    $post_id = (int) $post_id;
    $post    = get_post($post_id);

    if (!$post || $post->post_type !== 'poolino_request') {
        return '';
    }

    // قفل اتمیک هر job — اگر جارو و «ارسال مجدد» همزمان شوند، فقط یکی وارد می‌شود
    if (!poolino_acquire_lock('job_' . $post_id, 2 * MINUTE_IN_SECONDS)) {
        return '';
    }

    update_post_meta($post_id, '_poolino_job_status', 'processing');
    update_post_meta($post_id, '_poolino_processing_started', time());
    $attempts = (int) get_post_meta($post_id, '_poolino_attempts', true) + 1;
    update_post_meta($post_id, '_poolino_attempts', $attempts);

    $name   = get_post_meta($post_id, '_poolino_name', true);
    $phone  = get_post_meta($post_id, '_poolino_phone', true);
    $city   = get_post_meta($post_id, '_poolino_city', true);
    $amount = (int) get_post_meta($post_id, '_poolino_amount', true);

    // گزارش این اجرا از صفر جمع و به گزارش قبلی افزوده می‌شود
    unset($GLOBALS['poolino_api_trail']);

    /* --- کانال پیامک (فقط اگر قبلاً ارسال نشده) ------------------------ */

    if (get_post_meta($post_id, '_poolino_sms_status', true) !== 'sent') {
        if (poolino_send_submit_sms($name, $phone)) {
            update_post_meta($post_id, '_poolino_sms_status', 'sent');
            update_post_meta($post_id, '_poolino_sms_sent_at', time());
        } else {
            update_post_meta($post_id, '_poolino_sms_status', 'failed');
        }
    }

    /* --- کانال دیدار (فقط اگر معامله هنوز ساخته نشده) ------------------- */

    if (get_post_meta($post_id, '_poolino_didar_status', true) !== 'registered') {
        $name_parts = explode(' ', $name, 2);
        $didar = poolino_didar_register_lead(
            $name_parts[0],
            isset($name_parts[1]) ? $name_parts[1] : '',
            $phone,
            $city,
            $amount
        );

        if (!empty($didar['blocked'])) {
            update_post_meta($post_id, '_poolino_didar_status', 'blocked_config');
        } else {
            // «ثبت‌شده» یعنی معامله واقعاً ساخته شده باشد، نه فقط مخاطب
            update_post_meta($post_id, '_poolino_didar_status', ($didar['deal_id'] !== '') ? 'registered' : 'failed');
        }
        if ($didar['contact_id'] !== '') {
            update_post_meta($post_id, '_poolino_didar_contact_id', $didar['contact_id']);
        }
        if ($didar['deal_id'] !== '') {
            update_post_meta($post_id, '_poolino_didar_deal_id', $didar['deal_id']);
        }
    }

    /* --- وضعیت نهایی job + last_error ------------------------------------ */

    $sms   = get_post_meta($post_id, '_poolino_sms_status', true);
    $didar_status = get_post_meta($post_id, '_poolino_didar_status', true);

    $error_parts = array();
    if ($sms !== 'sent') {
        $error_parts[] = 'ارسال پیامک ناموفق';
    }
    if ($didar_status === 'blocked_config') {
        $error_parts[] = 'مرحله کاریز دیدار تنظیم نشده';
    } elseif ($didar_status !== 'registered') {
        $error_parts[] = 'ثبت در دیدار ناموفق';
    }

    if ($sms === 'sent' && $didar_status === 'registered') {
        $job = 'done';
        delete_post_meta($post_id, '_poolino_next_retry');
        delete_post_meta($post_id, '_poolino_last_error');
    } elseif ($didar_status === 'blocked_config' && $sms === 'sent') {
        // منتظر اقدام ادمین (تنظیم مرحله کاریز) — retry زمانی بی‌فایده است
        $job = 'blocked_config';
        delete_post_meta($post_id, '_poolino_next_retry');
    } elseif ($attempts >= poolino_queue_max_attempts()) {
        // dead-letter: از چرخه خودکار خارج؛ فقط «ارسال مجدد» دستی
        $job = 'dead';
        delete_post_meta($post_id, '_poolino_next_retry');
        poolino_trail_add('صف ← سقف تلاش خودکار (' . $attempts . ') پر شد؛ فقط با «ارسال مجدد» دستی.');
    } else {
        $job = 'failed';
        $delays = poolino_backoff_delays();
        $delay  = $delays[min($attempts - 1, count($delays) - 1)];
        update_post_meta($post_id, '_poolino_next_retry', time() + $delay);
        poolino_trail_add('صف ← تلاش ' . $attempts . ' ناموفق؛ تلاش بعدی تا ' . round($delay / 60) . ' دقیقه دیگر.');
    }

    if ($error_parts) {
        update_post_meta($post_id, '_poolino_last_error', implode(' + ', $error_parts));
    }

    update_post_meta($post_id, '_poolino_job_status', $job);
    delete_post_meta($post_id, '_poolino_processing_started');

    /* --- گزارش ---------------------------------------------------------- */

    $new_trail = poolino_trail_get();
    if ($new_trail !== '') {
        $old_trail = get_post_meta($post_id, '_poolino_api_trail', true);
        update_post_meta($post_id, '_poolino_api_trail', ($old_trail !== '' ? $old_trail . "\n" : '') . $new_trail);
    }

    poolino_release_lock('job_' . $post_id);

    return $job;
}
// سازگاری با رویدادهای تک‌باره نسخه‌های قبل
add_action('poolino_dispatch_lead', 'poolino_process_lead');

/**
 * مسیر سریع پیامک: فقط کانال پیامک، همان لحظه بعد از پاسخ به کاربر.
 *
 * پیامک تأیید بخشی از تجربه برند است و نباید منتظر تیک کرون بماند؛
 * زنجیره سنگین دیدار همچنان در صف می‌ماند. قفل job تضمین می‌کند اگر
 * جارو همزمان برسد، پیامک دوبار نرود (و sms_status هم چک می‌شود).
 *
 * @param int $post_id
 */
function poolino_dispatch_sms_now($post_id)
{
    $post_id = (int) $post_id;
    $post    = get_post($post_id);

    if (!$post || $post->post_type !== 'poolino_request') {
        return;
    }

    if (!poolino_acquire_lock('job_' . $post_id, 2 * MINUTE_IN_SECONDS)) {
        return; // جارو زودتر رسیده — خودش پیامک را می‌فرستد
    }

    if (get_post_meta($post_id, '_poolino_sms_status', true) !== 'sent') {
        unset($GLOBALS['poolino_api_trail']);

        if (poolino_send_submit_sms(
            get_post_meta($post_id, '_poolino_name', true),
            get_post_meta($post_id, '_poolino_phone', true)
        )) {
            update_post_meta($post_id, '_poolino_sms_status', 'sent');
            update_post_meta($post_id, '_poolino_sms_sent_at', time());
        }
        // اگر شکست خورد وضعیت pending می‌ماند تا جارو در چرخه عادی تلاش کند

        $new_trail = poolino_trail_get();
        if ($new_trail !== '') {
            $old = get_post_meta($post_id, '_poolino_api_trail', true);
            update_post_meta($post_id, '_poolino_api_trail', ($old !== '' ? $old . "\n" : '') . $new_trail);
        }
    }

    poolino_release_lock('job_' . $post_id);
}

/* ------------------------------------------------------------------ */
/* جاروی صف                                                            */
/* ------------------------------------------------------------------ */

/**
 * کاندیداهای پردازش با یک شرط متا (کمکی).
 */
function poolino_queue_query(array $meta_query, $limit)
{
    return get_posts(array(
        'post_type'      => 'poolino_request',
        'post_status'    => 'publish',
        'numberposts'    => $limit,
        'orderby'        => 'ID',
        'order'          => 'ASC',
        'fields'         => 'ids',
        'meta_query'     => $meta_query,
        'no_found_rows'  => true,
    ));
}

/**
 * یک دور جاروی صف: بازیابی گیرکرده‌ها + پردازش یک batch.
 */
function poolino_queue_sweep()
{
    // قفل اتمیک سراسری — اگر اجرای قبلی هنوز تمام نشده، این اجرا کاری نمی‌کند
    if (!poolino_acquire_lock('sweep', 2 * MINUTE_IN_SECONDS)) {
        return;
    }

    // ضربان سلامت کرون — داشبورد صف از آن می‌خواند
    update_option('poolino_last_sweep', time(), false);

    $now   = time();
    $batch = poolino_queue_batch();

    /* --- بازیابی timeout: پردازش‌های بالای ۵ دقیقه = گیرکرده ----------- */

    $stuck = poolino_queue_query(array(
        array('key' => '_poolino_job_status', 'value' => 'processing'),
        array('key' => '_poolino_processing_started', 'value' => $now - 300, 'compare' => '<=', 'type' => 'NUMERIC'),
    ), 20);

    foreach ($stuck as $post_id) {
        update_post_meta($post_id, '_poolino_job_status', 'failed');
        update_post_meta($post_id, '_poolino_next_retry', $now);
        delete_post_meta($post_id, '_poolino_processing_started');
        poolino_release_lock('job_' . $post_id);
        poolino_log("Queue: recovered stuck job {$post_id}");
    }

    /* --- انتخاب batch ---------------------------------------------------- */

    $candidates = poolino_queue_query(array(
        array('key' => '_poolino_job_status', 'value' => 'pending'),
    ), $batch);

    if (count($candidates) < $batch) {
        $failed = poolino_queue_query(array(
            array('key' => '_poolino_job_status', 'value' => 'failed'),
            array('key' => '_poolino_next_retry', 'value' => $now, 'compare' => '<=', 'type' => 'NUMERIC'),
        ), $batch - count($candidates));
        $candidates = array_merge($candidates, $failed);
    }

    // ردیف‌های «نیاز به تنظیم» فقط وقتی مرحله کاریز مشخص شد دوباره امتحان می‌شوند
    if (count($candidates) < $batch && function_exists('poolino_didar_stage_configured') && poolino_didar_stage_configured()) {
        $blocked = poolino_queue_query(array(
            array('key' => '_poolino_job_status', 'value' => 'blocked_config'),
        ), $batch - count($candidates));
        $candidates = array_merge($candidates, $blocked);
    }

    foreach (array_unique(array_map('intval', $candidates)) as $post_id) {
        poolino_process_lead($post_id);
    }

    poolino_release_lock('sweep');
}
add_action('poolino_queue_sweep', 'poolino_queue_sweep');

/**
 * ثبت بازه «هر دقیقه» و زمان‌بندی جاروی دوره‌ای.
 */
function poolino_cron_schedules($schedules)
{
    $schedules['poolino_minutely'] = array(
        'interval' => 60,
        'display'  => 'هر دقیقه (صف پولینو)',
    );
    return $schedules;
}
add_filter('cron_schedules', 'poolino_cron_schedules');

function poolino_ensure_sweep_scheduled()
{
    if (!wp_next_scheduled('poolino_queue_sweep')) {
        wp_schedule_event(time() + 60, 'poolino_minutely', 'poolino_queue_sweep');
    }
}
add_action('init', 'poolino_ensure_sweep_scheduled');

/**
 * درخواست جاروی فوری (بعد از ثبت جدید) — تا کاربر منتظر تیک دقیقه نماند.
 */
function poolino_kick_queue()
{
    wp_schedule_single_event(time() - 1, 'poolino_queue_sweep');
    if (function_exists('spawn_cron')) {
        spawn_cron();
    }
}

/* ------------------------------------------------------------------ */
/* نسخه‌بندی دیتابیس و مهاجرت                                          */
/* ------------------------------------------------------------------ */

function poolino_maybe_migrate()
{
    $installed = (int) get_option('poolino_db_version', 0);

    if ($installed >= POOLINO_DB_VERSION) {
        return;
    }

    // v2: افزودن job_status به ردیف‌های نسخه‌های قبل
    if ($installed < 2) {
        $legacy = poolino_queue_query(array(
            array('key' => '_poolino_job_status', 'compare' => 'NOT EXISTS'),
        ), 200);

        foreach ($legacy as $post_id) {
            $sms   = get_post_meta($post_id, '_poolino_sms_status', true);
            $didar = get_post_meta($post_id, '_poolino_didar_status', true);
            if ($sms === 'sent' && $didar === 'registered') {
                update_post_meta($post_id, '_poolino_job_status', 'done');
            } else {
                update_post_meta($post_id, '_poolino_job_status', 'failed');
                update_post_meta($post_id, '_poolino_next_retry', time());
            }
        }
    }

    update_option('poolino_db_version', POOLINO_DB_VERSION, false);
}
add_action('init', 'poolino_maybe_migrate', 5);
