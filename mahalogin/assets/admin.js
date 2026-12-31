'use strict';

(() => {
    const field = document.querySelector('#mhl-logo');
    const pick = document.querySelector('#mhl-pick-logo');
    const clear = document.querySelector('#mhl-clear-logo');
    if (!field || !pick || !clear || !window.wp?.media) {
        return;
    }
    let media;
    pick.addEventListener('click', () => {
        if (!media) {
            media = wp.media({
                title: 'انتخاب لوگوی مهالاگین',
                button: { text: 'استفاده از این تصویر' },
                library: { type: 'image' },
                multiple: false,
            });
            media.on('select', () => {
                field.value = media.state().get('selection').first().id;
            });
        }
        media.open();
    });
    clear.addEventListener('click', () => {
        field.value = '0';
    });
})();
