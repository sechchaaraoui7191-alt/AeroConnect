<div class="auth-cloud-background" aria-hidden="true">
    <video autoplay muted loop playsinline preload="metadata" tabindex="-1" data-auth-clouds>
        <source src="{{ asset('media/auth/clouds.mp4') }}" type="video/mp4">
    </video>
</div>
<style>
    .auth-page { isolation: isolate; }
    .auth-cloud-background {
        position: fixed; inset: 0; z-index: -1; overflow: hidden;
        pointer-events: none; background: #8ebbd8;
    }
    .auth-cloud-background video { width: 100%; height: 100%; object-fit: cover; }
    .auth-cloud-background::after {
        content: ''; position: absolute; inset: 0; background: rgb(235 244 255 / 14%);
    }
</style>
<script>
    (() => {
        const video = document.querySelector('[data-auth-clouds]');
        const motion = window.matchMedia('(prefers-reduced-motion: reduce)');
        const update = () => {
            video.muted = true;
            if (document.hidden || motion.matches || navigator.connection?.saveData) {
                video.autoplay = false;
                video.pause();
            } else {
                video.autoplay = true;
                video.play()?.catch(() => {});
            }
        };
        document.addEventListener('visibilitychange', update);
        motion.addEventListener('change', update);
        update();
    })();
</script>
