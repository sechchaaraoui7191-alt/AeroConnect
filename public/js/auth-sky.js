(() => {
    const scene = document.querySelector('[data-sky-login]');
    if (!scene) return;
    const panel = scene.querySelector('[data-sky-panel]');
    const plane = scene.querySelector('[data-sky-plane]');
    const image = scene.querySelector('[data-sky-plane-image]');
    const open = scene.querySelector('[data-sky-open]');
    const video = scene.querySelector('[data-sky-video]');
    const hint = scene.querySelector('[data-sky-hint]');
    if (!panel || !plane || !open) return;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine) and (min-width: 701px)');
    let locked = scene.dataset.keepVisible === 'true';
    let approached = false;
    let frame = null;
    let point = null;
    let enabled = false;

    const reveal = (value) => {
        const progress = locked || !enabled ? 1 : Math.max(0, Math.min(1, value));
        scene.style.setProperty('--login-reveal', String(progress));
        panel.inert = progress < .85;
    };
    const keepVisible = () => {
        locked = true;
        reveal(1);
    };
    const configure = () => {
        enabled = finePointer.matches && !reduced.matches && !!image?.complete && image.naturalWidth > 0;
        scene.classList.toggle('sky-proximity-ready', enabled);
        hint.textContent = enabled ? 'Approchez votre curseur de l’avion pour vous connecter.' : 'Touchez l’avion ou connectez-vous ci-dessous.';
        reveal(0);
        if (video) {
            video.muted = true;
            if (reduced.matches || navigator.connection?.saveData) {
                video.autoplay = false;
                video.pause();
            } else {
                video.autoplay = true;
                video.play()?.catch(() => {});
            }
        }
    };
    const distance = (x, y, rect) => Math.hypot(Math.max(rect.left - x, 0, x - rect.right), Math.max(rect.top - y, 0, y - rect.bottom));
    const updatePointer = () => {
        frame = null;
        if (!point || !enabled || locked) return;
        const planeRect = plane.getBoundingClientRect();
        const nearPlane = 1 - distance(point.x, point.y, planeRect) / 340;
        if (nearPlane > .9) approached = true;
        const nearPanel = approached ? 1 - distance(point.x, point.y, panel.getBoundingClientRect()) / 220 : 0;
        reveal(Math.max(nearPlane, nearPanel));
        scene.style.setProperty('--plane-x', `${Math.max(-10, Math.min(10, (point.x - window.innerWidth / 2) / 65))}px`);
        scene.style.setProperty('--plane-y', `${Math.max(-7, Math.min(7, (point.y - window.innerHeight / 2) / 70))}px`);
    };
    document.addEventListener('pointermove', (event) => {
        if (event.pointerType === 'touch') return;
        point = { x: event.clientX, y: event.clientY };
        if (frame === null) frame = window.requestAnimationFrame(updatePointer);
    }, { passive: true });
    document.documentElement.addEventListener('pointerleave', () => { if (!locked) reveal(0); });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Tab') keepVisible();
    });
    panel.addEventListener('focusin', keepVisible);
    panel.addEventListener('input', keepVisible);
    const showForm = () => {
        keepVisible();
        panel.querySelector('input:not([type="hidden"])')?.focus({ preventScroll: true });
        if (!finePointer.matches) panel.scrollIntoView({ behavior: reduced.matches ? 'auto' : 'smooth', block: 'center' });
    };
    plane.addEventListener('click', showForm);
    open.addEventListener('click', showForm);
    image?.addEventListener('load', configure);
    image?.addEventListener('error', () => { enabled = false; keepVisible(); scene.classList.remove('sky-proximity-ready'); });
    reduced.addEventListener('change', configure);
    finePointer.addEventListener('change', configure);
    document.addEventListener('visibilitychange', () => {
        if (!video) return;
        if (document.hidden) video.pause();
        else if (!reduced.matches && !navigator.connection?.saveData) video.play()?.catch(() => {});
    });
    configure();
})();
