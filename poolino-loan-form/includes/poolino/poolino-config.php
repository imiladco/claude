<?php

/**
 * Poolino — فایل تنظیمات مرکزی
 * File: includes/poolino/poolino-config.php (در child theme)
 *
 * کلیدهای API و تنظیمات ماژول فرم درخواست تسهیلات پولینو.
 * ▸ همه ثابت‌ها با if(!defined) تعریف شده‌اند؛ بنابراین می‌توانید هرکدام را
 *   در wp-config.php نیز override کنید.
 *
 * مصرف‌کننده: poolino-sms ، poolino-didar ، poolino-ajax ، poolino-form
 */

if (!defined('ABSPATH')) {
    exit;
}

/* ------------------------------------------------------------------ */
/* کاوه‌نگار (پیامک)                                                    */
/* ------------------------------------------------------------------ */

// کلید API کاوه‌نگار — از پنل کاوه‌نگار دریافت کنید
if (!defined('POOLINO_KAVENEGAR_API_KEY')) {
    define('POOLINO_KAVENEGAR_API_KEY', 'YOUR-KAVENEGAR-API-KEY');
}

// نام قالب (تمپلیت) تاییدشده در پنل کاوه‌نگار
if (!defined('POOLINO_SMS_TEMPLATE')) {
    define('POOLINO_SMS_TEMPLATE', 'submit');
}

// نام پارامتر توکن قالب: token | token10 | token20
// توجه: %token در کاوه‌نگار فاصله و حتی نیم‌فاصله قبول نمی‌کند (خطای 431).
// با %token ابتدا نیم‌فاصله و در صورت رد شدن، نام چسبیده ارسال می‌شود.
// پیشنهاد: قالب را با %token10 بسازید (تا ۵ کلمه با فاصله مجاز است) و
// مقدار این ثابت را 'token10' بگذارید تا نام دقیقاً با فاصله ارسال شود.
if (!defined('POOLINO_SMS_TOKEN_PARAM')) {
    define('POOLINO_SMS_TOKEN_PARAM', 'token');
}

/* ------------------------------------------------------------------ */
/* دیدار (CRM)                                                         */
/* ------------------------------------------------------------------ */

// کلید API دیدار — از «تنظیمات ← اتصال به سرورهای دیگر ← اتصال به دیدار ← ایجاد API جدید»
if (!defined('POOLINO_DIDAR_API_KEY')) {
    define('POOLINO_DIDAR_API_KEY', 'YOUR-DIDAR-API-KEY');
}

// آدرس پایه API دیدار
if (!defined('POOLINO_DIDAR_BASE_URL')) {
    define('POOLINO_DIDAR_BASE_URL', 'https://app.didar.me/api');
}

// (اختیاری) شناسه مرحله کاریز که معامله جدید در آن ثبت شود.
// از API فهرست کاریز معاملات دیدار قابل دریافت است؛ خالی بماند = مرحله پیش‌فرض.
if (!defined('POOLINO_DIDAR_PIPELINE_STAGE_ID')) {
    define('POOLINO_DIDAR_PIPELINE_STAGE_ID', '');
}

// (اختیاری) شناسه کاربر مسئول معامله در دیدار؛ خالی بماند = سازنده کلید API.
if (!defined('POOLINO_DIDAR_OWNER_ID')) {
    define('POOLINO_DIDAR_OWNER_ID', '');
}

// (اختیاری) کد «فیلد اضافی» دیدار برای ذخیره شهر روی مخاطب (مثل Field_996_12_8).
// خالی بماند = شهر فقط در یادداشت معامله ثبت می‌شود.
if (!defined('POOLINO_DIDAR_CITY_FIELD')) {
    define('POOLINO_DIDAR_CITY_FIELD', '');
}

// (اختیاری) کد «فیلد اضافی» دیدار برای ذخیره مبلغ تسهیلات روی معامله.
if (!defined('POOLINO_DIDAR_AMOUNT_FIELD')) {
    define('POOLINO_DIDAR_AMOUNT_FIELD', '');
}

/* ------------------------------------------------------------------ */
/* فرم و اسلایدر مبلغ تسهیلات                                          */
/* ------------------------------------------------------------------ */

// سقف و کف مبلغ تسهیلات (تومان) — مرز مطلق سمت سرور؛ شورت‌کد نمی‌تواند از آن عبور کند
if (!defined('POOLINO_LOAN_MIN')) {
    define('POOLINO_LOAN_MIN', 10000000); // ۱۰ میلیون تومان
}
if (!defined('POOLINO_LOAN_MAX')) {
    define('POOLINO_LOAN_MAX', 2000000000); // ۲ میلیارد تومان
}
if (!defined('POOLINO_LOAN_STEP')) {
    define('POOLINO_LOAN_STEP', 10000000); // گام ۱۰ میلیون تومانی
}

/* ------------------------------------------------------------------ */
/* عمومی                                                               */
/* ------------------------------------------------------------------ */

// حداکثر تعداد ارسال فرم از یک IP در بازه ۱۰ دقیقه (ضد اسپم)
if (!defined('POOLINO_RATE_LIMIT')) {
    define('POOLINO_RATE_LIMIT', 5);
}

// اعتبارسنجی SSL برای درخواست‌های خروجی (فقط برای عیب‌یابی false کنید)
if (!defined('POOLINO_SSLVERIFY')) {
    define('POOLINO_SSLVERIFY', true);
}

// لاگ خطاها در error_log (پیش‌فرض: فعال هنگام WP_DEBUG)
if (!defined('POOLINO_LOG')) {
    define('POOLINO_LOG', defined('WP_DEBUG') && WP_DEBUG);
}

/**
 * لاگ داخلی ماژول پولینو.
 *
 * @param string $message
 */
function poolino_log($message)
{
    if (POOLINO_LOG) {
        error_log('[Poolino] ' . $message);
    }
}

/**
 * گزارش گام‌به‌گام تماس با سرویس‌های خارجی در طول یک درخواست.
 * (روی هر درخواست ذخیره و در پیشخوان نمایش داده می‌شود.)
 *
 * @param string $line
 */
function poolino_trail_add($line)
{
    if (!isset($GLOBALS['poolino_api_trail'])) {
        $GLOBALS['poolino_api_trail'] = array();
    }
    $GLOBALS['poolino_api_trail'][] = wp_date('H:i:s') . ' — ' . $line;
}

/**
 * @return string کل گزارش این درخواست (خط به خط)
 */
function poolino_trail_get()
{
    return isset($GLOBALS['poolino_api_trail'])
        ? implode("\n", $GLOBALS['poolino_api_trail'])
        : '';
}
