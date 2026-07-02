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

define('POOLINO_VERSION', '1.0.0');
define('POOLINO_DIR', __DIR__);

require_once POOLINO_DIR . '/poolino-config.php';
require_once POOLINO_DIR . '/poolino-sms.php';
require_once POOLINO_DIR . '/poolino-didar.php';
require_once POOLINO_DIR . '/poolino-requests-cpt.php';
require_once POOLINO_DIR . '/poolino-form.php';
require_once POOLINO_DIR . '/poolino-ajax.php';

// صفحه «تست اتصال‌ها» در پیشخوان (اختیاری — اگر فایل حذف شود مشکلی پیش نمی‌آید)
if (is_admin() && file_exists(POOLINO_DIR . '/poolino-admin-tools.php')) {
    require_once POOLINO_DIR . '/poolino-admin-tools.php';
}
