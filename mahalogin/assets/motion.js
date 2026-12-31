'use strict';

(() => {
    const motion = window.matchMedia('(hover: hover) and (pointer: fine) and (prefers-reduced-motion: no-preference)');
    for (const stage of document.querySelectorAll('.mhl-stage')) {
        let frame = 0;
        let pointer;
        const reset = () => {
            if (frame) {
                cancelAnimationFrame(frame);
                frame = 0;
            }
            for (const name of ['art-x', 'art-y', 'aura-x', 'aura-y']) {
                stage.style.removeProperty('--mhl-' + name);
            }
        };

        stage.addEventListener('pointermove', (event) => {
            if (!motion.matches || event.pointerType !== 'mouse') {
                return;
            }
            pointer = event;
            if (frame) {
                return;
            }
            frame = requestAnimationFrame(() => {
                frame = 0;
                const box = stage.getBoundingClientRect();
                const x = (pointer.clientX - box.left) / box.width - .5;
                const y = (pointer.clientY - box.top) / box.height - .5;
                stage.style.setProperty('--mhl-art-x', (x * 24).toFixed(1) + 'px');
                stage.style.setProperty('--mhl-art-y', (y * 18).toFixed(1) + 'px');
                stage.style.setProperty('--mhl-aura-x', (-x * 34).toFixed(1) + 'px');
                stage.style.setProperty('--mhl-aura-y', (-y * 26).toFixed(1) + 'px');
            });
        }, {passive:true});
        stage.addEventListener('pointerleave', reset);
        motion.addEventListener('change', reset);
    }
})();
