(() => {
    const scene = document.querySelector('[data-sky-login]');
    if (!scene) return;
    const panel = scene.querySelector('[data-sky-panel]');
    const plane = scene.querySelector('[data-sky-plane]');
    const image = scene.querySelector('[data-sky-plane-image]');
    const open = scene.querySelector('[data-sky-open]');
    const video = scene.querySelector('[data-sky-video]');
    if (!panel || !plane || !open) return;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    let progress = scene.dataset.keepVisible === 'true' || reduced.matches ? 1 : 0;
    let previousPoint = null;
    let distance = 0;
    const render = () => {
        scene.style.setProperty('--flight-progress', String(progress));
        scene.classList.toggle('sky-flight-started', progress > .2);
        scene.classList.toggle('sky-flight-complete', progress >= 1);
        panel.inert = progress < 1;
        plane.inert = progress >= 1;
    };
    const showForm = (focus = false) => {
        progress = 1;
        render();
        if (focus) panel.querySelector('input:not([type="hidden"])')?.focus({ preventScroll: true });
    };
    document.addEventListener('pointermove', (event) => {
        if (progress >= 1 || reduced.matches || event.pointerType === 'touch') return;
        const point = { x: event.clientX, y: event.clientY };
        if (previousPoint) {
            distance += Math.min(80, Math.hypot(point.x - previousPoint.x, point.y - previousPoint.y));
            progress = Math.min(1, distance / 1000);
            render();
        }
        previousPoint = point;
    }, { passive: true });
    document.documentElement.addEventListener('pointerleave', () => { previousPoint = null; });
    document.addEventListener('keydown', (event) => { if (event.key === 'Tab') showForm(); });
    plane.addEventListener('click', () => showForm(true));
    open.addEventListener('click', () => showForm(true));
    panel.addEventListener('focusin', () => showForm());
    panel.addEventListener('input', () => showForm());
    image?.addEventListener('error', () => showForm());
    if (image?.complete && image.naturalWidth === 0) showForm();
    const updateVideo = () => {
        if (!video) return;
        video.muted = true;
        if (document.hidden || reduced.matches || navigator.connection?.saveData) {
            video.autoplay = false;
            video.pause();
        } else {
            video.autoplay = true;
            video.play()?.catch(() => {});
        }
    };
    reduced.addEventListener('change', () => {
        if (reduced.matches) showForm();
        updateVideo();
    });
    document.addEventListener('visibilitychange', updateVideo);
    render();
    updateVideo();
})();
