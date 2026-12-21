<div class="card" id="verificationPanel">
<h2>Vérifiez votre connexion</h2>
<p class="sub">Saisissez le code à six chiffres reçu par e-mail.</p>
@if (session('status'))<div class="msg msg-success" role="status">{{ session('status') }}</div>@endif
<form method="POST" action="{{ route('auth.code.verify') }}">
@csrf
<label for="code">Code de connexion</label>
<div class="field code-field"><input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" minlength="6" maxlength="6" aria-describedby="code-help{{ $errors->has('code') ? ' code-error' : '' }}" aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}" required></div>
<p id="code-help" class="help">Le code est valable cinq minutes après son envoi.</p>
<p id="expiration-message" class="msg" role="alert" hidden>Ce code a expiré. <a href="{{ route('login') }}#login">Recommencer la connexion</a>.</p>
@error('code')<div id="code-error" class="msg" role="alert">{{ $message }}</div>@enderror
<button id="verify-button" class="submit recovery-submit" type="submit">Valider le code</button>
</form>
<form method="POST" action="{{ route('auth.code.resend') }}">
@csrf
<button id="resend-button" class="submit secondary-submit" type="submit">Renvoyer un code</button>
</form>
<p class="switch"><a href="{{ route('login') }}#login">Recommencer la connexion</a></p>
</div>
    <script>
        const expiresAt = @json($expiresAt);
        const resendAt = @json($resendAt);
        const serverNow = @json($serverNow);
        const loadedAt = performance.now();

        const codeInput = document.getElementById('code');
        const verifyButton = document.getElementById('verify-button');
        const resendButton = document.getElementById('resend-button');
        const expirationMessage = document.getElementById('expiration-message');

        function updateTimers() {
            const currentTime = serverNow + (performance.now() - loadedAt);
            const secondsLeft = Math.max(0, Math.ceil((expiresAt - currentTime) / 1000));
            const resendWait = Math.max(0, Math.ceil((resendAt - currentTime) / 1000));
            const expired = secondsLeft === 0;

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
