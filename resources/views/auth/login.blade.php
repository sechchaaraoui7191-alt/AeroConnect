@php
    $initialPanel = $accountMode ?? (($forgotPassword ?? false) ? 'forgot' : 'login');
    $forgotPassword = $initialPanel === 'forgot';
    $panelTitles = ['register' => 'Inscription', 'login' => 'Connexion', 'forgot' => 'Mot de passe oublié', 'reset' => 'Nouveau mot de passe', 'code' => 'Vérification de connexion'];
@endphp
<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>AeroConnect — {{ $panelTitles[$initialPanel] }}</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
[hidden]{display:none!important}
.recovery-submit{margin-top:22px}
.panel{max-height:calc(100dvh - 160px);overflow-y:auto;border-radius:18px;scrollbar-width:thin}
.card .help{font-size:13px;line-height:1.6;color:rgba(255,255,255,.8);margin-top:12px}
.card .help a{color:#9fd0ff}
.card button:disabled{opacity:.5;cursor:not-allowed}
.code-field input{text-align:center;font-size:26px;letter-spacing:.28em}
.secondary-submit{margin-top:12px;background:rgba(255,255,255,.08);color:#fff;border:1px solid rgba(255,255,255,.25)}
.secondary-submit:hover{background:rgba(255,255,255,.16)}
.msg-success{background:rgba(45,160,120,.18);border-color:rgba(140,220,190,.45)}
html,body{height:100%}
body{font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#fff;overflow:hidden;
background:
 radial-gradient(60% 90% at 50% 50%,rgba(70,90,120,.20),transparent 60%),
 linear-gradient(90deg,#02050c 0%,#060b16 22%,#0a1220 31%,#050a14 50%,#0a1220 69%,#060b16 78%,#02050c 100%)}

.scene{position:fixed;inset:0;z-index:1;clip-path:inset(1.5% 30.5% 1.5% 30.5% round 999px);
 transition:clip-path 1.6s cubic-bezier(.76,0,.18,1)}
.scene video{width:100%;height:100%;object-fit:cover;object-position:50% 45%;display:block}
.scene::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(2,6,16,.55),transparent 38%,transparent 62%,rgba(2,6,16,.45))}
body:is(.landing,.login) .scene{clip-path:inset(0 0 0 0 round 0)}

.rim{position:fixed;z-index:2;left:30.5%;right:30.5%;top:1.5%;bottom:1.5%;border-radius:999px;pointer-events:none;
 border:22px solid #141c2a;
 box-shadow:
  inset 0 0 0 3px rgba(190,205,225,.55),
  inset 0 0 0 9px rgba(40,52,72,.9),
  inset 0 0 0 12px rgba(150,168,195,.35),
  inset 18px 0 28px rgba(0,0,0,.55),
  inset -18px 0 28px rgba(0,0,0,.55),
  0 0 0 6px rgba(10,16,28,.9),
  0 0 70px rgba(0,0,0,.85),
  -26px 0 44px rgba(0,0,0,.6),
  26px 0 44px rgba(0,0,0,.6);
 transition:left 1.6s cubic-bezier(.76,0,.18,1),right 1.6s cubic-bezier(.76,0,.18,1),top 1.6s cubic-bezier(.76,0,.18,1),bottom 1.6s cubic-bezier(.76,0,.18,1),opacity .5s ease 1.05s}
.rim::before{content:"";position:absolute;inset:-22px;border-radius:999px;
 background:linear-gradient(90deg,transparent 0%,rgba(170,190,215,.20) 12%,transparent 24%,transparent 76%,rgba(170,190,215,.20) 88%,transparent 100%)}
.rim::after{content:"";position:absolute;top:-6px;left:50%;transform:translateX(-50%);width:46%;height:26px;border-radius:0 0 999px 999px;
 background:linear-gradient(180deg,#1b2536,#0a111f);box-shadow:0 6px 14px rgba(0,0,0,.6),inset 0 -2px 0 rgba(180,198,222,.35)}
body:is(.landing,.login) .rim{left:-14%;right:-14%;top:-10%;bottom:-10%;opacity:0}
.logo{position:fixed;z-index:6;top:24px;left:28px;height:48px;display:flex;align-items:center;gap:12px;transition:top .8s cubic-bezier(.22,1,.36,1),opacity .45s ease,transform .55s cubic-bezier(.22,1,.36,1),visibility 0s linear 0s}
body:is(.landing,.login) .logo{top:14px}
.logo img{height:46px;width:auto;filter:drop-shadow(0 2px 12px rgba(0,0,0,.55))}
.logo span{font-size:15px;font-weight:700;letter-spacing:.24em;color:#fff;text-shadow:0 2px 14px rgba(0,0,0,.65);white-space:nowrap}
.leave{position:fixed;z-index:4;left:5vw;top:50%;max-width:46vw;opacity:0;transform:translateY(calc(-50% + 30px));pointer-events:none;
 transition:opacity .8s ease .55s,transform .8s cubic-bezier(.22,1,.36,1) .55s}
.leave small{display:block;letter-spacing:.32em;font-size:11px;color:rgba(255,255,255,.65);margin-bottom:14px}
.leave h1{font-size:clamp(42px,4.3vw,72px);font-weight:600;line-height:1.04;letter-spacing:-.02em;text-shadow:0 4px 30px rgba(0,0,0,.55)}
body:is(.landing,.login) .leave{opacity:1;transform:translateY(-50%)}
.panel{position:fixed;z-index:4;right:4.5vw;top:50%;transform:translateY(-42%);width:min(400px,92vw);opacity:0;pointer-events:none;
 transition:opacity .8s ease .8s,transform .8s cubic-bezier(.22,1,.36,1) .8s}
body.login .panel{opacity:1;transform:translateY(-50%);pointer-events:auto}
.card{background:rgba(8,14,26,.62);backdrop-filter:blur(18px);border:1px solid rgba(255,255,255,.16);border-radius:18px;padding:30px 28px;box-shadow:0 30px 70px rgba(0,0,0,.55)}
.card h2{font-size:26px;font-weight:650;margin-bottom:6px}
.card .sub{color:rgba(255,255,255,.7);font-size:14px;margin-bottom:20px}
.card label{display:block;font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:rgba(255,255,255,.65);margin:14px 0 7px}
.field input{width:100%;height:52px;border-radius:13px;border:1px solid rgba(255,255,255,.22);background:rgba(255,255,255,.08);color:#fff;padding:0 15px;font-size:16px;outline:none}
.field input:focus{border-color:#6db3ff;box-shadow:0 0 0 3px rgba(80,160,255,.25)}
.pw{position:relative}.pw input{padding-right:58px}.pw button{position:absolute;right:5px;top:50%;transform:translateY(-50%);display:inline-flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:10px;background:none;border:0;color:rgba(255,255,255,.85);cursor:pointer;padding:10px}
.pw button:hover{background:rgba(255,255,255,.1);color:#fff}
.pw button:focus-visible{outline:2px solid #9fd0ff;outline-offset:1px}
.pw button svg{width:22px;height:22px;flex:none}
.pw button .eye-closed,.pw button[aria-pressed="true"] .eye-open{display:none}
.pw button[aria-pressed="true"] .eye-closed{display:block}
.row{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:16px 0;font-size:14px}
.row label{display:flex;gap:8px;align-items:center;text-transform:none;letter-spacing:0;font-size:14px;margin:0;color:rgba(255,255,255,.85)}
.row a,.switch a{color:#9fd0ff;text-decoration:none}
.submit{width:100%;height:54px;border:0;border-radius:999px;background:#fff;color:#07101f;font-size:16px;font-weight:650;cursor:pointer}
.submit:hover{background:#e8f2ff}
.switch{text-align:center;margin-top:16px;font-size:14px;color:rgba(255,255,255,.75)}
.msg{background:rgba(255,90,90,.16);border:1px solid rgba(255,140,140,.4);padding:11px 13px;border-radius:12px;font-size:14px;margin-bottom:12px}
.back{position:fixed;z-index:6;left:5vw;bottom:34px;display:inline-flex;align-items:center;gap:9px;padding:12px 20px;border-radius:999px;border:1px solid rgba(255,255,255,.28);background:rgba(8,14,26,.55);backdrop-filter:blur(14px);color:#fff;font-size:14px;font-weight:600;letter-spacing:.02em;cursor:pointer;opacity:0;transform:translateY(10px);pointer-events:none;box-shadow:0 14px 34px rgba(0,0,0,.45);transition:opacity .45s ease,transform .45s cubic-bezier(.22,1,.36,1),background .25s ease,border-color .25s ease}
.back:hover{background:rgba(20,34,58,.75);border-color:rgba(255,255,255,.5);transform:translateY(0) translateX(-3px);transition-delay:0s}
.back:focus-visible{outline:2px solid #6db3ff;outline-offset:3px}
.back .arr{font-size:16px;line-height:1}
body:is(.landing,.login) .back{opacity:1;transform:translateY(0);pointer-events:auto;transition-delay:.95s,.95s,0s,0s}
@media(max-width:760px){
 .scene{clip-path:inset(3% 11% 3% 11% round 999px)}
 .rim{left:11%;right:11%;top:3%;bottom:3%;border-width:15px}
 body:is(.landing,.login) .rim{left:-22%;right:-22%}
 .leave{left:6vw;top:15vh;max-width:88vw;transform:translateY(18px)}
 body:is(.landing,.login) .leave{transform:none}
 .leave h1{font-size:44px}
 .panel{right:50%;transform:translate(50%,-38%);top:auto;bottom:4vh}
 body.login .panel{transform:translate(50%,0)}
 .logo{top:14px;left:18px;height:42px;gap:9px}.logo img{height:38px}.logo span{font-size:12.5px;letter-spacing:.2em}body:is(.landing,.login) .logo{top:14px}
 .back{left:auto;right:18px;bottom:auto;top:18px;padding:10px 16px}
}
@media(prefers-reduced-motion:reduce){*{transition:none!important}}

.indice{position:fixed;z-index:4;left:50%;bottom:13vh;transform:translateX(-50%);display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:999px;background:transparent;border:none;box-shadow:none;color:rgba(255,255,255,.55);text-shadow:none;font-size:12.5px;font-weight:500;letter-spacing:.02em;white-space:nowrap;pointer-events:none;transition:opacity .45s ease}
body:is(.landing,.login) .indice{opacity:0}
.navbar{position:fixed;z-index:6;top:24px;transition:top .8s cubic-bezier(.22,1,.36,1),opacity .5s ease,transform .55s cubic-bezier(.22,1,.36,1),visibility 0s linear .55s;left:50%;transform:translate(-50%,-16px);display:flex;align-items:center;gap:4px;padding:6px;border-radius:999px;border:1px solid rgba(255,255,255,.22);background:rgba(8,14,26,.55);backdrop-filter:blur(14px);box-shadow:0 14px 34px rgba(0,0,0,.45);opacity:0;visibility:hidden;pointer-events:none}
.navbar a{color:rgba(255,255,255,.88);text-decoration:none;font-size:13.5px;font-weight:600;padding:8px 14px;border-radius:999px;white-space:nowrap;display:inline-flex;align-items:center;gap:7px}
.navbar a:hover{background:rgba(255,255,255,.14);color:#fff}
.navbar a:focus-visible{outline:2px solid #6db3ff;outline-offset:2px}
.navbar .login-btn svg{width:16px;height:16px;flex:none}
body:is(.landing,.login) .navbar{top:14px;opacity:1;visibility:visible;pointer-events:auto;transform:translate(-50%,0);transition:top .8s cubic-bezier(.22,1,.36,1),opacity .9s ease .5s,transform .9s cubic-bezier(.22,1,.36,1) .5s,visibility 0s linear .5s}
@media(max-width:760px){body:is(.landing,.login) .navbar{top:64px}.indice{bottom:11vh;font-size:12px;padding:8px 14px}.navbar{top:76px;max-width:96vw;overflow-x:auto;scrollbar-width:none;gap:2px}.navbar::-webkit-scrollbar{display:none}.navbar a{font-size:11px;padding:7px 6px}.navbar .login-btn svg{width:13px;height:13px}}

body.landing:not(.login){overflow-y:auto;overflow-x:hidden}
.info{position:relative;z-index:3;margin-top:100vh;padding:0 5vw 64px;background:linear-gradient(180deg,rgba(4,10,20,0),rgba(4,10,20,.38) 200px,rgba(4,10,20,.44));opacity:0;pointer-events:none;transition:opacity .7s ease .9s;color:#fff;box-shadow:0 60vh 0 rgba(4,10,20,.44)}
body.landing:not(.login) .info{opacity:1;pointer-events:auto}
body.scrolled .leave{opacity:0!important;transition:opacity .18s ease}

body.leave-fading .leave{transition:opacity .12s linear}

body.nav-hidden .logo{opacity:0;transform:translateY(-160%);visibility:hidden;pointer-events:none;transition:top .35s cubic-bezier(.22,1,.36,1),opacity .25s ease,transform .3s cubic-bezier(.22,1,.36,1),visibility 0s linear .3s}
body.nav-hidden .navbar{opacity:0;transform:translate(-50%,-220%);visibility:hidden;pointer-events:none;transition:top .35s cubic-bezier(.22,1,.36,1),opacity .25s ease,transform .3s cubic-bezier(.22,1,.36,1),visibility 0s linear .3s}

body.nav-back:is(.landing,.login) .navbar{transition:top .35s cubic-bezier(.22,1,.36,1),opacity .3s ease,transform .35s cubic-bezier(.22,1,.36,1),visibility 0s linear 0s}
.info .wrap{max-width:1120px;margin:0 auto}
.scroll-hint{text-align:center;color:rgba(255,255,255,.82);font-size:11px;letter-spacing:.3em;text-transform:uppercase;margin:-70px 0 56px;text-shadow:0 2px 14px rgba(0,0,0,.7);pointer-events:none;will-change:opacity,transform}
.scroll-hint::after{content:"";display:block;width:1px;height:32px;margin:12px auto 0;background:linear-gradient(180deg,rgba(255,255,255,.7),transparent)}
.info h2{font-size:clamp(32px,4vw,50px);font-weight:600;line-height:1.12;letter-spacing:-.02em;max-width:720px;text-shadow:0 3px 24px rgba(0,0,0,.55)}
.info .lead{color:rgba(255,255,255,.86);font-size:17px;line-height:1.7;max-width:660px;margin:18px 0 44px;text-shadow:0 2px 16px rgba(0,0,0,.6)}
.grid{display:grid;grid-template-columns:repeat(3,1fr);gap:18px;margin-bottom:76px}
.feat{background:rgba(8,14,26,.52);border:1px solid rgba(255,255,255,.16);border-radius:20px;padding:28px;backdrop-filter:blur(8px);box-shadow:0 24px 60px rgba(0,0,0,.38)}
.feat h3{font-size:21px;font-weight:600;margin-bottom:10px}
.feat p{color:rgba(255,255,255,.8);line-height:1.65;font-size:15px}
.steps{display:grid;grid-template-columns:repeat(3,1fr);gap:22px;margin:36px 0 76px}
.step{border-top:1px solid rgba(255,255,255,.38);padding-top:22px;text-shadow:0 2px 16px rgba(0,0,0,.6)}
.step b{font-size:34px;font-weight:600}
.step h3{margin:12px 0 8px;font-size:18px}
.step p{color:rgba(255,255,255,.84);line-height:1.65;font-size:15px}
.cta{background:rgba(8,14,26,.62);color:#fff;border:1px solid rgba(255,255,255,.16);backdrop-filter:blur(18px);-webkit-backdrop-filter:blur(18px);box-shadow:0 30px 70px rgba(0,0,0,.4);border-radius:24px;padding:40px;display:flex;justify-content:space-between;align-items:center;gap:28px}
.cta h2{font-size:clamp(28px,3.6vw,42px);text-shadow:none}
.cta p{color:rgba(255,255,255,.82);margin-top:10px;line-height:1.6}
.cta button{flex:none;border:1px solid rgba(255,255,255,.28);border-radius:999px;background:rgba(255,255,255,.08);color:#fff;padding:16px 28px;font-size:15px;font-weight:650;cursor:pointer}
.cta button:hover{background:rgba(255,255,255,.18)}
.cta button:focus-visible{outline:2px solid #9fd0ff;outline-offset:4px}
.navbar .register-btn{border:1px solid rgba(255,255,255,.32);background:rgba(255,255,255,.08)}
.info footer{text-align:center;color:rgba(255,255,255,.62);font-size:13px;margin-top:42px}
.reveal{opacity:0;transform:translateY(12px);transition:opacity .35s ease,transform .35s cubic-bezier(.22,1,.36,1)}
.reveal.in{opacity:1;transform:none}
@media(max-width:760px){.grid,.steps{grid-template-columns:1fr}.cta{flex-direction:column;align-items:flex-start;padding:30px}.info{padding:0 6vw 50px}}
@media(max-width:1100px){body:is(.landing,.login) .navbar{top:76px}.navbar a{padding:8px 10px}}
@media(max-width:760px){
 .navbar{width:calc(100% - 24px);max-width:560px;flex-wrap:wrap;justify-content:center;border-radius:22px;overflow:visible}
 body:is(.landing,.login) .navbar{top:64px}
 .leave{top:28vh}.leave h1{font-size:clamp(32px,7vw,44px)}
 body.login .leave{opacity:0;visibility:hidden}
 .panel{top:155px;bottom:auto;max-height:calc(100dvh - 175px);overflow-y:auto;border-radius:18px}
}
.register-fields{display:grid;grid-template-columns:1fr 1fr;gap:0 14px}.register-fields .full{grid-column:1/-1}.register-submit{margin-top:20px}.register-help{font-size:12px;line-height:1.5;color:rgba(255,255,255,.72);margin-top:8px}.register-errors{padding-left:16px}.panel:has(#registerForm:not([hidden])){width:min(500px,92vw)}@media(max-width:520px){.register-fields{grid-template-columns:1fr}.register-fields .full{grid-column:auto}}
</style></head>
<body>
<div class="scene"><video id="bgVideo" autoplay muted loop playsinline preload="auto" poster="{{ asset('media/auth/clouds-poster.jpg') }}"><source src="{{ asset('media/auth/clouds-4k.mp4') }}" type="video/mp4"></video></div>
<div class="rim" aria-hidden="true"></div>
<div class="logo"><img src="{{ asset('media/auth/aeroconnect-logo-white-transparent.png') }}" alt="AeroConnect"></div>
<div class="indice" aria-hidden="true">Cliquer pour commencer</div>
<nav class="navbar" aria-label="Navigation principale">
<a href="{{ route('dashboard') }}">Mon espace</a>
<a href="{{ route('dashboard') }}#flight-search">Vols</a>
<a href="{{ route('reviews.index') }}">Avis</a>
<a href="{{ route('posts.index') }}">Publications</a>
<a href="#login" class="login-btn" data-login aria-label="Se connecter"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c1.6-3.6 4.3-5.4 7.5-5.4s5.9 1.8 7.5 5.4"/></svg>Se connecter</a>
<a href="{{ route('register') }}" class="register-btn">Inscription</a>
</nav>
<div class="leave"><small>AEROCONNECT</small><h1>Des voyages à vivre,<br>des expériences<br>à partager.</h1></div>
<section class="panel" aria-label="Accès au compte"><form class="card" id="loginForm" method="post" action="{{ route('login.submit') }}" @if ($initialPanel !== 'login') hidden @endif>
@csrf
<h2>Bon retour</h2><p class="sub">Connectez-vous à votre compte AeroConnect.</p>
@if ($initialPanel === 'login')
@if (session('success') || session('status'))<div class="msg msg-success" role="status">{{ session('success') ?? session('status') }}</div>@endif
@error('email')<div class="msg" role="alert">{{ $message }}</div>@enderror
@error('password')<div class="msg" role="alert">{{ $message }}</div>@enderror
@endif
<label for="email">Adresse e-mail</label><div class="field"><input id="email" name="email" type="email" autocomplete="email" inputmode="email" placeholder="vous@exemple.com" required value="{{ is_string(old('email')) ? old('email') : '' }}"></div>
<label for="password">Mot de passe</label><div class="field pw"><input id="password" name="password" type="password" autocomplete="current-password" placeholder="••••••••" required><button type="button" id="showBtn" data-toggle-password="password" aria-controls="password" aria-label="Afficher le mot de passe" title="Afficher le mot de passe" aria-pressed="false"><svg class="eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg><svg class="eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9.9 5.2A11 11 0 0 1 12 5c6.5 0 10 7 10 7a17 17 0 0 1-3.1 4.1M6.2 6.2A18 18 0 0 0 2 12s3.5 7 10 7a12 12 0 0 0 5.1-1.1"/></svg></button></div>
<div class="row"><label><input type="checkbox" name="remember"> Se souvenir de moi</label><a href="{{ route('password.request') }}" id="forgotLink">Mot de passe oublié ?</a></div>
<button class="submit" type="submit">Se connecter</button>
<p class="switch">Pas encore de compte ? <a href="{{ route('register') }}">Créer un compte</a></p>
</form>
<form class="card" id="forgotPasswordForm" method="post" action="{{ route('password.email') }}" @unless ($forgotPassword) hidden @endunless>
@csrf
<h2>Mot de passe oublié ?</h2>
<p class="sub">Saisissez l’adresse e-mail de votre compte pour recevoir un lien de réinitialisation.</p>
@if ($forgotPassword)
@if (session('status'))<div class="msg msg-success" role="status">{{ session('status') }}</div>@endif
@error('email')<div class="msg" id="forgot-email-error" role="alert">{{ $message }}</div>@enderror
@endif
<label for="forgot-email">Adresse e-mail</label>
<div class="field"><input id="forgot-email" name="email" type="email" autocomplete="email" inputmode="email" maxlength="255" placeholder="vous@exemple.com" required value="{{ is_string(old('email')) ? old('email') : '' }}" aria-invalid="{{ $forgotPassword && $errors->has('email') ? 'true' : 'false' }}" @if ($forgotPassword && $errors->has('email')) aria-describedby="forgot-email-error" @endif></div>
<button class="submit recovery-submit" type="submit">Recevoir le lien par e-mail</button>
<p class="switch"><a href="{{ route('login') }}#login" id="returnToLogin">Retour à la connexion</a></p>
</form>
@include('auth.account-register-panel')
@if ($initialPanel === 'reset') @include('auth.account-reset-panel') @endif
@if ($initialPanel === 'code') @include('auth.account-code-panel') @endif
</section>
<main class="info" id="landingInfo">
<div class="wrap">
<p class="scroll-hint">Découvrir AeroConnect</p>
<section class="reveal"><h2>Tout votre voyage, dans un seul espace.</h2>
<p class="lead">Recherchez un vol, consultez les avis par destination et échangez autour des objets perdus et trouvés. Retrouvez aussi les annonces de l’aéroport dans votre espace AeroConnect.</p></section>
<section class="grid">
<article class="feat reveal"><h3>Vols et billet de simulation</h3><p>Recherchez des vols par trajet et par date, puis créez un billet de simulation à télécharger en PDF. Ce billet ne constitue pas une réservation.</p></article>
<article class="feat reveal"><h3>Destinations et avis</h3><p>Sélectionnez une destination sur la carte, consultez les notes et partagez votre avis avec vos photos.</p></article>
<article class="feat reveal"><h3>Objets perdus et trouvés</h3><p>Signalez un objet perdu ou trouvé, ajoutez des photos et échangez dans les commentaires pour faciliter les retrouvailles.</p></article>
<article class="feat reveal"><h3>Annonces de l’aéroport</h3><p>Consultez les informations publiées par l’administration et les photos qui les accompagnent.</p></article>
<article class="feat reveal"><h3>Vos notifications</h3><p>Retrouvez les mentions « J’aime » et les commentaires reçus sur vos publications, puis ouvrez le contenu concerné.</p></article>
<article class="feat reveal"><h3>Votre profil</h3><p>Modifiez votre nom, votre présentation, votre photo et votre mot de passe depuis votre espace personnel.</p></article>
</section>
<section class="reveal"><h2>Comment ça marche</h2><div class="steps">
<div class="step"><b>1</b><h3>Créez votre compte</h3><p>Inscrivez-vous en quelques instants et accédez à votre espace AeroConnect.</p></div>
<div class="step"><b>2</b><h3>Préparez votre voyage</h3><p>Consultez les vols, les destinations et les avis pour choisir en toute confiance.</p></div>
<div class="step"><b>3</b><h3>Voyagez connecté</h3><p>Consultez vos notifications, publiez un signalement et échangez avec les autres voyageurs.</p></div>
</div></section>
<section class="cta reveal"><div><h2>Prêt à décoller ?</h2><p>Accédez à la recherche de vols, aux avis et aux échanges entre voyageurs.</p></div><button type="button" id="ctaLogin">Se connecter</button></section>
<footer>AeroConnect — Des voyages à vivre, des expériences à partager.</footer>
</div></main>
<button class="back" id="backBtn" type="button" aria-label="Retour"><span class="arr" aria-hidden="true">&larr;</span>Retour</button>
<script>
const bgv=document.getElementById('bgVideo');bgv?.play().catch(()=>{});if(matchMedia('(prefers-reduced-motion: reduce)').matches)bgv?.pause();
const goLanding=()=>{document.body.classList.remove('login','nav-back');document.body.classList.add('landing');location.hash='landing'};
const loginForm=document.getElementById('loginForm'),forgotForm=document.getElementById('forgotPasswordForm');
const accountPanels={register:document.getElementById('registerForm'),login:loginForm,forgot:forgotForm,reset:document.getElementById('resetPasswordForm'),code:document.getElementById('verificationPanel')};
const panelHashes={register:'register',login:'login',forgot:'forgot-password',reset:'reset-password',code:'verification'};
const panelFocus={register:'register-name',login:'email',forgot:'forgot-email',reset:'reset-password',code:'code'};
let currentPanel=@json($initialPanel);
const openAccountPanel=(mode,instant)=>{
 const active=accountPanels[mode];if(!active)return;
 currentPanel=mode;Object.values(accountPanels).forEach(panel=>{if(panel)panel.hidden=panel!==active});
 document.body.classList.remove('nav-hidden','leave-fading','scrolled');document.querySelector('.leave').style.opacity='';
 document.body.classList.add('landing','login');location.hash=panelHashes[mode];scrollTo({top:0,behavior:instant?'auto':'smooth'});
 setTimeout(()=>{if(document.body.classList.contains('login')&&!active.hidden)document.getElementById(panelFocus[mode])?.focus({preventScroll:true})},instant?50:900)
};
const goLogin=(instant)=>openAccountPanel('login',instant);
const goForgot=(instant)=>openAccountPanel('forgot',instant);
const goRegister=(instant)=>openAccountPanel('register',instant);
document.querySelectorAll('a[href="{{ route('register') }}"]').forEach(link=>link.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();goRegister(false)}));
const goClosed=()=>{scrollTo(0,0);document.body.classList.remove('landing','login','nav-hidden','scrolled','nav-back','leave-fading');document.querySelector('.leave').style.opacity='';history.replaceState(null,'',location.pathname)};
const backStage=()=>{if(document.body.classList.contains('login')&&currentPanel==='code')location.assign(@json(route('login').'#login'));else if(document.body.classList.contains('login')&&currentPanel!=='login')goLogin(true);else if(document.body.classList.contains('login'))goLanding();else goClosed()};
document.body.addEventListener('click',e=>{
 if(e.target.closest('.navbar,.panel,.back,.info,a,button,input,label'))return;
 if(!document.body.classList.contains('landing'))goLanding();
});
document.querySelector('.navbar').addEventListener('click',e=>{
 const item=e.target.closest('a:not(.register-btn)');if(!item)return;
 e.preventDefault();e.stopPropagation();
 goLogin(false);
});
document.getElementById('ctaLogin')?.addEventListener('click',e=>{e.stopPropagation();goLogin(false)});
document.getElementById('forgotLink').addEventListener('click',e=>{e.preventDefault();e.stopPropagation();const email=document.getElementById('email').value;if(email)document.getElementById('forgot-email').value=email;goForgot(true)});
document.getElementById('registerToLogin')?.addEventListener('click',e=>{e.preventDefault();e.stopPropagation();goLogin(true)});
document.getElementById('returnToLogin').addEventListener('click',e=>{e.preventDefault();e.stopPropagation();goLogin(true)});
const hint=document.querySelector('.scroll-hint'),leave=document.querySelector('.leave');
const fadeHint=()=>{if(!hint)return;const p=Math.min(1,Math.max(0,scrollY/180));hint.style.opacity=(1-p).toFixed(3);hint.style.transform='translateY('+(-14*p).toFixed(1)+'px)'};
const fadeLeave=()=>{if(!leave||!document.body.classList.contains('landing')||document.body.classList.contains('login'))return;if(scrollY>0)document.body.classList.add('leave-fading');leave.style.opacity=(1-Math.min(1,scrollY/110)).toFixed(3)};
const onScroll=()=>{document.body.classList.toggle('scrolled',scrollY>110);fadeHint();fadeLeave();
 const hide=scrollY>80&&document.body.classList.contains('landing')&&!document.body.classList.contains('login');
 if(!hide&&document.body.classList.contains('nav-hidden'))document.body.classList.add('nav-back');
 document.body.classList.toggle('nav-hidden',hide)};
fadeHint();
let scrollTick=false;addEventListener('scroll',()=>{if(!scrollTick){scrollTick=true;requestAnimationFrame(()=>{onScroll();scrollTick=false})}},{passive:true});
const io=new IntersectionObserver(es=>es.forEach(x=>{if(x.isIntersecting)x.target.classList.add('in')}),{threshold:.15});document.querySelectorAll('.reveal').forEach(el=>io.observe(el));
document.getElementById('backBtn').addEventListener('click',e=>{e.stopPropagation();backStage()});
addEventListener('keydown',e=>{if(e.key==='Escape')backStage()});
const initialPanel=@json($initialPanel);
if(initialPanel==='register'||initialPanel==='reset'||initialPanel==='code')openAccountPanel(initialPanel,true);
else if(location.hash==='#login'||location.hash==='#open')goLogin(true);
else if(location.hash==='#register')goRegister(true);
else if(location.hash==='#forgot-password')goForgot(true);
else if(location.hash==='#landing')goLanding();
else if(initialPanel==='forgot')goForgot(true);
document.querySelectorAll('[data-toggle-password]').forEach(button=>{
 const field=document.getElementById(button.dataset.togglePassword);
 button.addEventListener('click',e=>{e.stopPropagation();const shown=field.type==='password';field.type=shown?'text':'password';const label=shown?'Masquer le mot de passe':'Afficher le mot de passe';button.setAttribute('aria-pressed',String(shown));button.setAttribute('aria-label',label);button.setAttribute('title',label)})
});
@if ($errors->any() || session('success') || session('status'))openAccountPanel(initialPanel,true);@endif
</script></body></html>
