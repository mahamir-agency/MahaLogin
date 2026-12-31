(() => {
    const selector = '.mhl-header-control';
    const template = document.getElementById('mhl-account-control-template');
    for (const slot of document.querySelectorAll('#mh7-header .mh7-actions')) {
        if (!template || slot.querySelector(selector)) continue;
        const legacy = slot.querySelector(':scope > .mhl-header-account, :scope > a.mhl-inline-account');
        if (legacy) {
            legacy.replaceWith(template.content.cloneNode(true));
        } else {
            slot.prepend(template.content.cloneNode(true));
        }
    }

    document.addEventListener('click', event => {
        for (const control of document.querySelectorAll(selector + '[open]')) {
            if (!control.contains(event.target)) control.open = false;
        }
    });

    document.addEventListener('keydown', event => {
        if (event.key !== 'Escape' || !(event.target instanceof Element)) return;
        const control = event.target.closest(selector + '[open]');
        if (!control) return;
        control.open = false;
        control.querySelector('summary').focus();
        event.preventDefault();
        event.stopPropagation();
    }, true);
})();
