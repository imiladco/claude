<?php

/**
 * Poolino — سرویس پیامک (کاوه‌نگار)
 * File: includes/poolino/poolino-sms.php (در child theme)
 *
 * ارسال پیامک تراکنشی از طریق API کاوه‌نگار (verify/lookup).
 * ▸ کلید API از ثابت POOLINO_KAVENEGAR_API_KEY (تعریف‌شده در poolino-config) خوانده می‌شود.
 * ▸ قالب پیش‌فرض: submit — نام و نام خانوادگی در %token قرار می‌گیرد.
 *
 * مصرف‌کننده: poolino-ajax (پس از ثبت موفق درخواست).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ارسال پیامک «ثبت درخواست» به متقاضی از طریق قالب submit کاوه‌نگار.
 *
 * @param string $fullname  نام و نام خانوادگی (مقدار توکن قالب)
 * @param string $receptor  شماره موبایل گیرنده (09xxxxxxxxx)
 * @return bool  true در صورت موفقیت (status=200)
 */
function poolino_send_submit_sms($fullname, $receptor)
{
    $api_key = defined('POOLINO_KAVENEGAR_API_KEY') ? trim(POOLINO_KAVENEGAR_API_KEY) : '';

    if ($api_key === '' || $api_key === 'YOUR-KAVENEGAR-API-KEY') {
        poolino_log('SMS skipped: POOLINO_KAVENEGAR_API_KEY is not configured.');
        return false;
    }

    $template    = defined('POOLINO_SMS_TEMPLATE') ? POOLINO_SMS_TEMPLATE : 'submit';
    $token_param = defined('POOLINO_SMS_TOKEN_PARAM') ? POOLINO_SMS_TOKEN_PARAM : 'token';
    if (!in_array($token_param, array('token', 'token10', 'token20'), true)) {
        $token_param = 'token';
    }

    $token = trim($fullname);

    // پارامتر token در کاوه‌نگار فاصله (و حتی نیم‌فاصله) قبول نمی‌کند و
    // خطای 431 برمی‌گرداند. اگر قالب با %token ساخته شده باشد ابتدا با
    // نیم‌فاصله تلاش می‌شود و در صورت رد شدن (431) با نام چسبیده.
    // راه‌حل اصولی: قالب را با %token10 بسازید (تا ۵ کلمه با فاصله مجاز)
    // و در config مقدار POOLINO_SMS_TOKEN_PARAM را 'token10' بگذارید.
    $attempts = array();
    if ($token_param === 'token') {
        $attempts[] = preg_replace('/\s+/u', "\xE2\x80\x8C", $token);
        $glued = preg_replace('/[\s\x{200C}]+/u', '', $token);
        if ($glued !== '' && $glued !== $attempts[0]) {
            $attempts[] = $glued;
        }
    } else {
        $attempts[] = $token;
    }

    foreach ($attempts as $index => $try) {
        $url = "https://api.kavenegar.com/v1/{$api_key}/verify/lookup.json"
            . '?template='       . rawurlencode($template)
            . "&{$token_param}=" . rawurlencode($try)
            . '&receptor='       . rawurlencode($receptor);

        $response = wp_remote_get($url, array(
            'timeout'   => 10,
            'sslverify' => POOLINO_SSLVERIFY,
        ));

        if (is_wp_error($response)) {
            poolino_log('SMS Error: ' . $response->get_error_message());
            return false;
        }

        $body   = json_decode(wp_remote_retrieve_body($response), true);
        $status = isset($body['return']['status']) ? (int) $body['return']['status'] : 0;

        if ($status === 200) {
            poolino_trail_add("کاوه‌نگار قالب {$template} ← ارسال شد (توکن: {$try})");
            return true;
        }

        $message = isset($body['return']['message']) ? $body['return']['message'] : '';
        poolino_trail_add("کاوه‌نگار قالب {$template} ← رد شد (status={$status}) {$message}");
        poolino_log("SMS rejected by Kavenegar (status={$status}) {$message}"
            . ($status === 431 ? ' | %token فاصله/نیم‌فاصله قبول نمی‌کند؛ قالب را با %token10 بسازید و POOLINO_SMS_TOKEN_PARAM را token10 کنید.' : ''));

        // فقط خطای ساختار توکن (431) ارزش تلاش مجدد با نام چسبیده را دارد
        if ($status !== 431) {
            return false;
        }
    }

    return false;
}
