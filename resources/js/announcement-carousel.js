document.querySelectorAll('[data-announcement-carousel]').forEach((gallery) => {
    const track = gallery.querySelector('.ps-gallery-track');
    const slides = [...gallery.querySelectorAll('.ps-gallery-slide')];
    const dots = [...gallery.querySelectorAll('.ps-gallery-dots a')];
    if (!track || slides.length < 2) return;

    const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let paused = motion.matches;
    let hovered = false;
    let lastInteraction = 0;
    const control = document.createElement('button');
    control.type = 'button';
    control.className = 'announcement-autoplay-toggle';
    gallery.append(control);
    gallery.classList.add('has-autoplay');

    const updateControl = () => {
        control.textContent = paused ? '▶' : 'Ⅱ';
        control.setAttribute('aria-label', paused ? 'Démarrer le défilement des photos' : 'Mettre les photos en pause');
        control.setAttribute('aria-pressed', String(paused));
    };
    const currentIndex = () => track.clientWidth ? Math.max(0, Math.min(slides.length - 1, Math.round(track.scrollLeft / track.clientWidth))) : 0;
    const updateDots = () => dots.forEach((dot, index) => {
        const active = index === currentIndex();
        dot.classList.toggle('is-current', active);
        if (active) dot.setAttribute('aria-current', 'true');
        else dot.removeAttribute('aria-current');
    });
    const goTo = (index) => track.scrollTo({ left: index * track.clientWidth, behavior: motion.matches ? 'auto' : 'smooth' });

    control.addEventListener('click', () => {
        paused = !paused;
        lastInteraction = Date.now();
        updateControl();
    });
    gallery.addEventListener('mouseenter', () => { hovered = true; });
    gallery.addEventListener('mouseleave', () => { hovered = false; });
    gallery.addEventListener('pointerdown', () => { lastInteraction = Date.now(); });
    gallery.addEventListener('keydown', () => { lastInteraction = Date.now(); });
    gallery.addEventListener('click', (event) => {
        const link = event.target.closest('.ps-gallery-arrow, .ps-gallery-dots a');
        if (!link || !gallery.contains(link)) return;
        const index = slides.findIndex((slide) => `#${slide.id}` === link.getAttribute('href'));
        if (index < 0) return;
        event.preventDefault();
        lastInteraction = Date.now();
        goTo(index);
    });
    track.addEventListener('scroll', updateDots, { passive: true });
    motion.addEventListener('change', () => {
        if (motion.matches) paused = true;
        updateControl();
    });
    updateControl();
    updateDots();
    window.setInterval(() => {
        const bounds = gallery.getBoundingClientRect();
        const focused = gallery.contains(document.activeElement) && document.activeElement !== control;
        if (paused || hovered || document.hidden || focused || Date.now() - lastInteraction < 4000 || bounds.bottom <= 0 || bounds.top >= window.innerHeight) return;
        goTo((currentIndex() + 1) % slides.length);
    }, 4000);
});
