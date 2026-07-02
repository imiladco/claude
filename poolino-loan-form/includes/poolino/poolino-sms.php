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
    $api_key = defined('POOLINO_KAVENEGAR_API_KEY') ? POOLINO_KAVENEGAR_API_KEY : '';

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

    // پارامتر token در کاوه‌نگار فاصله قبول نمی‌کند؛ فاصله‌ها به نیم‌فاصله
    // (ZWNJ) تبدیل می‌شوند. token10 و token20 فاصله را می‌پذیرند.
    if ($token_param === 'token') {
        $token = preg_replace('/\s+/u', "\xE2\x80\x8C", $token);
    }

    $url = "https://api.kavenegar.com/v1/{$api_key}/verify/lookup.json"
        . '?template='      . rawurlencode($template)
        . "&{$token_param}=" . rawurlencode($token)
        . '&receptor='      . rawurlencode($receptor);

    $response = wp_remote_get($url, array(
        'timeout'   => 10,
        'sslverify' => POOLINO_SSLVERIFY,
    ));

    if (is_wp_error($response)) {
        poolino_log('SMS Error: ' . $response->get_error_message());
        return false;
    }

    $body = json_decode(wp_remote_retrieve_body($response), true);
    $ok   = isset($body['return']['status']) && (int) $body['return']['status'] === 200;

    if (!$ok) {
        $status  = isset($body['return']['status']) ? $body['return']['status'] : 'unknown';
        $message = isset($body['return']['message']) ? $body['return']['message'] : '';
        poolino_log("SMS rejected by Kavenegar (status={$status}) {$message}");
    }

    return $ok;
}
