<div class="auth-terminal-background" aria-hidden="true">
    <img src="{{ asset('media/auth/landing-sunset-hd.png') }}" alt="" fetchpriority="high">
</div>
<style>
    .auth-login-layout { width: min(100%, 440px); }
    .auth-page { isolation: isolate; }
    .auth-terminal-background {
        position: fixed; inset: 0; z-index: -1; overflow: hidden;
        pointer-events: none; background: #17243b;
    }
    .auth-terminal-background img {
        display: block; width: 100%; height: 100%; object-fit: cover; object-position: center 45%;
    }
    .auth-terminal-background::after {
        content: ''; position: absolute; inset: 0;
        background: linear-gradient(180deg, rgb(9 20 38 / 15%), rgb(9 20 38 / 35%));
    }
</style>
