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

// شناسه مرحله کاریز که معامله جدید در آن ثبت شود — از پیشخوان ←
// درخواست‌های تسهیلات ← تست اتصال‌ها ← «کاریزها و مراحل دیدار» بردارید.
// ⚠️ اگر خالی باشد ثبت معامله متوقف می‌شود (وضعیت «نیاز به تنظیم») تا
// سرنخ به کاریز اشتباه نرود؛ خودِ سرنخ در وردپرس محفوظ می‌ماند.
if (!defined('POOLINO_DIDAR_PIPELINE_STAGE_ID')) {
    define('POOLINO_DIDAR_PIPELINE_STAGE_ID', '');
}

// فقط اگر آگاهانه بخواهید مرحله خودکار انتخاب شود (اولین مرحله اولین
// کاریز) این را true کنید — برای حساب‌های تک‌کاریزه امن است.
if (!defined('POOLINO_DIDAR_STAGE_AUTO')) {
    define('POOLINO_DIDAR_STAGE_AUTO', false);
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
    define('POOLINO_LOAN_MAX', 500000000); // ۵۰۰ میلیون تومان
}
if (!defined('POOLINO_LOAN_STEP')) {
    define('POOLINO_LOAN_STEP', 5000000); // گام ۵ میلیون تومانی
}

/* ------------------------------------------------------------------ */
/* صف ارسال                                                            */
/* ------------------------------------------------------------------ */

// queue  = وب‌ورکر فقط ذخیره می‌کند و پاسخ می‌دهد؛ ارسال با جاروی کرون (پیش‌فرض)
// inline = ارسال بلافاصله بعد از پاسخ در همان پروسه (فقط سایت خیلی سبک/تست)
if (!defined('POOLINO_ASYNC_MODE')) {
    define('POOLINO_ASYNC_MODE', 'queue');
}

// حداکثر تعداد درخواست پردازش‌شده در هر اجرای جارو
if (!defined('POOLINO_QUEUE_BATCH')) {
    define('POOLINO_QUEUE_BATCH', 5);
}

// حداکثر تلاش خودکار برای هر درخواست (بعد از آن فقط «ارسال مجدد» دستی)
if (!defined('POOLINO_QUEUE_MAX_ATTEMPTS')) {
    define('POOLINO_QUEUE_MAX_ATTEMPTS', 5);
}

/* ------------------------------------------------------------------ */
/* عمومی                                                               */
/* ------------------------------------------------------------------ */

// هر شماره موبایل تا این تعداد دقیقه نمی‌تواند درخواست جدید ثبت کند
if (!defined('POOLINO_PHONE_COOLDOWN')) {
    define('POOLINO_PHONE_COOLDOWN', 10);
}

// شماره پشتیبانی — در مودال موفقیت نمایش داده می‌شود (خالی = مخفی)
if (!defined('POOLINO_SUPPORT_PHONE')) {
    define('POOLINO_SUPPORT_PHONE', '');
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
 * (اگر در نسخه‌های قدیمی config تعریف شده بود، دوباره تعریف نمی‌شود.)
 *
 * @param string $message
 */
if (!function_exists('poolino_log')) {
    function poolino_log($message)
    {
        if (POOLINO_LOG) {
            error_log('[Poolino] ' . $message);
        }
    }
}
