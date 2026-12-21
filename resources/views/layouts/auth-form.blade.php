<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'AeroConnect')</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0; min-height: 100vh; display: grid; place-items: center;
            padding: 20px; background: #f1f5fb; color: #17243b;
            font-family: Arial, sans-serif; line-height: 1.6;
        }
        .card {
            width: 100%; max-width: 460px; padding: 32px;
            background: white; border: 1px solid #dbe3ef; border-radius: 16px;
        }
        .brand { color: #2563eb; font-size: 22px; font-weight: bold; }
        h1 { font-size: 25px; line-height: 1.3; }
        label { display: block; margin: 18px 0 6px; font-weight: bold; }
        input {
            width: 100%; padding: 12px; border: 1px solid #64748b;
            border-radius: 8px; font: inherit;
        }
        input:focus { outline: 3px solid #93c5fd; outline-offset: 2px; }
        input[aria-invalid="true"] { border-color: #b91c1c; }
        button {
            width: 100%; padding: 13px; margin-top: 24px; background: #2563eb;
            color: white; border: 0; border-radius: 8px; font: inherit;
            font-weight: bold; cursor: pointer;
        }
        button { background:#0057ff; border-radius:11px; box-shadow:0 4px 0 #0040c3,0 9px 18px rgb(0 87 255 / 14%); transition:transform .18s ease,box-shadow .18s ease,background .18s ease; }
        button:hover:not(:disabled) { background:#004ce0; transform:translateY(-2px); box-shadow:0 6px 0 #003caf,0 12px 22px rgb(0 87 255 / 17%); }
        button:active:not(:disabled) { transform:translateY(3px); box-shadow:0 1px 0 #003caf; }
        button:disabled { cursor:not-allowed; opacity:.55; }
        @media(prefers-reduced-motion:reduce){button{transition:none;}button:hover:not(:disabled),button:active:not(:disabled){transform:none;}}
        button:focus-visible, a:focus-visible {
            outline: 3px solid #17243b; outline-offset: 3px;
        }
        a { color: #1d4ed8; text-underline-offset: 3px; }
        .help { color: #475569; font-size: 14px; }
        .error { color: #b91c1c; margin: 6px 0; font-size: 14px; }
        .status {
            padding: 12px; background: #ecfdf5; border: 1px solid #86efac;
            border-radius: 8px; color: #166534;
        }
        .links { margin: 20px 0 0; font-size: 14px; }
    </style>
    @include('auth.theme')
</head>
<body class="auth-page">
    @include('auth.terminal-background')
    <main class="card">
        <div class="brand"><x-auth-logo /><span>AeroConnect</span></div>
        @if (session('status') && !request()->routeIs('password.request'))
            <p class="status" role="status">{{ session('status') }}</p>
        @endif
        @yield('content')
    </main>
</body>
</html>
