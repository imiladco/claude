<?php

/**
 * Poolino — ارسال پس‌زمینه پیامک و ثبت دیدار
 * File: includes/poolino/poolino-dispatch.php (در child theme)
 *
 * فراخوانی‌های خارجی (کاوه‌نگار + دیدار) از مسیر پاسخ به کاربر خارج شده‌اند:
 * فرم بلافاصله پاسخ می‌گیرد و این ماژول در پس‌زمینه ارسال را انجام می‌دهد
 * (fastcgi_finish_request در صورت وجود، وگرنه WP-Cron).
 *
 * ارسال idempotent است: پیامکِ ارسال‌شده دوباره نمی‌رود و مخاطب دیدار
 * (به لطف جستجوی شماره) تکراری ساخته نمی‌شود — بنابراین «ارسال مجدد» از
 * پیشخوان برای ردیف‌های ناموفق امن است.
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * پردازش کامل یک درخواست: پیامک + ثبت دیدار + به‌روزرسانی وضعیت‌ها.
 *
 * @param int $post_id شناسه پست poolino_request
 */
function poolino_dispatch_lead($post_id)
{
    $post_id = (int) $post_id;
    $post    = get_post($post_id);

    if (!$post || $post->post_type !== 'poolino_request') {
        return;
    }

    // قفل همزمانی — اگر کرون و ارسال مجدد همزمان شوند، یکی کار می‌کند
    if (get_transient('poolino_lock_' . $post_id)) {
        return;
    }
    set_transient('poolino_lock_' . $post_id, 1, MINUTE_IN_SECONDS);

    $name   = get_post_meta($post_id, '_poolino_name', true);
    $phone  = get_post_meta($post_id, '_poolino_phone', true);
    $city   = get_post_meta($post_id, '_poolino_city', true);
    $amount = (int) get_post_meta($post_id, '_poolino_amount', true);

    // گزارش این اجرا از صفر جمع می‌شود و به گزارش قبلی افزوده می‌شود
    unset($GLOBALS['poolino_api_trail']);

    /* --- پیامک کاوه‌نگار (فقط اگر قبلاً ارسال نشده) -------------------- */

    if (get_post_meta($post_id, '_poolino_sms_status', true) !== 'sent') {
        $sms_sent = poolino_send_submit_sms($name, $phone);
        update_post_meta($post_id, '_poolino_sms_status', $sms_sent ? 'sent' : 'failed');
    }

    /* --- ثبت در دیدار (فقط اگر معامله هنوز ساخته نشده) ------------------ */

    if (get_post_meta($post_id, '_poolino_didar_status', true) !== 'registered') {
        $name_parts = explode(' ', $name, 2);
        $first_name = $name_parts[0];
        $last_name  = isset($name_parts[1]) ? $name_parts[1] : '';

        $didar = poolino_didar_register_lead($first_name, $last_name, $phone, $city, $amount);

        // «ثبت‌شده» یعنی معامله واقعاً ساخته شده باشد، نه فقط مخاطب
        update_post_meta($post_id, '_poolino_didar_status', ($didar['deal_id'] !== '') ? 'registered' : 'failed');
        if ($didar['contact_id'] !== '') {
            update_post_meta($post_id, '_poolino_didar_contact_id', $didar['contact_id']);
        }
        if ($didar['deal_id'] !== '') {
            update_post_meta($post_id, '_poolino_didar_deal_id', $didar['deal_id']);
        }
    }

    /* --- گزارش --------------------------------------------------------- */

    $new_trail = poolino_trail_get();
    if ($new_trail !== '') {
        $old_trail = get_post_meta($post_id, '_poolino_api_trail', true);
        update_post_meta($post_id, '_poolino_api_trail', ($old_trail !== '' ? $old_trail . "\n" : '') . $new_trail);
    }

    delete_transient('poolino_lock_' . $post_id);
}
add_action('poolino_dispatch_lead', 'poolino_dispatch_lead');

/**
 * زمان‌بندی ارسال پس‌زمینه برای یک درخواست تازه.
 * ترجیح با fastcgi_finish_request است (در poolino-ajax)؛ این تابع مسیر
 * جایگزین WP-Cron است.
 *
 * @param int $post_id
 */
function poolino_schedule_dispatch($post_id)
{
    wp_schedule_single_event(time() - 1, 'poolino_dispatch_lead', array((int) $post_id));

    if (function_exists('spawn_cron')) {
        spawn_cron();
    }
}
