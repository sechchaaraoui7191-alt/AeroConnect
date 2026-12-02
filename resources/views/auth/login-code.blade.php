@extends('layouts.auth-form')

@section('title', 'Vérification de connexion — AeroConnect')

@section('content')
    <h1 class="auth-heading">Vérifiez votre connexion</h1>
    <p class="auth-intro">Saisissez le code à six chiffres reçu par email pour confirmer votre connexion.</p>

    <form class="auth-form" method="POST" action="{{ route('auth.code.verify') }}">
        @csrf

        <div class="auth-field">
            <label for="code">Code de connexion</label>
            <input
                class="auth-input auth-code-input" id="code" name="code" type="text"
                inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}"
                minlength="6" maxlength="6" required autofocus
                aria-describedby="code-help{{ $errors->has('code') ? ' code-error' : '' }}"
                aria-invalid="{{ $errors->has('code') ? 'true' : 'false' }}"
            >
            @error('code')
                <p id="code-error" class="auth-error" role="alert">{{ $message }}</p>
            @enderror
        </div>

        <div class="auth-timer-panel">
            <p id="code-help" class="auth-help">
                Code valable cinq minutes. Essais restants : {{ $attemptsRemaining }}.
            </p>
            <span id="countdown" class="auth-countdown" role="timer" aria-live="off"></span>
        </div>

        <p id="expiration-message" class="auth-error" role="alert" hidden>
            Ce code a expiré. <a href="{{ route('login') }}">Recommencer la connexion</a>.
        </p>

        <button id="verify-button" class="auth-primary" type="submit">Valider le code</button>
    </form>

    <form class="auth-form auth-resend-form" method="POST" action="{{ route('auth.code.resend') }}">
        @csrf
        <button id="resend-button" class="auth-secondary" type="submit">Renvoyer un code</button>
    </form>

    <p class="auth-links"><a href="{{ route('login') }}">← Retour à la connexion</a></p>
@endsection

@push('scripts')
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

        if (expired) clearInterval(interval);
    }

    const interval = setInterval(updateTimers, 1000);
    updateTimers();
    document.addEventListener('visibilitychange', updateTimers);
</script>
@endpush
