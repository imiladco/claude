<?php

/**
 * Poolino — سرویس CRM دیدار
 * File: includes/poolino/poolino-didar.php (در child theme)
 *
 * ثبت سرنخ در CRM دیدار طبق مستندات رسمی (didar.me/api-help):
 *   ۱) ثبت/به‌روزرسانی مخاطب      POST /api/contact/save?apikey=KEY
 *   ۲) ثبت معامله برای مخاطب      POST /api/deal/save?apikey=KEY
 *   ۳) یادداشت جزئیات روی معامله  POST /api/activity/save?apikey=KEY (best-effort)
 *
 * ▸ کلید API از ثابت POOLINO_DIDAR_API_KEY (تعریف‌شده در poolino-config) خوانده می‌شود.
 * ▸ ورودی/خروجی همه متدها JSON است و apikey به صورت QueryString ارسال می‌شود.
 *
 * مصرف‌کننده: poolino-ajax (پس از ثبت موفق درخواست).
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * فراخوانی خام یک متد API دیدار.
 *
 * @param string $path    مسیر متد، مثل contact/save
 * @param array  $payload بدنه درخواست (به JSON تبدیل می‌شود)
 * @return array|null     محتوای Response در صورت موفقیت، وگرنه null
 */
function poolino_didar_request($path, array $payload)
{
    // trim برای حذف فاصله/خط جدیدی که ممکن است هنگام کپی کلید چسبیده باشد
    $api_key = defined('POOLINO_DIDAR_API_KEY') ? trim(POOLINO_DIDAR_API_KEY) : '';

    if ($api_key === '' || $api_key === 'YOUR-DIDAR-API-KEY') {
        poolino_log('Didar skipped: POOLINO_DIDAR_API_KEY is not configured.');
        return null;
    }

    $base = rtrim(POOLINO_DIDAR_BASE_URL, '/');
    $url  = $base . '/' . ltrim($path, '/') . '?apikey=' . rawurlencode($api_key);

    $response = wp_remote_post($url, array(
        'timeout'   => 15,
        'sslverify' => POOLINO_SSLVERIFY,
        'headers'   => array('Content-Type' => 'application/json; charset=utf-8'),
        // cast به object تا آرایه خالی به {} تبدیل شود نه []
        'body'      => wp_json_encode((object) $payload),
    ));

    if (is_wp_error($response)) {
        poolino_log("Didar Error ({$path}): " . $response->get_error_message());
        poolino_trail_add("دیدار {$path} ← خطای اتصال: " . $response->get_error_message());
        return null;
    }

    $code = wp_remote_retrieve_response_code($response);
    $raw  = wp_remote_retrieve_body($response);
    $body = json_decode($raw, true);

    if ($code < 200 || $code >= 300 || !isset($body['Response'])) {
        $hint = '';
        if ($code === 401 || $code === 403) {
            $hint = ' | کلید API توسط دیدار پذیرفته نشد. چک‌لیست: ۱) کلید از مسیر'
                . ' «تنظیمات ← اتصال به سرورهای دیگر ← اتصال به دیدار ← ایجاد API جدید»'
                . ' ساخته شده باشد ۲) کلید کامل و بدون فاصله کپی شده باشد'
                . ' ۳) پلن دیدار شامل دسترسی API باشد ۴) IP سرور سایت مسدود نباشد'
                . ' (پیشخوان ← درخواست‌های تسهیلات ← تست اتصال‌ها)';
        }
        poolino_log("Didar rejected ({$path}) HTTP {$code}: " . $raw . $hint);
        poolino_trail_add("دیدار {$path} ← رد شد (HTTP {$code}) " . mb_substr($raw, 0, 300));
        return null;
    }

    $id = isset($body['Response']['Id']) ? $body['Response']['Id'] : '-';
    poolino_trail_add("دیدار {$path} ← موفق (Id: {$id})");

    return $body['Response'];
}

/**
 * شناسه مرحله کاریز برای معامله‌های جدید — دیدار این فیلد را اجباری می‌داند.
 *
 * اولویت: ثابت POOLINO_DIDAR_PIPELINE_STAGE_ID ← کش ← دریافت خودکار از
 * API «فهرست کاریز معاملات» (اولین مرحله‌ی اولین کاریز) و ذخیره در کش.
 *
 * @param bool $refresh true = کش نادیده گرفته و دوباره از دیدار گرفته شود
 * @return string شناسه مرحله (خالی در صورت شکست)
 */
function poolino_didar_get_stage_id($refresh = false)
{
    if (POOLINO_DIDAR_PIPELINE_STAGE_ID !== '') {
        return POOLINO_DIDAR_PIPELINE_STAGE_ID;
    }

    if (!$refresh) {
        $cached = get_option('poolino_didar_stage_id', '');
        if ($cached !== '') {
            return $cached;
        }
    }

    $pipelines = poolino_didar_request('pipeline/list/0', array());

    if (is_array($pipelines)) {
        foreach ($pipelines as $pipeline) {
            if (is_array($pipeline) && !empty($pipeline['Stages'][0]['Id'])) {
                $stage_id = $pipeline['Stages'][0]['Id'];
                update_option('poolino_didar_stage_id', $stage_id, false);
                return $stage_id;
            }
        }
    }

    poolino_log('Didar: could not auto-detect a pipeline stage id.');
    return '';
}

/**
 * جستجوی مخاطب موجود در دیدار با شماره موبایل (جلوگیری از مخاطب تکراری).
 *
 * @param string $mobile شماره نرمال‌شده (09xxxxxxxxx)
 * @return string شناسه مخاطب موجود، یا '' اگر پیدا نشود
 */
function poolino_didar_find_contact_by_mobile($mobile)
{
    $response = poolino_didar_request('contact/PersonSearch', array(
        'Criteria' => array(
            'Keywords'  => $mobile,
            'IsDeleted' => 0,
        ),
        'From'  => 0,
        'Limit' => 5,
    ));

    if (empty($response['List']) || !is_array($response['List'])) {
        return '';
    }

    foreach ($response['List'] as $person) {
        if (!is_array($person) || empty($person['Id']) || empty($person['MobilePhone'])) {
            continue;
        }
        if (poolino_normalize_mobile($person['MobilePhone']) === $mobile) {
            return $person['Id'];
        }
    }

    return '';
}

/**
 * آیا مرحله کاریز مقصد قابل تعیین است؟ (ثابت config یا حالت auto روشن)
 *
 * @return bool
 */
function poolino_didar_stage_configured()
{
    if (POOLINO_DIDAR_PIPELINE_STAGE_ID !== '') {
        return true;
    }
    return defined('POOLINO_DIDAR_STAGE_AUTO') && POOLINO_DIDAR_STAGE_AUTO;
}

/**
 * ثبت کامل یک درخواست تسهیلات در دیدار: مخاطب + معامله + یادداشت.
 *
 * اگر مرحله کاریز تنظیم نشده باشد (و auto هم روشن نباشد) هیچ کاری انجام
 * نمی‌شود و blocked=true برمی‌گردد — سرنخ نباید به کاریز حدسی برود.
 *
 * @param string $first_name نام
 * @param string $last_name  نام خانوادگی
 * @param string $mobile     شماره موبایل
 * @param string $city       شهر
 * @param int    $amount     مبلغ تسهیلات (تومان)
 * @return array{contact_id:string,deal_id:string,blocked:bool}
 */
function poolino_didar_register_lead($first_name, $last_name, $mobile, $city, $amount)
{
    $result = array('contact_id' => '', 'deal_id' => '', 'blocked' => false);

    /* --- ۰) مرحله کاریز باید از قبل معلوم باشد (fail fast) ---------- */

    if (!poolino_didar_stage_configured()) {
        $result['blocked'] = true;
        poolino_trail_add('⚠️ دیدار ← متوقف: POOLINO_DIDAR_PIPELINE_STAGE_ID تنظیم نشده است. '
            . 'شناسه مرحله را از «تست اتصال‌ها ← کاریزها و مراحل دیدار» بردارید.');
        return $result;
    }

    /* --- ۱) مخاطب (بدون تکراری) ------------------------------------ */

    // اگر این شماره قبلاً در دیدار مخاطب دارد، همان استفاده می‌شود
    $existing_id = poolino_didar_find_contact_by_mobile($mobile);

    if ($existing_id !== '') {
        $result['contact_id'] = $existing_id;
        poolino_trail_add('دیدار ← مخاطب موجود با همین شماره پیدا شد (Id: ' . $existing_id . ')');
    } else {
        $contact = array(
            'FirstName'   => $first_name,
            'LastName'    => ($last_name !== '') ? $last_name : $first_name,
            'MobilePhone' => $mobile,
        );

        // مسئول مخاطب — بدون این، مخاطب به نام سازنده کلید API ثبت می‌شود و
        // با VisibilityType=OwnerGroup ممکن است برای بقیه کاربران دیده نشود
        if (POOLINO_DIDAR_OWNER_ID !== '') {
            $contact['OwnerId'] = POOLINO_DIDAR_OWNER_ID;
        }

        // شهر به عنوان فیلد اضافی مخاطب (در صورت تعریف کد فیلد در config)
        if (POOLINO_DIDAR_CITY_FIELD !== '' && $city !== '') {
            $contact['Fields'] = array(POOLINO_DIDAR_CITY_FIELD => $city);
        }

        $contact_response = poolino_didar_request('contact/save', array('Contact' => $contact));

        if (empty($contact_response['Id'])) {
            return $result;
        }
        $result['contact_id'] = $contact_response['Id'];
    }

    /* --- ۲) معامله ------------------------------------------------- */

    $display_name = trim($first_name . ' ' . $last_name);

    $deal = array(
        'PersonId' => $result['contact_id'],
        'Title'    => 'درخواست تسهیلات ' . number_format_i18n($amount) . ' تومان — ' . $display_name,
        'Price'    => (int) $amount,
    );

    // PipelineStageId برای دیدار اجباری است؛ اگر در config تعریف نشده باشد
    // خودکار از فهرست کاریز معاملات گرفته می‌شود
    $stage_id = poolino_didar_get_stage_id();
    if ($stage_id !== '') {
        $deal['PipelineStageId'] = $stage_id;
    } else {
        poolino_trail_add('دیدار ← هشدار: مرحله کاریز پیدا نشد؛ deal/save احتمالاً رد می‌شود.');
    }
    if (POOLINO_DIDAR_OWNER_ID !== '') {
        $deal['OwnerId'] = POOLINO_DIDAR_OWNER_ID;
    }
    if (POOLINO_DIDAR_AMOUNT_FIELD !== '') {
        $deal['Fields'] = array(POOLINO_DIDAR_AMOUNT_FIELD => (string) $amount);
    }

    $deal_response = poolino_didar_request('deal/save', array('Deal' => $deal));

    if (!empty($deal_response['Id'])) {
        $result['deal_id'] = $deal_response['Id'];
    }

    /* --- ۳) یادداشت جزئیات (best-effort) --------------------------- */

    if ($result['deal_id'] !== '') {
        $note_lines = array(
            'درخواست تسهیلات ثبت‌شده از سایت پولینو',
            'نام و نام خانوادگی: ' . $display_name,
            'شماره تماس: ' . $mobile,
            'شهر: ' . ($city !== '' ? $city : '-'),
            'مبلغ تسهیلات: ' . number_format_i18n($amount) . ' تومان',
            'تاریخ ثبت: ' . wp_date('Y-m-d H:i'),
        );

        $now = gmdate('Y-m-d\TH:i:s.000\Z');

        $activity = array(
            'ActivityTypeId' => '00000000-0000-0000-0000-000000000000', // یادداشت
            'Title'          => 'درخواست تسهیلات از سایت',
            'ResultNote'     => implode("\n", $note_lines),
            'Note'           => '',
            'IsDone'         => true,
            'DueDate'        => $now,
            'DoneDate'       => $now,
            'DueDateType'    => 'NoTime',
            'DoneDateType'   => 'NoTime',
            'RecurrenceType' => 'OneTime',
            'DealId'         => $result['deal_id'],
            'ContactIds'     => array($result['contact_id']),
        );

        if (POOLINO_DIDAR_OWNER_ID !== '') {
            $activity['OwnerId'] = POOLINO_DIDAR_OWNER_ID;
        }

        poolino_didar_request('activity/save', array(
            'Activity'       => $activity,
            'NewAttachments' => array(),
            'SetDone'        => false,
        ));
    }

    return $result;
}
