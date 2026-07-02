<?php

/**
 * Poolino — این چند خط را به functions.php پوسته فرزند اضافه کنید.
 * (فقط بخش require؛ تگ php ابتدای این فایل را کپی نکنید.)
 *
 * الگوی امن: اگر مسیر اشتباه باشد یا فایل‌ها هنوز آپلود نشده باشند،
 * به‌جای Fatal error و از کار افتادن کل سایت، فقط یک خط در لاگ ثبت می‌شود.
 */

// ماژول فرم درخواست تسهیلات پولینو
$poolino_loader = get_stylesheet_directory() . '/includes/poolino/poolino-loader.php';
if (file_exists($poolino_loader)) {
    require_once $poolino_loader;
} else {
    error_log('[Poolino] loader not found: ' . $poolino_loader);
}
unset($poolino_loader);
