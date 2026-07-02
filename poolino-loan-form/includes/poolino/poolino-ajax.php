<?php

/**
 * Poolino — پردازش AJAX فرم درخواست تسهیلات
 * File: includes/poolino/poolino-ajax.php (در child theme)
 *
 * اکشن: poolino_submit
 * مراحل: اعتبارسنجی → ذخیره محلی (CPT) → پیامک کاوه‌نگار → ثبت در دیدار.
 * پیامک و دیدار best-effort هستند؛ چون درخواست ابتدا در وردپرس ذخیره شده،
 * خطای سرویس خارجی باعث از دست رفتن سرنخ یا نمایش خطا به کاربر نمی‌شود.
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
 * محدودسازی تعداد ارسال از هر IP (پیش‌فرض: ۵ بار در ۱۰ دقیقه).
 *
 * @return bool true اگر مجاز باشد
 */
function poolino_rate_limit_ok()
{
    $ip = isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    if ($ip === '') {
        return true;
    }

    $key   = 'poolino_rl_' . md5($ip);
    $count = (int) get_transient($key);

    if ($count >= POOLINO_RATE_LIMIT) {
        return false;
    }

    set_transient($key, $count + 1, 10 * MINUTE_IN_SECONDS);
    return true;
}

/**
 * هندلر اصلی ثبت فرم.
 */
function poolino_handle_submit()
{
    check_ajax_referer('poolino_submit', 'nonce');

    // Honeypot: اگر پر شده باشد، ربات است — پاسخ موفق صوری بده
    if (!empty($_POST['poolino_website'])) {
        wp_send_json_success(array('message' => 'درخواست شما ثبت شد.'));
    }

    if (!poolino_rate_limit_ok()) {
        wp_send_json_error(array('message' => 'تعداد درخواست‌های شما بیش از حد مجاز است؛ چند دقیقه دیگر دوباره تلاش کنید.'), 429);
    }

    /* --- اعتبارسنجی ورودی‌ها ---------------------------------------- */

    $name  = isset($_POST['name']) ? sanitize_text_field(wp_unslash($_POST['name'])) : '';
    $phone = isset($_POST['phone']) ? sanitize_text_field(wp_unslash($_POST['phone'])) : '';
    $city  = isset($_POST['city']) ? sanitize_text_field(wp_unslash($_POST['city'])) : '';
    $amount = isset($_POST['amount']) ? (int) poolino_normalize_digits(sanitize_text_field(wp_unslash($_POST['amount']))) : 0;

    $errors = array();

    $name = trim(preg_replace('/\s+/u', ' ', $name));
    if (mb_strlen($name) < 3) {
        $errors['name'] = 'نام و نام خانوادگی را کامل وارد کنید.';
    }

    $phone = poolino_normalize_mobile($phone);
    if ($phone === '') {
        $errors['phone'] = 'شماره موبایل معتبر وارد کنید (مثل 09123456789).';
    }

    $city = trim($city);
    if (mb_strlen($city) < 2) {
        $errors['city'] = 'نام شهر را وارد کنید.';
    }

    // مبلغ همیشه به مرزهای مطلق سرور محدود می‌شود (ضد دستکاری سمت کلاینت)
    if ($amount < POOLINO_LOAN_MIN || $amount > POOLINO_LOAN_MAX) {
        $amount = max(POOLINO_LOAN_MIN, min(POOLINO_LOAN_MAX, $amount));
    }

    if ($errors) {
        wp_send_json_error(array(
            'message' => implode(' ', $errors),
            'fields'  => $errors,
        ), 400);
    }

    /* --- ۱) ذخیره محلی ---------------------------------------------- */

    $post_id = poolino_store_request(array(
        'name'   => $name,
        'phone'  => $phone,
        'city'   => $city,
        'amount' => $amount,
    ));

    /* --- ۲) پیامک کاوه‌نگار (قالب submit، %token = نام و نام خانوادگی) --- */

    $sms_sent = poolino_send_submit_sms($name, $phone);
    if ($post_id) {
        update_post_meta($post_id, '_poolino_sms_status', $sms_sent ? 'sent' : 'failed');
    }

    /* --- ۳) ثبت در CRM دیدار ----------------------------------------- */

    $name_parts = explode(' ', $name, 2);
    $first_name = $name_parts[0];
    $last_name  = isset($name_parts[1]) ? $name_parts[1] : '';

    $didar = poolino_didar_register_lead($first_name, $last_name, $phone, $city, $amount);
    if ($post_id) {
        $didar_ok = ($didar['contact_id'] !== '');
        update_post_meta($post_id, '_poolino_didar_status', $didar_ok ? 'registered' : 'failed');
        update_post_meta($post_id, '_poolino_didar_contact_id', $didar['contact_id']);
        update_post_meta($post_id, '_poolino_didar_deal_id', $didar['deal_id']);
        // گزارش کامل پاسخ کاوه‌نگار و دیدار — قابل مشاهده در صفحه هر درخواست
        update_post_meta($post_id, '_poolino_api_trail', poolino_trail_get());
    }

    /* --- پاسخ --------------------------------------------------------- */

    wp_send_json_success(array(
        'message' => 'درخواست شما با موفقیت ثبت شد. کارشناسان پولینو به‌زودی با شما تماس می‌گیرند.',
    ));
}
add_action('wp_ajax_poolino_submit', 'poolino_handle_submit');
add_action('wp_ajax_nopriv_poolino_submit', 'poolino_handle_submit');
