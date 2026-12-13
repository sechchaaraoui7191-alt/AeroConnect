document.querySelectorAll('[data-user-statistics]').forEach((chart) => {
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    let played = false;
    if (!reducedMotion.matches) {
        chart.querySelectorAll('[data-chart-line]').forEach((line) => {
            line.style.strokeDasharray = '1 1';
            line.style.strokeDashoffset = '1';
        });
        chart.querySelectorAll('[data-chart-point]').forEach((point) => { point.style.opacity = '0'; });
    }
    const reveal = () => {
        if (played) return;
        played = true;
        if (reducedMotion.matches) {
            chart.querySelectorAll('[data-chart-line]').forEach((line) => { line.style.strokeDashoffset = '0'; });
            chart.querySelectorAll('[data-chart-point]').forEach((point) => { point.style.opacity = '1'; });
            return;
        }
        chart.querySelectorAll('[data-chart-series]').forEach((series, index) => {
            const delay = index * 1200;
            const line = series.querySelector('[data-chart-line]');
            line?.animate([
                { strokeDasharray: '1 1', strokeDashoffset: 1 },
                { strokeDasharray: '1 1', strokeDashoffset: 0 },
            ], { duration: 1100, delay, easing: 'ease-in-out', fill: 'both' });
            series.querySelectorAll('[data-chart-point]').forEach((point) => {
                point.animate([{ opacity: 0 }, { opacity: 1 }], {
                    duration: 200, delay: delay + Number(point.dataset.chartPoint) / 6 * 1100,
                    fill: 'both',
                });
            });
        });
    };
    if ('IntersectionObserver' in window) {
        const observer = new IntersectionObserver((entries) => {
            if (entries.some((entry) => entry.isIntersecting)) { reveal(); observer.disconnect(); }
        }, { threshold: 0.25 });
        observer.observe(chart);
    } else reveal();
});
