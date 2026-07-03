<?php

/**
 * Poolino — پردازش AJAX فرم درخواست تسهیلات
 * File: includes/poolino/poolino-ajax.php (در child theme)
 *
 * اکشن‌ها:
 *   poolino_submit — ثبت درخواست: اعتبارسنجی ← ذخیره محلی ← پاسخ فوری به
 *                    کاربر ← ارسال پیامک/دیدار در پس‌زمینه (poolino-dispatch)
 *   poolino_nonce  — صدور nonce تازه (سازگار با افزونه‌های کش صفحه که
 *                    nonce داخل HTML کش‌شده را بیات می‌کنند)
 *
 * محدودیت ثبت: هر شماره موبایل هر POOLINO_PHONE_COOLDOWN دقیقه یک درخواست.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * تبدیل ارقام فارسی/عربی به لاتین (برای شماره تماس).
 *
 * @param string $value
 * @return string
 */
function poolino_normalize_digits($value)
{
    $persian = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
    $arabic  = array('٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩');
    $latin   = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');

    return str_replace($arabic, $latin, str_replace($persian, $latin, $value));
}

/**
 * نرمال‌سازی شماره موبایل ایرانی به فرم 09xxxxxxxxx.
 * ورودی‌های پذیرفته: 09010742410 ، 9010742410 ، 989010742410 ،
 * +989010742410 ، 00989010742410 (با ارقام فارسی/فاصله/خط تیره هم).
 *
 * @param string $value
 * @return string شماره نرمال‌شده، یا '' اگر نامعتبر باشد
 */
function poolino_normalize_mobile($value)
{
    $digits = preg_replace('/\D/', '', poolino_normalize_digits($value));

    if (strpos($digits, '0098') === 0) {
        $digits = '0' . substr($digits, 4);
    } elseif (strpos($digits, '98') === 0 && strlen($digits) === 12) {
        $digits = '0' . substr($digits, 2);
    } elseif (strpos($digits, '9') === 0 && strlen($digits) === 10) {
        $digits = '0' . $digits;
    }

    return preg_match('/^09\d{9}$/', $digits) ? $digits : '';
}

/**
 * اعتبارسنجی نام: حداقل ۳ حرف واقعی (فارسی/لاتین)، بدون رقم.
 *
 * @param string $name
 * @return bool
 */
function poolino_valid_name($name)
{
    if (preg_match('/[\d۰-۹٠-٩]/u', $name)) {
        return false;
    }

    return preg_match_all('/\p{L}/u', $name) >= 3;
}

/**
 * پاسخ JSON موفق به کاربر و واگذاری ارسال به پس‌زمینه.
 *
 * حالت queue (پیش‌فرض): فقط جاروی صف را صدا می‌زند — وب‌ورکر هیچ فراخوانی
 * خارجی انجام نمی‌دهد. حالت inline: بعد از بستن اتصال، در همین پروسه
 * ارسال می‌کند (مناسب سایت خیلی سبک).
 *
 * @param int   $post_id شناسه درخواست
 * @param array $payload بدنه پاسخ
 */
function poolino_respond_then_dispatch($post_id, array $payload)
{
    if (poolino_async_mode() === 'queue') {
        poolino_kick_queue();

        // پیامک تأیید باید «لحظه‌ای» حس شود: پاسخ فوراً ارسال و اتصال بسته
        // می‌شود، سپس فقط کانال پیامک در همین پروسه می‌رود (۱-۲ ثانیه)؛
        // زنجیره سنگین دیدار در صف می‌ماند و worker را درگیر نمی‌کند.
        if (function_exists('fastcgi_finish_request')) {
            if (!headers_sent()) {
                status_header(200);
                header('Content-Type: application/json; charset=utf-8');
            }
            echo wp_json_encode(array('success' => true, 'data' => $payload));
            fastcgi_finish_request();

            poolino_dispatch_sms_now($post_id);
            die;
        }

        wp_send_json_success($payload);
    }

    // --- حالت inline ---
    if (function_exists('fastcgi_finish_request')) {
        if (!headers_sent()) {
            status_header(200);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo wp_json_encode(array('success' => true, 'data' => $payload));
        fastcgi_finish_request();

        poolino_process_lead($post_id);
        die;
    }

    // fallback حالت inline بدون fastcgi: رویداد تک‌باره کرون
    wp_schedule_single_event(time() - 1, 'poolino_dispatch_lead', array((int) $post_id));
    if (function_exists('spawn_cron')) {
        spawn_cron();
    }
    wp_send_json_success($payload);
}

/**
 * هندلر اصلی ثبت فرم.
 */
function poolino_handle_submit()
{
    // خروجی خطای nonce باید JSON تمیز باشد نه بدنه «-1» — کلاینت با گرفتن
    // nonce تازه یک بار شفاف retry می‌کند (با همان request_id، پس تکراری نمی‌شود)
    if (!check_ajax_referer('poolino_submit', 'nonce', false)) {
        wp_send_json_error(array(
            'message' => 'نشست شما منقضی شده است؛ لطفاً دوباره تلاش کنید.',
            'code'    => 'bad_nonce',
        ), 403);
    }

    // Honeypot: اگر پر شده باشد، ربات است — پاسخ موفق صوری بده
    if (!empty($_POST['poolino_website'])) {
        wp_send_json_success(array('message' => 'درخواست شما ثبت شد.', 'code' => ''));
    }

    // شناسه یکتای هر ارسال از سمت کلاینت: اگر همین ارسال قبلاً ثبت شده
    // (double-click یا retry بعد از nonce تازه)، همان پاسخ قبلی برمی‌گردد
    $request_id = isset($_POST['request_id'])
        ? substr(preg_replace('/[^a-z0-9\-]/', '', strtolower(sanitize_text_field(wp_unslash($_POST['request_id'])))), 0, 64)
        : '';

    if ($request_id !== '' && strlen($request_id) >= 12) {
        $previous = get_transient('poolino_req_' . $request_id);
        if (is_array($previous)) {
            wp_send_json_success($previous);
        }
    }

    /* --- اعتبارسنجی ورودی‌ها ---------------------------------------- */

    $name  = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $phone = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
    $city  = isset($_POST['city']) ? sanitize_text_field(wp_unslash($_POST['city'])) : '';
    $amount = isset($_POST['amount']) ? (int) poolino_normalize_digits(sanitize_text_field(wp_unslash($_POST['amount']))) : 0;

    $errors = array();

    $name = trim(preg_replace('/\s+/u', ' ', $name));
    if (!poolino_valid_name($name)) {
        $errors['name'] = 'نام و نام خانوادگی را با حروف و کامل وارد کنید.';
    }

    $phone = poolino_normalize_mobile($phone);
    if ($phone === '') {
        $errors['phone'] = 'شماره موبایل معتبر وارد کنید (مثل 09123456789).';
    }

    $city = trim($city);
    if (mb_strlen($city) < 2) {
        $errors['city'] = 'نام شهر را وارد کنید.';
    }

    // مبلغ خارج از بازه = دستکاری‌شده؛ برای فرم مالی reject می‌کنیم نه اصلاح بی‌صدا
    if ($amount < POOLINO_LOAN_MIN || $amount > POOLINO_LOAN_MAX) {
        $errors['amount'] = 'مبلغ انتخاب‌شده خارج از بازه مجاز است؛ صفحه را نوسازی کنید و دوباره انتخاب کنید.';
    }

    if ($errors) {
        wp_send_json_error(array(
            'message' => implode(' ', $errors),
            'fields'  => $errors,
        ), 400);
    }

    /* --- محدودیت هر شماره: یک درخواست در هر بازه ---------------------- */

    $cooldown_min = defined('POOLINO_PHONE_COOLDOWN') ? (int) POOLINO_PHONE_COOLDOWN : 10;
    $cooldown_key = 'poolino_ph_' . md5($phone);

    if (get_transient($cooldown_key)) {
        wp_send_json_error(array(
            'message' => "برای این شماره به‌تازگی درخواستی ثبت شده است؛ لطفاً {$cooldown_min} دقیقه دیگر دوباره تلاش کنید.",
        ), 429);
    }
    set_transient($cooldown_key, 1, $cooldown_min * MINUTE_IN_SECONDS);

    /* --- ذخیره محلی و پاسخ فوری --------------------------------------- */

    $post_id = poolino_store_request(array(
        'name'   => $name,
        'phone'  => $phone,
        'city'   => $city,
        'amount' => $amount,
    ));

    if (!$post_id) {
        delete_transient($cooldown_key);
        wp_send_json_error(array('message' => 'خطای موقت در ثبت درخواست؛ لطفاً دوباره تلاش کنید.'), 500);
    }

    $payload = array(
        'message' => 'کارشناسان پولینو به‌زودی با شما تماس می‌گیرند.',
        'code'    => 'P-' . $post_id,
    );

    if ($request_id !== '' && strlen($request_id) >= 12) {
        set_transient('poolino_req_' . $request_id, $payload, 15 * MINUTE_IN_SECONDS);
    }

    // پیامک و دیدار در پس‌زمینه انجام می‌شوند — کاربر منتظر سرویس خارجی نمی‌ماند
    poolino_respond_then_dispatch($post_id, $payload);
}
add_action('wp_ajax_poolino_submit', 'poolino_handle_submit');
add_action('wp_ajax_nopriv_poolino_submit', 'poolino_handle_submit');

/**
 * صدور nonce تازه — admin-ajax هرگز توسط افزونه‌های کش صفحه کش نمی‌شود،
 * پس فرم حتی روی صفحات کش‌شده قدیمی هم nonce معتبر می‌گیرد.
 */
function poolino_issue_nonce()
{
    wp_send_json_success(array('nonce' => wp_create_nonce('poolino_submit')));
}
add_action('wp_ajax_poolino_nonce', 'poolino_issue_nonce');
add_action('wp_ajax_nopriv_poolino_nonce', 'poolino_issue_nonce');
