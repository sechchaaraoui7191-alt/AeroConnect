(() => {
    const scene = document.querySelector('[data-sky-login]');
    if (!scene) return;
    const panel = scene.querySelector('[data-sky-panel]');
    const plane = scene.querySelector('[data-sky-plane]');
    const image = scene.querySelector('[data-sky-plane-image]');
    const underside = scene.querySelector('[data-sky-plane-under]');
    const open = scene.querySelector('[data-sky-open]');
    const video = scene.querySelector('[data-sky-video]');
    if (!panel || !plane || !open) return;

    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    let progress = scene.dataset.keepVisible === 'true' || reduced.matches ? 1 : 0;
    let previousPoint = null;
    let distance = 0;
    let takingOff = false;
    let targetProgress = progress;
    let smoothingFrame = null;
    let underReady = !!underside?.complete && underside.naturalWidth > 0;
    const clamp = (value) => Math.max(0, Math.min(1, value));
    const smooth = (start, end, value) => {
        const t = clamp((value - start) / (end - start));
        return t * t * (3 - 2 * t);
    };
    const render = () => {
        scene.style.setProperty('--flight-progress', String(progress));
        const exit = 1 - smooth(.84, 1, progress);
        // The poses never overlap: the cloud passage conceals the change in viewpoint.
        scene.style.setProperty('--plane-front-opacity', String((underReady ? 1 - smooth(.27, .36, progress) : 1) * exit));
        scene.style.setProperty('--plane-under-opacity', String((underReady ? smooth(.40, .50, progress) : 0) * exit));
        scene.style.setProperty('--plane-rise', `${smooth(.28, 1, progress) * -140}svh`);
        scene.style.setProperty('--plane-scale', String(1 + smooth(0, .65, progress) * .95));
        scene.style.setProperty('--form-reveal', String(smooth(.50, .98, progress)));
        scene.style.setProperty('--cloud-wash', String(smooth(.24, .38, progress) * (1 - smooth(.41, .56, progress)) * .72));
        scene.classList.toggle('sky-flight-started', progress > .50);
        scene.classList.toggle('sky-flight-complete', progress >= 1);
        panel.inert = progress < 1;
        plane.inert = progress >= 1;
    };
    const showForm = (focus = false) => {
        takingOff = false;
        if (smoothingFrame !== null) window.cancelAnimationFrame(smoothingFrame);
        smoothingFrame = null;
        progress = 1;
        targetProgress = 1;
        render();
        if (focus) panel.querySelector('input:not([type="hidden"])')?.focus({ preventScroll: true });
    };
    const followCursor = () => {
        if (smoothingFrame !== null) return;
        let previousTime = null;
        const animate = (time) => {
            smoothingFrame = null;
            if (takingOff) return;
            const elapsed = previousTime === null ? 16 : Math.min(50, time - previousTime);
            previousTime = time;
            progress += (targetProgress - progress) * (1 - Math.exp(-elapsed / 110));
            if (targetProgress - progress < .0004) progress = targetProgress;
            render();
            if (progress < targetProgress) smoothingFrame = window.requestAnimationFrame(animate);
        };
        smoothingFrame = window.requestAnimationFrame(animate);
    };
    const takeOff = () => {
        if (reduced.matches || progress >= 1) return showForm(true);
        if (takingOff) return;
        takingOff = true;
        const from = progress;
        let started = null;
        const animate = (time) => {
            if (!takingOff) return;
            started ??= time;
            const t = clamp((time - started) / 1600);
            progress = from + (1 - from) * smooth(0, 1, t);
            render();
            if (t < 1) window.requestAnimationFrame(animate);
            else showForm(true);
        };
        window.requestAnimationFrame(animate);
    };
    document.addEventListener('pointermove', (event) => {
        if (progress >= 1 || takingOff || reduced.matches || event.pointerType === 'touch') return;
        const point = { x: event.clientX, y: event.clientY };
        if (previousPoint) {
            distance += Math.min(80, Math.hypot(point.x - previousPoint.x, point.y - previousPoint.y));
            targetProgress = Math.min(1, distance / 1000);
            // Finish the short cloud passage even if the pointer pauses halfway through it.
            if (targetProgress > .28 && targetProgress < .55) {
                targetProgress = .55;
                distance = 550;
            }
            followCursor();
        }
        previousPoint = point;
    }, { passive: true });
    document.documentElement.addEventListener('pointerleave', () => { previousPoint = null; });
    document.addEventListener('keydown', (event) => { if (event.key === 'Tab') showForm(); });
    plane.addEventListener('click', takeOff);
    open.addEventListener('click', takeOff);
    panel.addEventListener('focusin', () => showForm());
    panel.addEventListener('input', () => showForm());
    image?.addEventListener('error', () => showForm());
    underside?.addEventListener('load', () => { underReady = true; render(); });
    underside?.addEventListener('error', () => { underReady = false; render(); });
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
