/**
 * Poolino — اسکریپت فرم درخواست تسهیلات (نسخه دوستونه)
 * File: assets/poolino/poolino-form.js (در child theme)
 *
 * ▸ اسلایدر مبلغ: پرشدگی نرم، حباب مقدار روی دستگیره، ویبره ظریف در موبایل.
 * ▸ مودال موفقیت پس از ثبت + پاک شدن خطای قرمز فیلد به محض اصلاح.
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

    /**
     * نرمال‌سازی شماره موبایل به فرم 09xxxxxxxxx.
     * پذیرفته: 09010742410 ، 9010742410 ، 989010742410 ، +98/0098…
     * @returns {string} شماره نرمال‌شده یا '' اگر هنوز معتبر نباشد
     */
    function normalizeMobile(raw) {
        var d = normalizeDigits(raw).replace(/\D/g, '');

        if (d.slice(0, 4) === '0098') {
            d = '0' + d.slice(4);
        } else if (d.slice(0, 2) === '98' && d.length === 12) {
            d = '0' + d.slice(2);
        } else if (d.slice(0, 1) === '9' && d.length === 10) {
            d = '0' + d;
        }

        return /^09\d{9}$/.test(d) ? d : '';
    }

    /* ================= مودال موفقیت ================= */

    function showSuccessModal(messageText, onClose) {
        var modal = document.createElement('div');
        modal.className = 'poolino-modal';
        modal.setAttribute('dir', 'rtl');
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-label', 'ثبت موفق درخواست');
        modal.innerHTML =
            '<div class="poolino-modal__overlay"></div>' +
            '<div class="poolino-modal__card">' +
                '<div class="poolino-modal__glow" aria-hidden="true"></div>' +
                '<div class="poolino-modal__icon" aria-hidden="true">' +
                    '<svg viewBox="0 0 52 52">' +
                        '<circle class="poolino-modal__icon-circle" cx="26" cy="26" r="24" fill="none"/>' +
                        '<path class="poolino-modal__icon-check" fill="none" d="M15 27.2l7.6 7.6L37.4 20"/>' +
                    '</svg>' +
                '</div>' +
                '<h3 class="poolino-modal__title">درخواست شما ثبت شد</h3>' +
                '<p class="poolino-modal__text"></p>' +
                '<button type="button" class="poolino-modal__btn">متوجه شدم</button>' +
            '</div>';

        modal.querySelector('.poolino-modal__text').textContent = messageText;
        document.body.appendChild(modal);

        var closed = false;
        function close() {
            if (closed) { return; }
            closed = true;
            modal.classList.remove('is-open');
            document.removeEventListener('keydown', onKey);
            setTimeout(function () {
                if (modal.parentNode) { modal.parentNode.removeChild(modal); }
                if (onClose) { onClose(); }
            }, reducedMotion ? 0 : 260);
        }
        function onKey(e) {
            if (e.key === 'Escape') { close(); }
        }

        modal.querySelector('.poolino-modal__btn').addEventListener('click', close);
        modal.querySelector('.poolino-modal__overlay').addEventListener('click', close);
        document.addEventListener('keydown', onKey);

        // باز شدن با انیمیشن در فریم بعد
        requestAnimationFrame(function () {
            requestAnimationFrame(function () {
                modal.classList.add('is-open');
                modal.querySelector('.poolino-modal__btn').focus();
            });
        });
    }

    /* ================= فرم ================= */

    function initForm(form) {
        // جلوگیری از مقداردهی دوباره (و ثبت دوباره) اگر اسکریپت دوبار لود شود
        if (form.dataset.poolinoInit) { return; }
        form.dataset.poolinoInit = '1';

        var range = form.querySelector('.poolino-slider__range');
        var trackWrap = form.querySelector('.poolino-slider__track');
        var bubble = form.querySelector('[data-poolino-bubble]');
        var valueEl = form.querySelector('[data-poolino-value]');
        var minEl = form.querySelector('[data-poolino-min]');
        var maxEl = form.querySelector('[data-poolino-max]');
        var phone = form.querySelector('#poolino-phone');
        var message = form.querySelector('.poolino-form__message');
        var submitBtn = form.querySelector('.poolino-form__submit');
        var submitLabel = form.querySelector('.poolino-form__submit-label');
        var unit = form.dataset.unit || 'تومان';
        var FIELDS = ['#poolino-name', '#poolino-phone', '#poolino-city'];

        /* ---------- اسلایدر ---------- */

        var THUMB = 28;      // هم‌اندازه با CSS دستگیره
        var lastValue = null;
        var lastVibe = 0;
        var hideTimer = null;

        function rangeNumbers() {
            return {
                val: Number(range.value),
                min: Number(range.min),
                max: Number(range.max)
            };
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

        function renderSlider() {
            var n = rangeNumbers();
            var percent = ((n.val - n.min) / (n.max - n.min)) * 100;

            range.style.setProperty('--poolino-fill', percent + '%');
            valueEl.textContent = faFormat.format(n.val) + ' ' + unit;
            positionBubble();
        }

        function onRangeInput() {
            var n = rangeNumbers();

            renderSlider();
            showBubble();
            hideBubbleSoon();

            // ویبره در موبایل — با فاصله، که در درگ سریع «ویز» نکند
            if (lastValue !== null && n.val !== lastValue && navigator.vibrate && !reducedMotion) {
                var now = Date.now();
                if (now - lastVibe > 120) {
                    try { navigator.vibrate(3); } catch (e) { /* بی‌صدا */ }
                    lastVibe = now;
                }
            }
            lastValue = n.val;
        }

        if (range) {
            var n = rangeNumbers();
            minEl.textContent = 'حداقل ' + amountInWords(n.min, unit);
            maxEl.textContent = 'حداکثر ' + amountInWords(n.max, unit);

            range.addEventListener('input', onRangeInput);
            range.addEventListener('pointerdown', showBubble);
            range.addEventListener('pointerup', hideBubbleSoon);
            range.addEventListener('focus', showBubble);
            range.addEventListener('blur', hideBubbleSoon);
            window.addEventListener('resize', positionBubble);

            renderSlider();
            lastValue = n.val;
        }

        /* ---------- فیلدها ---------- */

        /** قوانین اعتبار هر فیلد */
        function fieldValid(sel, input) {
            var v = input.value.trim();
            if (sel === '#poolino-phone') { return normalizeMobile(v) !== ''; }
            if (sel === '#poolino-name') { return v.length >= 3; }
            return v.length >= 2; // شهر
        }

        if (phone) {
            phone.addEventListener('input', function () {
                // فقط رقم؛ تا ۱۴ رقم برای فرمت 0098xxxxxxxxxx
                phone.value = normalizeDigits(phone.value).replace(/\D/g, '').slice(0, 14);
            });

            // با خروج از فیلد، شماره معتبر به فرم استاندارد 09 تبدیل می‌شود
            phone.addEventListener('blur', function () {
                var normalized = normalizeMobile(phone.value);
                if (normalized !== '') { phone.value = normalized; }
            });
        }

        // اعتبارسنجی زنده: قرمزی فقط وقتی برداشته می‌شود که فیلد واقعاً معتبر شود
        FIELDS.forEach(function (sel) {
            var input = form.querySelector(sel);
            if (!input) { return; }
            input.addEventListener('input', function () {
                if (input.classList.contains('is-invalid') && fieldValid(sel, input)) {
                    input.classList.remove('is-invalid');
                }
            });
        });

        function clearInvalid() {
            FIELDS.forEach(function (sel) {
                var input = form.querySelector(sel);
                if (input) { input.classList.remove('is-invalid'); }
            });
        }

        /* ---------- پیام‌ها و ارسال ---------- */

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
            FIELDS.forEach(function (sel) {
                var input = form.querySelector(sel);
                var valid = fieldValid(sel, input);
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

            // شماره با هر فرمتی وارد شده باشد، استاندارد 09 ارسال می‌شود
            if (phone) { phone.value = normalizeMobile(phone.value); }

            var data = new FormData(form);
            data.append('action', 'poolino_submit');
            data.append('nonce', poolinoForm.nonce);

            setSending(true);

            fetch(poolinoForm.ajaxUrl, { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    var payload = json.data || {};
                    if (json.success) {
                        form.reset();
                        clearInvalid();
                        renderSlider();
                        showSuccessModal(payload.message, function () {
                            submitBtn.focus();
                        });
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
