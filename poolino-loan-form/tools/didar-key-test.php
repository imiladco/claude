<?php

/**
 * Poolino — تستر مستقل کلید API دیدار (خارج از وردپرس)
 * File: tools/didar-key-test.php
 *
 * روی سرورِ سایت اجرا کنید تا مشخص شود مشکل از کلید است یا از IP سرور:
 *
 *   php didar-key-test.php YOUR-DIDAR-API-KEY
 *
 * فقط یک جستجوی خالی (contact/PersonSearch) انجام می‌دهد — چیزی در CRM
 * ثبت یا تغییر نمی‌کند. این فایل فقط از خط فرمان اجرا می‌شود.
 *
 * ⚠️ این فایل را در functions.php یا loader پوسته require نکنید —
 * ابزار مستقل است، نه بخشی از ماژول.
 */

if (PHP_SAPI !== 'cli') {
    // اگر اشتباهی include یا از وب باز شود، بی‌صدا خارج می‌شود تا سایت از کار نیفتد
    return;
}

if (empty($argv[1])) {
    fwrite(STDERR, "Usage: php didar-key-test.php YOUR-DIDAR-API-KEY\n");
    exit(1);
}

$api_key = trim($argv[1]);
$url = 'https://app.didar.me/api/contact/PersonSearch?apikey=' . rawurlencode($api_key);
$payload = json_encode(array('Criteria' => new stdClass(), 'From' => 0, 'Limit' => 1));

echo "POST {$url}\n\n";

$ch = curl_init($url);
curl_setopt_array($ch, array(
    CURLOPT_POST           => true,
    CURLOPT_POSTFIELDS     => $payload,
    CURLOPT_HTTPHEADER     => array('Content-Type: application/json; charset=utf-8'),
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_TIMEOUT        => 20,
));

$body  = curl_exec($ch);
$errno = curl_errno($ch);
$error = curl_error($ch);
$code  = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
curl_close($ch);

if ($errno) {
    echo "❌ خطای اتصال (curl #{$errno}): {$error}\n";
    echo "→ اگر Timeout یا Connection refused است، احتمالاً IP سرور شما به دیدار دسترسی ندارد.\n";
    exit(1);
}

echo "HTTP {$code}\n";
echo "Body: " . mb_substr((string) $body, 0, 500) . "\n\n";

if ($code === 200 && strpos((string) $body, 'Response') !== false) {
    echo "✅ کلید معتبر است و از این سرور کار می‌کند. مقدار POOLINO_DIDAR_API_KEY را با همین کلید چک کنید.\n";
} elseif ($code === 401 || $code === 403) {
    echo "❌ دیدار این کلید را از این سرور نمی‌پذیرد. موارد زیر را بررسی کنید:\n";
    echo "   ۱) کلید از مسیر: تنظیمات ← اتصال به سرورهای دیگر ← اتصال به دیدار ← ایجاد API جدید ساخته شده باشد\n";
    echo "      (توکن بخش‌های دیگر مثل وب‌هوک/فرم‌ساز برای این API کار نمی‌کند)\n";
    echo "   ۲) کلید کامل و بدون فاصله ابتدا/انتها کپی شده باشد\n";
    echo "   ۳) پلن (اشتراک) دیدار شما دسترسی API داشته باشد — از پشتیبانی دیدار بپرسید\n";
    echo "   ۴) اگر سرور سایت خارج از ایران است، همین تست را از یک سیستم داخل ایران هم اجرا کنید؛\n";
    echo "      اگر از ایران جواب داد، دیدار IP خارجی را مسدود می‌کند.\n";
} else {
    echo "⚠️ پاسخ غیرمنتظره — همین خروجی را برای پشتیبانی دیدار بفرستید.\n";
}
