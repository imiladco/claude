# دروازه — ورود و ثبت‌نام با پیامک

افزونهٔ مستقل وردپرس برای ورود، ثبت‌نام و بازیابی رمز با کد پیامکی. فقط زیرساخت است؛ فرم/ویجت هر طراحی‌ای داشته باشد از REST آن استفاده می‌کند.

## سامانه‌های پیامکی
ملی‌پیامک، فراپیامک، sms.ir، IPPanel (و هر پنل بر پایهٔ آن)، فراز اس‌ام‌اس، مکث، کاوه‌نگار، پارس‌گرین، مدیر پیامک، رایگان اس‌ام‌اس، رنگینه، panelsmspro، پنلچی.
سامانهٔ تازه: کلاسی از `Darvazeh\Sms\Gateway` و فیلتر `darvazeh_sms_gateways`.

- سامانهٔ پشتیبان: «ارسال دوباره» از پشتیبان؛ و اگر اصلی خطا داد، همان لحظه جایگزین.
- ارسال آزمایشی و گزارش ۵۰ ارسال آخر با پاسخ خام سامانه (کد ذخیره نمی‌شود).

## دیتابیس
بدون جدول اختصاصی. سه گزینه (`darvazeh_auth`، `darvazeh_sms`، `darvazeh_sms_log` بدون autoload و با سقف ثابت) و transientهای کوتاه‌عمر برای کد، بلیت و شمارنده‌ها که خودِ وردپرس پاک می‌کند. شمارهٔ تأییدشده در متای کاربر `darvazeh_phone` (E.164).

## امنیت
کد هش‌شده و یکبارمصرف، انقضای واقعی، سقف حدس برای هر کد، قفل IP پس از تلاش ناموفق، سقف ارسال ساعتی برای هر شماره و هر IP، کدِ هر هدف (ورود/بازیابی) جدا، و بلیت تصادفی به‌جای اعتماد به شمارهٔ ارسالی مرورگر.

## REST — `darvazeh/v1` (همه POST)
| مسیر | ورودی | مرحلهٔ بعد |
|---|---|---|
| `start` | phone, method? | `code` یا `password` |
| `code` | phone, purpose? | ارسال دوباره |
| `verify` | phone, code, purpose?, remember? | `done` / `register` / `reset` |
| `password` | phone, password, remember? | `done` |
| `register` | ticket, first_name?, last_name?, email?, password? | `done` |
| `forgot` | phone | `code` |
| `reset` | ticket, password | `done` |

خطاها: `WP_Error` با کد ثابت (`code_invalid`، `cooldown`، `phone_limit`، `sms_failed`…)، پیام فارسی، `status` و در صورت نیاز `field` و `wait`.

## تست
```
php tests/run.php
```
