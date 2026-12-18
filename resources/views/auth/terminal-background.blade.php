<div class="auth-terminal-background" aria-hidden="true">
    <img src="{{ asset('media/auth/airport-sunset-original.png') }}" alt="" fetchpriority="high">
</div>
<style>
    .auth-login-layout { width: min(100%, 440px); }
    .auth-page .brand, .auth-register #main-title { display: flex; align-items: center; gap: 10px; }
    .auth-register #main-title { justify-content: center; }
    .auth-brand-icon { flex-shrink: 0; color: #60a5fa; }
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
<style>
    body.auth-page .card,
    body.auth-page .auth-register-card {
        background: rgb(15 35 65 / 60%) !important;
        border-radius: 20px;
        border: 1px solid rgb(255 255 255 / 28%);
        backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px);
        color: #f8fafc;
        box-shadow: 0 18px 55px rgb(0 0 0 / 22%);
    }
    body.auth-page .auth-register-header,
    body.auth-page #step-role > button,
    body.auth-page #admin-fields {
        background: transparent !important; background-image: none !important;
        border-color: rgb(255 255 255 / 30%); color: #f8fafc;
    }
    body.auth-page .card input,
    body.auth-page .auth-register-card input,
    body.auth-page .auth-register-card select,
    body.auth-page #admin-fields .flex,
    body.auth-page #step-form > .grid .flex {
        background: rgb(10 27 50 / 40%) !important;
        color: #fff; border-color: rgb(255 255 255 / 48%);
        border-radius: 10px;
    }
    body.auth-page .card label,
    body.auth-page .auth-register-card label,
    body.auth-page .auth-register-header,
    body.auth-page #step-role .font-bold,
    body.auth-page #step-role .text-xs,
    body.auth-page #step-role span,
    body.auth-page #main-subtitle,
    body.auth-page .help,
    body.auth-page .links,
    body.auth-page .text-slate-500,
    body.auth-page .text-slate-400 { color: #f1f5f9; }
    body.auth-page .brand,
    body.auth-page a, body.auth-page a:visited,
    body.auth-page #step-form > .flex button { color: #c4ddff; }
    body.auth-page input::placeholder { color: #cbd5e1; opacity: 1; }
    body.auth-page #role-badge { background: transparent; color: #e0edff; }
    body.auth-page #step-role > button:hover { background: rgb(255 255 255 / 12%) !important; }
    body.auth-page select option { background: #17243b; color: #fff; }
    body.auth-page .error, body.auth-page [class*="text-red-"] { color: #ffd3cc; }
    body.auth-page .status { background: #133b32; color: #dcfce7; border-color: #86efac; }
    body.auth-page input:focus, body.auth-page select:focus { outline: 3px solid #93c5fd; outline-offset: 2px; }
    body.auth-page .brand {
        font-family: Georgia, 'Times New Roman', serif;
        font-size: 25px; font-weight: 700; letter-spacing: -.8px; color: #f8fafc;
    }
    body.auth-page h1, body.auth-page #main-title {
        font-family: Georgia, 'Times New Roman', serif;
        font-size: clamp(25px, 3vw, 30px); font-weight: 700;
        line-height: 1.2; letter-spacing: -.6px;
    }
    body.auth-page button[type="submit"], body.auth-page .auth-submit {
        background: #0057ff; border-radius: 22px;
        min-height: 44px; font-weight: 700;
        box-shadow: 0 4px 12px #0057ff20;
    }
    body.auth-page button[type="submit"]:hover:not(:disabled),
    body.auth-page .auth-submit:hover:not(:disabled) { background: #004ce0; }
</style>
