<div class="auth-terminal-background" aria-hidden="true">
    <img src="{{ asset('media/auth/wing-sunset.png') }}" alt="" fetchpriority="high">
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
    .auth-page .auth-page-card {
        background: rgb(9 20 38 / 24%); border-color: rgb(255 255 255 / 30%);
        backdrop-filter: blur(8px); color: #fff;
    }
    .auth-page .auth-page-header,
    .auth-page #step-role > button,
    .auth-page #admin-fields,
    .auth-page input,
    .auth-page select,
    .auth-page #admin-fields .flex,
    .auth-page form > .grid .flex {
        background: transparent !important; background-image: none !important;
        border-color: rgb(255 255 255 / 45%); color: #fff;
    }
    .auth-page .auth-page-header,
    .auth-page #main-subtitle,
    .auth-page #step-role .font-bold,
    .auth-page #step-role .text-xs,
    .auth-page #step-role span,
    .auth-page label,
    .auth-page a, .auth-page a:visited,
    .auth-page #step-form > .flex button,
    .auth-page .text-slate-500, .auth-page .text-slate-400 {
        color: #fff;
    }
    .auth-page #step-role > button:hover { background: rgb(255 255 255 / 12%) !important; }
    .auth-page #role-badge { background: transparent; color: #fff; }
    .auth-page input::placeholder { color: #dce5ef; }
    .auth-page select option { background: #17243b; color: #fff; }
    .auth-page [class*="text-red-"] { color: #ffd1c9; }
.auth-page .brand, .auth-page .help, .auth-page .links, .auth-page p { color: #eef4ff; }
    .auth-page .card input { background: transparent; color: white; border-color: #ffffff73; }
    .auth-page .card a, .auth-page .card a:visited { color: #d8e8ff; }
    .auth-page .status { background: #123e3880; color: #d8fff0; border-color: #86efac66; }
    .auth-page .error { color: #ffd1c9; }
</style>
