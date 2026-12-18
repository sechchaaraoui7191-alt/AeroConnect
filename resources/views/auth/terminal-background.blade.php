<div class="auth-terminal-background" aria-hidden="true">
    <img src="{{ asset('media/auth/runway-sunset.png') }}" alt="" fetchpriority="high">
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
    .auth-register .auth-register-card {
        background: rgb(9 20 38 / 24%); border-color: rgb(255 255 255 / 30%);
        backdrop-filter: blur(8px); color: #fff;
    }
    .auth-register .auth-register-header,
    .auth-register #step-role > button,
    .auth-register #admin-fields,
    .auth-register input,
    .auth-register select,
    .auth-register #admin-fields .flex,
    .auth-register form > .grid .flex {
        background: transparent !important; background-image: none !important;
        border-color: rgb(255 255 255 / 45%); color: #fff;
    }
    .auth-register .auth-register-header,
    .auth-register #main-subtitle,
    .auth-register #step-role .font-bold,
    .auth-register #step-role .text-xs,
    .auth-register #step-role span,
    .auth-register label,
    .auth-register a, .auth-register a:visited,
    .auth-register #step-form > .flex button,
    .auth-register .text-slate-500, .auth-register .text-slate-400 {
        color: #fff;
    }
    .auth-register #step-role > button:hover { background: rgb(255 255 255 / 12%) !important; }
    .auth-register #role-badge { background: transparent; color: #fff; }
    .auth-register input::placeholder { color: #dce5ef; }
    .auth-register select option { background: #17243b; color: #fff; }
    .auth-register [class*="text-red-"] { color: #ffd1c9; }
</style>
