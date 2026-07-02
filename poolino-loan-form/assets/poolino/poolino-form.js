/**
 * Poolino — اسکریپت فرم درخواست تسهیلات (نسخه دوستونه)
 * File: assets/poolino/poolino-form.js (در child theme)
 *
 * ▸ اسلایدر مبلغ: پرشدگی نرم، حباب مقدار روی دستگیره، انیمیشن شمارشی عدد،
 *   چیپ‌های انتخاب سریع، ویبره ظریف در موبایل.
 * ▸ ارسال AJAX به اکشن poolino_submit با nonce (متغیر poolinoForm از PHP).
 */
(function () {
    'use strict';

    var faFormat = new Intl.NumberFormat('fa-IR');
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /** عدد → متن فارسی مثل «۱ میلیارد و ۲۵۰ میلیون» */
    function amountInWords(value, unit) {
        var billions = Math.floor(value / 1e9);
        var millions = Math.floor((value % 1e9) / 1e6);
        var thousands = Math.floor((value % 1e6) / 1e3);
        var parts = [];

        if (billions) { parts.push(faFormat.format(billions) + ' میلیارد'); }
        if (millions) { parts.push(faFormat.format(millions) + ' میلیون'); }
        if (thousands) { parts.push(faFormat.format(thousands) + ' هزار'); }
        if (!parts.length) { parts.push(faFormat.format(value)); }

        return parts.join(' و ') + (unit ? ' ' + unit : '');
    }

    /** تبدیل ارقام فارسی/عربی ورودی کاربر به لاتین */
    function normalizeDigits(str) {
        return String(str)
            .replace(/[۰-۹]/g, function (d) { return '۰۱۲۳۴۵۶۷۸۹'.indexOf(d); })
            .replace(/[٠-٩]/g, function (d) { return '٠١٢٣٤٥٦٧٨٩'.indexOf(d); });
    }

    function initForm(form) {
        // جلوگیری از مقداردهی دوباره (و ثبت دوباره) اگر اسکریپت دوبار لود شود
        if (form.dataset.poolinoInit) { return; }
        form.dataset.poolinoInit = '1';

        var range = form.querySelector('.poolino-slider__range');
        var trackWrap = form.querySelector('.poolino-slider__track');
        var bubble = form.querySelector('[data-poolino-bubble]');
        var valueEl = form.querySelector('[data-poolino-value]');
        var wordsEl = form.querySelector('[data-poolino-words]');
        var minEl = form.querySelector('[data-poolino-min]');
        var maxEl = form.querySelector('[data-poolino-max]');
        var chipsWrap = form.querySelector('[data-poolino-chips]');
        var phone = form.querySelector('#poolino-phone');
        var message = form.querySelector('.poolino-form__message');
        var submitBtn = form.querySelector('.poolino-form__submit');
        var submitLabel = form.querySelector('.poolino-form__submit-label');
        var unit = form.dataset.unit || 'تومان';

        /* ================= اسلایدر ================= */

        var THUMB = 28;              // هم‌اندازه با CSS دستگیره
        var displayed = null;        // مقدار در حال نمایش (برای انیمیشن شمارشی)
        var rafId = null;
        var lastValue = null;
        var hideTimer = null;

        function rangeNumbers() {
            return {
                val: Number(range.value),
                min: Number(range.min),
                max: Number(range.max)
            };
        }

        /** انیمیشن شمارشی عدد بزرگ */
        function animateValue(target) {
            if (rafId) { cancelAnimationFrame(rafId); }

            if (reducedMotion || displayed === null) {
                displayed = target;
                valueEl.textContent = faFormat.format(target) + ' ' + unit;
                return;
            }

            var start = displayed;
            var t0 = performance.now();
            var DURATION = 220;

            function frame(now) {
                var k = Math.min(1, (now - t0) / DURATION);
                k = 1 - Math.pow(1 - k, 3); // easeOutCubic
                var current = Math.round(start + (target - start) * k);
                valueEl.textContent = faFormat.format(current) + ' ' + unit;
                if (k < 1) {
                    rafId = requestAnimationFrame(frame);
                } else {
                    displayed = target;
                }
            }

            rafId = requestAnimationFrame(frame);
        }

        /** جای‌گذاری حباب بالای دستگیره (RTL: فاصله از راست) */
        function positionBubble() {
            var n = rangeNumbers();
            var percent = (n.val - n.min) / (n.max - n.min);
            var width = range.offsetWidth;
            if (!width) { return; }
            var x = percent * (width - THUMB) + THUMB / 2;
            bubble.style.right = x + 'px';
            bubble.textContent = amountInWords(n.val, '');
        }

        function showBubble() {
            trackWrap.classList.add('is-active');
            if (hideTimer) { clearTimeout(hideTimer); }
        }

        function hideBubbleSoon() {
            if (hideTimer) { clearTimeout(hideTimer); }
            hideTimer = setTimeout(function () {
                trackWrap.classList.remove('is-active');
            }, 700);
        }

        /** پالس ظریف عدد هنگام تغییر */
        function pulseValue() {
            if (reducedMotion) { return; }
            valueEl.classList.remove('is-pulse');
            void valueEl.offsetWidth; // ریست انیمیشن
            valueEl.classList.add('is-pulse');
        }

        function renderSlider(animate) {
            var n = rangeNumbers();
            var percent = ((n.val - n.min) / (n.max - n.min)) * 100;

            range.style.setProperty('--poolino-fill', percent + '%');
            wordsEl.textContent = amountInWords(n.val, unit);
            positionBubble();
            syncChips(n.val);

            if (animate === false) {
                displayed = n.val;
                valueEl.textContent = faFormat.format(n.val) + ' ' + unit;
            } else {
                animateValue(n.val);
            }
        }

        function onRangeInput() {
            var n = rangeNumbers();

            renderSlider(true);
            pulseValue();
            showBubble();
            hideBubbleSoon();

            // ویبره خیلی ظریف در موبایل — حس «کلیک» هنگام رد شدن از هر پله
            if (lastValue !== null && n.val !== lastValue && navigator.vibrate && !reducedMotion) {
                try { navigator.vibrate(4); } catch (e) { /* بی‌صدا */ }
            }
            lastValue = n.val;
        }

        /* ---------- چیپ‌های انتخاب سریع ---------- */

        function buildChips() {
            if (!chipsWrap) { return; }

            var n = rangeNumbers();
            var step = Number(range.step) || 1;
            var seen = {};

            // رُند کردن چیپ‌ها به اعداد خوش‌خوان (مثل ۵۰۰ میلیون به‌جای ۵۱۰ میلیون)
            var niceUnit = Math.pow(10, Math.max(1, Math.floor(Math.log10(n.max - n.min)) - 1));

            [0.25, 0.5, 0.75, 1].forEach(function (fraction) {
                var raw = n.min + fraction * (n.max - n.min);
                var snapped = Math.round(raw / niceUnit) * niceUnit;
                snapped = Math.round((snapped - n.min) / step) * step + n.min;
                snapped = Math.max(n.min, Math.min(n.max, snapped));
                if (seen[snapped]) { return; }
                seen[snapped] = true;

                var chip = document.createElement('button');
                chip.type = 'button';
                chip.className = 'poolino-chip';
                chip.dataset.value = snapped;
                chip.textContent = amountInWords(snapped, '');
                chip.addEventListener('click', function () {
                    range.value = snapped;
                    onRangeInput();
                    hideBubbleSoon();
                });
                chipsWrap.appendChild(chip);
            });
        }

        function syncChips(value) {
            if (!chipsWrap) { return; }
            chipsWrap.querySelectorAll('.poolino-chip').forEach(function (chip) {
                chip.classList.toggle('is-active', Number(chip.dataset.value) === value);
            });
        }

        /* ---------- راه‌اندازی اسلایدر ---------- */

        if (range) {
            var n = rangeNumbers();
            minEl.textContent = 'حداقل ' + amountInWords(n.min, unit);
            maxEl.textContent = 'حداکثر ' + amountInWords(n.max, unit);

            buildChips();

            range.addEventListener('input', onRangeInput);
            range.addEventListener('pointerdown', showBubble);
            range.addEventListener('pointerup', hideBubbleSoon);
            range.addEventListener('focus', showBubble);
            range.addEventListener('blur', hideBubbleSoon);
            window.addEventListener('resize', positionBubble);

            renderSlider(false);
            lastValue = n.val;
        }

        /* ================= شماره تماس: فقط رقم ================= */

        if (phone) {
            phone.addEventListener('input', function () {
                phone.value = normalizeDigits(phone.value).replace(/\D/g, '').slice(0, 11);
            });
        }

        /* ================= پیام‌ها و ارسال ================= */

        function showMessage(text, isError) {
            message.textContent = text;
            message.className = 'poolino-form__message poolino-form__message--' + (isError ? 'error' : 'success');
            message.hidden = false;
        }

        function setSending(sending) {
            form.classList.toggle('is-sending', sending);
            submitBtn.disabled = sending;
            if (sending) {
                submitLabel.dataset.original = submitLabel.textContent;
                submitLabel.textContent = poolinoForm.i18n.sending;
            } else if (submitLabel.dataset.original) {
                submitLabel.textContent = submitLabel.dataset.original;
            }
        }

        function validate() {
            var ok = true;
            ['#poolino-name', '#poolino-phone', '#poolino-city'].forEach(function (sel) {
                var input = form.querySelector(sel);
                var valid = input.value.trim().length >= 2;
                if (sel === '#poolino-phone') {
                    valid = /^09\d{9}$/.test(input.value.trim());
                }
                input.classList.toggle('is-invalid', !valid);
                if (!valid) { ok = false; }
            });
            return ok;
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            message.hidden = true;

            if (!validate()) {
                showMessage('لطفاً فیلدهای مشخص‌شده را به‌درستی تکمیل کنید.', true);
                return;
            }

            var data = new FormData(form);
            data.append('action', 'poolino_submit');
            data.append('nonce', poolinoForm.nonce);

            setSending(true);

            fetch(poolinoForm.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    var payload = json.data || {};
                    if (json.success) {
                        showMessage(payload.message, false);
                        form.reset();
                        renderSlider(false);
                    } else {
                        showMessage(payload.message || poolinoForm.i18n.serverError, true);
                    }
                })
                .catch(function () {
                    showMessage(poolinoForm.i18n.serverError, true);
                })
                .finally(function () {
                    setSending(false);
                });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.poolino-form').forEach(initForm);
    });
})();
