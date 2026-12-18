<div class="auth-terminal-background" aria-hidden="true">
    <img src="{{ asset('media/auth/terminal-sunset.png') }}" alt="" fetchpriority="high">
</div>
<style>
    .auth-register { isolation: isolate; }
    .auth-terminal-background {
        position: fixed; inset: 0; z-index: -1; overflow: hidden;
        pointer-events: none; background: #17243b;
    }
    .auth-terminal-background img {
        display: block; width: 100%; height: 100%; object-fit: cover; object-position: center;
    }
    .auth-terminal-background::after {
        content: ''; position: absolute; inset: 0;
        background: linear-gradient(180deg, rgb(9 20 38 / 15%), rgb(9 20 38 / 35%));
    }
</style>
