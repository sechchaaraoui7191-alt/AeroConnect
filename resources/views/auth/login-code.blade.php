<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification de connexion — AeroConnect</title>

    <style>
        * { box-sizing: border-box; }

        body {
            margin: 0;
            min-height: 100vh;
            display: grid;
            place-items: center;
            padding: 20px;
            background: #f1f5fb;
            color: #17243b;
            font-family: Arial, sans-serif;
            line-height: 1.6;
        }

        .card {
            width: 100%;
            max-width: 440px;
            padding: 32px;
            background: white;
            border: 1px solid #dbe3ef;
            border-radius: 16px;
        }

        .brand {
            color: #2563eb;
            font-size: 22px;
            font-weight: bold;
        }

        h1 {
            font-size: 25px;
            line-height: 1.3;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #64748b;
            border-radius: 8px;
            font-size: 28px;
            text-align: center;
            letter-spacing: 6px;
        }

        input:focus {
            outline: 3px solid #93c5fd;
            outline-offset: 2px;
        }

        .help {
            color: #475569;
            font-size: 14px;
        }

        .error { color: #b91c1c; }

        button {
            width: 100%;
            padding: 13px;
            margin-top: 12px;
            background: #2563eb;
            color: white;
            border: 0;
            border-radius: 8px;
            font-size: 16px;
            font-weight: bold;
            cursor: pointer;
        }

        button:hover { background: #1d4ed8; }

        button:focus-visible {
            outline: 3px solid #17243b;
            outline-offset: 3px;
        }
        button:disabled { opacity: 0.5; cursor: not-allowed; }
    </style>
</head>

<body>
    <main class="card">
        <div class="brand">AeroConnect</div>

        <h1>Vérifiez votre connexion</h1>
        <p>Saisissez le code à six chiffres reçu par email.</p>
        @if (session('status'))
    <p role="status">{{ session('status') }}</p>
@endif
        <form method="POST" action="{{ route('auth.code.verify') }}">
            @csrf

            <label for="code">Code de connexion</label>

            <input
                id="code"
                name="code"
                type="text"
                inputmode="numeric"
                autocomplete="one-time-code"
                pattern="[0-9]{6}"
                minlength="6"
                maxlength="6"
                aria-describedby="code-help{{ $errors->has('code') ? ' code-error' : '' }}"
                aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
                required
                autofocus
            >

            <p id="code-help" class="help">
                Le code est valable cinq minutes après son envoi.
                <br>Essais restants : {{ $attemptsRemaining }}.
                <br><span id="countdown" role="timer" aria-live="off"></span>
            </p>

            <p id="expiration-message" class="error" role="alert" hidden>
                Ce code a expiré.
                <a href="/connexion">Recommencer la connexion</a>.
            </p>

            @error('code')
                <p id="code-error" class="error" role="alert">
                    {{ $message }}
                </p>
            @enderror

            <button id="verify-button" type="submit">Valider le code</button>
        </form>
        <form method="POST" action="{{ route('auth.code.resend') }}">
    @csrf

    <button id="resend-button" type="submit">Renvoyer un code</button>

    <p class="help">
        Un renvoi par minute.
        Les essais déjà utilisés sont conservés.
    </p>
</form>
    </main>
    <script>
        const expiresAt = @json($expiresAt);
        const resendAt = @json($resendAt);
        const serverNow = @json($serverNow);
        const loadedAt = performance.now();

        const countdown = document.getElementById('countdown');
        const codeInput = document.getElementById('code');
        const verifyButton = document.getElementById('verify-button');
        const resendButton = document.getElementById('resend-button');
        const expirationMessage = document.getElementById('expiration-message');

        function updateTimers() {
            const currentTime = serverNow + (performance.now() - loadedAt);
            const secondsLeft = Math.max(0, Math.ceil((expiresAt - currentTime) / 1000));
            const resendWait = Math.max(0, Math.ceil((resendAt - currentTime) / 1000));
            const expired = secondsLeft === 0;

            const minutes = Math.floor(secondsLeft / 60);
            const seconds = String(secondsLeft % 60).padStart(2, '0');
            countdown.textContent = expired
                ? 'Temps restant : 0:00'
                : `Temps restant : ${minutes}:${seconds}`;

            codeInput.disabled = expired;
            verifyButton.disabled = expired;
            resendButton.disabled = expired || resendWait > 0;
            expirationMessage.hidden = !expired;

            resendButton.textContent = expired
                ? 'Code expiré'
                : resendWait > 0
                    ? `Renvoyer dans ${resendWait} s`
                    : 'Renvoyer un code';

            if (expired) {
                clearInterval(interval);
            }
        }

        const interval = setInterval(updateTimers, 1000);
        updateTimers();
        document.addEventListener('visibilitychange', updateTimers);
    </script>
</body>
</html>