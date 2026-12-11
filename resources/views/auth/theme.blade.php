<style>
    .auth-page {
        --auth-background: #f1f5fb;
        --auth-blue: #2563eb;
        --auth-ink: #17243b;
        --auth-border: #dbe3ef;
        background: var(--auth-background) !important;
        background-image: none !important;
        color: var(--auth-ink);
        font-family: Arial, sans-serif;
    }
    .auth-page .card, .auth-page .auth-register-card {
        background: #fff;
        border: 1px solid var(--auth-border);
        border-radius: 16px;
        box-shadow: none;
    }
    .auth-page .brand { color: var(--auth-blue); }
    .auth-page a, .auth-page a:visited { color: #1d4ed8; }
    .auth-page input, .auth-page select { color: var(--auth-ink); }
    .auth-page input:focus, .auth-page select:focus {
        outline: 3px solid #93c5fd;
        outline-offset: 2px;
    }
    .auth-page input[aria-invalid="true"] { border-color: #b91c1c; }
    .auth-page button[type="submit"], .auth-page .auth-submit {
        background: var(--auth-blue);
        background-image: none;
        color: #fff;
        border: 0;
        border-radius: 8px;
        box-shadow: none;
        transform: none;
    }
    .auth-page button[type="submit"]:hover:not(:disabled), .auth-page .auth-submit:hover:not(:disabled) {
        background: #1d4ed8;
        box-shadow: none;
        transform: none;
    }
    .auth-page button:disabled { opacity: .5; cursor: not-allowed; }
    .auth-page .error { color: #b91c1c; }
    .auth-page .help { color: #475569; }
    .auth-register .auth-register-header {
        background: white;
        background-image: none;
        color: var(--auth-ink);
        border-bottom: 1px solid var(--auth-border);
    }
    .auth-register #main-subtitle { color: #64748b; }
    .auth-register #step-role > button {
        background: #f8faff;
        border-color: var(--auth-border);
    }
    .auth-register #step-role > button:hover { background: #eef4ff; border-color: var(--auth-blue); }
    .auth-register #step-role .font-bold, .auth-register label { color: var(--auth-ink); }
    .auth-register #role-badge { background: #eaf1ff; color: #1d4ed8; }
    .auth-register #admin-fields { background: #f5f8ff; border-color: var(--auth-border); }
    .auth-register input, .auth-register select,
    .auth-register #admin-fields .flex, .auth-register form > .grid .flex {
        border-color: #94a3b8;
    }
    .auth-register input::placeholder { color: #64748b; }
</style>
