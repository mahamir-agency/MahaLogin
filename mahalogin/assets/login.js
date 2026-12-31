'use strict';

document.querySelectorAll('.mhl-toggle').forEach((button) => {
    const input = button.parentElement.querySelector('input');
    button.hidden = false;
    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.setAttribute('aria-pressed', String(visible));
        button.textContent = visible ? 'پنهان کردن رمز' : 'نمایش رمز';
    });
});

document.querySelectorAll('.mhl-resend button[data-wait]').forEach((button) => {
    const deadline = Date.now() + Number(button.dataset.wait) * 1000;
    const label = button.textContent;
    const update = () => {
        const seconds = Math.max(0, Math.ceil((deadline - Date.now()) / 1000));
        button.disabled = seconds > 0;
        button.textContent = seconds > 0 ? label + ' (' + seconds.toLocaleString('fa-IR') + ' ثانیه)' : label;
        if (seconds > 0) {
            setTimeout(update, 1000);
        }
    };
    update();
});
