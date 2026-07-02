<?php

/**
 * Poolino — لودر ماژول فرم درخواست تسهیلات
 * File: includes/poolino/poolino-loader.php (در child theme)
 *
 * تنها فایلی که باید در functions.php پوسته فرزند require شود:
 *
 *   require_once get_stylesheet_directory() . '/includes/poolino/poolino-loader.php';
 *
 * شورت‌کد: [poolino_loan_form]
 */

if (!defined('ABSPATH')) {
    exit;
}

define('POOLINO_VERSION', '1.5.0');
define('POOLINO_DB_VERSION', 2);
define('POOLINO_DIR', __DIR__);

/**
 * گزارش گام‌به‌گام تماس با سرویس‌های خارجی در طول یک درخواست.
 * (روی هر درخواست ذخیره و در متابکس پیشخوان نمایش داده می‌شود.)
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

require_once POOLINO_DIR . '/poolino-config.php';
require_once POOLINO_DIR . '/poolino-sms.php';
require_once POOLINO_DIR . '/poolino-didar.php';
require_once POOLINO_DIR . '/poolino-requests-cpt.php';
require_once POOLINO_DIR . '/poolino-form.php';
require_once POOLINO_DIR . '/poolino-ajax.php';
require_once POOLINO_DIR . '/poolino-dispatch.php';

// صفحه «تست اتصال‌ها» در پیشخوان (اختیاری — اگر فایل حذف شود مشکلی پیش نمی‌آید)
if (is_admin() && file_exists(POOLINO_DIR . '/poolino-admin-tools.php')) {
    require_once POOLINO_DIR . '/poolino-admin-tools.php';
}
