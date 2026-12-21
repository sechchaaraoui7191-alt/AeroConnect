<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>AeroConnect — Connexion</title>
<style>
*{box-sizing:border-box;margin:0;padding:0}
html,body{height:100%}
body{font-family:Inter,system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:#fff;overflow:hidden;
background:
 radial-gradient(60% 90% at 50% 50%,rgba(70,90,120,.20),transparent 60%),
 linear-gradient(90deg,#02050c 0%,#060b16 22%,#0a1220 31%,#050a14 50%,#0a1220 69%,#060b16 78%,#02050c 100%)}
/* scene revealed by expanding chrjm (clip), scene itself never zooms */
.scene{position:fixed;inset:0;z-index:1;clip-path:inset(1.5% 30.5% 1.5% 30.5% round 999px);
 transition:clip-path 1.6s cubic-bezier(.76,0,.18,1)}
.scene video{width:100%;height:100%;object-fit:cover;object-position:50% 45%;display:block}
.scene::after{content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgba(2,6,16,.55),transparent 38%,transparent 62%,rgba(2,6,16,.45))}
body:is(.landing,.login) .scene{clip-path:inset(0 0 0 0 round 0)}
/* chrjm rim: layered metallic frame exactly centered like reference */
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
.leave h1{font-size:clamp(56px,6.4vw,98px);font-weight:600;line-height:1.04;letter-spacing:-.02em;text-shadow:0 4px 30px rgba(0,0,0,.55)}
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
.pw{position:relative}.pw button{position:absolute;right:8px;top:50%;transform:translateY(-50%);background:none;border:0;color:rgba(255,255,255,.75);font-size:13px;cursor:pointer;padding:8px}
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
/* indice inside chrjm; first chrjm page: logo only, navbar appears on landing/login */
.indice{position:fixed;z-index:4;left:50%;bottom:13vh;transform:translateX(-50%);display:inline-flex;align-items:center;gap:8px;padding:9px 16px;border-radius:999px;background:transparent;border:none;box-shadow:none;color:rgba(255,255,255,.55);text-shadow:none;font-size:12.5px;font-weight:500;letter-spacing:.02em;white-space:nowrap;pointer-events:none;transition:opacity .45s ease}
body:is(.landing,.login) .indice{opacity:0}
.navbar{position:fixed;z-index:6;top:24px;transition:top .8s cubic-bezier(.22,1,.36,1),opacity .5s ease,transform .55s cubic-bezier(.22,1,.36,1),visibility 0s linear .55s;left:50%;transform:translate(-50%,-16px);display:flex;align-items:center;gap:4px;padding:6px;border-radius:999px;border:1px solid rgba(255,255,255,.22);background:rgba(8,14,26,.55);backdrop-filter:blur(14px);box-shadow:0 14px 34px rgba(0,0,0,.45);opacity:0;visibility:hidden;pointer-events:none}
.navbar a{color:rgba(255,255,255,.88);text-decoration:none;font-size:13.5px;font-weight:600;padding:8px 14px;border-radius:999px;white-space:nowrap;display:inline-flex;align-items:center;gap:7px}
.navbar a:hover{background:rgba(255,255,255,.14);color:#fff}
.navbar a:focus-visible{outline:2px solid #6db3ff;outline-offset:2px}
.navbar .login-btn svg{width:16px;height:16px;flex:none}
body:is(.landing,.login) .navbar{top:14px;opacity:1;visibility:visible;pointer-events:auto;transform:translate(-50%,0);transition:top .8s cubic-bezier(.22,1,.36,1),opacity .9s ease .5s,transform .9s cubic-bezier(.22,1,.36,1) .5s,visibility 0s linear .5s}
@media(max-width:760px){body:is(.landing,.login) .navbar{top:64px}.indice{bottom:11vh;font-size:12px;padding:8px 14px}.navbar{top:76px;max-width:96vw;overflow-x:auto;scrollbar-width:none;gap:2px}.navbar::-webkit-scrollbar{display:none}.navbar a{font-size:11px;padding:7px 6px}.navbar .login-btn svg{width:13px;height:13px}}
/* landing info — like landing-info, pro, same fixed background */
body.landing:not(.login){overflow-y:auto;overflow-x:hidden}
.info{position:relative;z-index:3;margin-top:100vh;padding:0 5vw 64px;background:linear-gradient(180deg,rgba(4,10,20,0),rgba(4,10,20,.38) 200px,rgba(4,10,20,.44));opacity:0;pointer-events:none;transition:opacity .7s ease .9s;color:#fff;box-shadow:0 60vh 0 rgba(4,10,20,.44)}
body.landing:not(.login) .info{opacity:1;pointer-events:auto}
body.scrolled .leave{opacity:0!important;transition:opacity .18s ease}
/* Leave disappears quickly as soon as scrolling starts */
body.leave-fading .leave{transition:opacity .12s linear}
/* scroll: navbar + logo disappear completely, back only at the top */
body.nav-hidden .logo{opacity:0;transform:translateY(-160%);visibility:hidden;pointer-events:none;transition:top .35s cubic-bezier(.22,1,.36,1),opacity .25s ease,transform .3s cubic-bezier(.22,1,.36,1),visibility 0s linear .3s}
body.nav-hidden .navbar{opacity:0;transform:translate(-50%,-220%);visibility:hidden;pointer-events:none;transition:top .35s cubic-bezier(.22,1,.36,1),opacity .25s ease,transform .3s cubic-bezier(.22,1,.36,1),visibility 0s linear .3s}
/* back to top from scroll: navbar returns without the entrance delay */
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
.cta{background:rgba(255,255,255,.94);color:#07101f;border-radius:24px;padding:40px;display:flex;justify-content:space-between;align-items:center;gap:28px}
.cta h2{font-size:clamp(28px,3.6vw,42px);text-shadow:none}
.cta p{color:rgba(7,16,31,.72);margin-top:10px;line-height:1.6}
.cta button{flex:none;border:0;border-radius:999px;background:#07101f;color:#fff;padding:16px 28px;font-size:15px;font-weight:650;cursor:pointer}
.cta button:hover{background:#16263f}
.info footer{text-align:center;color:rgba(255,255,255,.62);font-size:13px;margin-top:42px}
.reveal{opacity:0;transform:translateY(12px);transition:opacity .35s ease,transform .35s cubic-bezier(.22,1,.36,1)}
.reveal.in{opacity:1;transform:none}
@media(max-width:760px){.grid,.steps{grid-template-columns:1fr}.cta{flex-direction:column;align-items:flex-start;padding:30px}.info{padding:0 6vw 50px}}
</style></head>
<body>
<div class="scene"><video id="bgVideo" autoplay muted loop playsinline preload="auto" poster="{{ asset('media/auth/clouds-poster.jpg') }}"><source src="{{ asset('media/auth/clouds-4k.mp4') }}" type="video/mp4"></video></div>
<div class="rim" aria-hidden="true"></div>
<div class="logo"><img src="{{ asset('media/auth/aeroconnect-logo-white-transparent.png') }}" alt="AeroConnect"></div>
<div class="indice" aria-hidden="true">Cliquer pour commencer</div>
<nav class="navbar" aria-label="Navigation"><a href="#">Mon espace</a><a href="#">Vols</a><a href="#">Services</a><a href="#">Avis</a><a href="#">Posts</a><a href="#">Aide</a><a href="#" class="login-btn" aria-label="Login"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4.5 20.5c1.6-3.6 4.3-5.4 7.5-5.4s5.9 1.8 7.5 5.4"/></svg>Login</a></nav>
<div class="leave"><small>AEROCONNECT</small><h1>Leave the<br>itinerary<br>behind.</h1></div>
<section class="panel"><form class="card" id="loginForm" method="post" action="{{ route('login.submit') }}">
@csrf
<h2>Bon retour</h2><p class="sub">Connectez-vous à votre compte AeroConnect.</p>
@if (session('success') || session('status'))<div class="msg" role="status">{{ session('success') ?? session('status') }}</div>@endif
@error('email')<div class="msg" role="alert">{{ $message }}</div>@enderror
@error('password')<div class="msg" role="alert">{{ $message }}</div>@enderror
<label for="email">Email</label><div class="field"><input id="email" name="email" type="email" autocomplete="email" inputmode="email" placeholder="vous@exemple.com" required value="{{ is_string(old('email')) ? old('email') : '' }}"></div>
<label for="password">Mot de passe</label><div class="field pw"><input id="password" name="password" type="password" autocomplete="current-password" placeholder="••••••••" required><button type="button" id="showBtn" aria-pressed="false">Voir</button></div>
<div class="row"><label><input type="checkbox" name="remember"> Se souvenir de moi</label><a href="{{ route('password.request') }}">Mot de passe oublié ?</a></div>
<button class="submit" type="submit">Se connecter</button>
<p class="switch">Pas encore de compte ? <a href="{{ route('register') }}">Créer un compte</a></p>
</form></section>
<main class="info" id="landingInfo">
<div class="wrap">
<p class="scroll-hint">Découvrir AeroConnect</p>
<section class="reveal"><h2>Tout votre voyage, dans un seul espace.</h2>
<p class="lead">AeroConnect rassemble vos vols, vos destinations, les avis des voyageurs et la communauté, pour préparer chaque départ avec confiance.</p></section>
<section class="grid">
<article class="feat reveal"><h3>Vols &amp; billets</h3><p>Retrouvez vos réservations et vos billets, et gardez toutes les informations de votre voyage à portée de main.</p></article>
<article class="feat reveal"><h3>Destinations &amp; avis</h3><p>Explorez les destinations et lisez les avis des voyageurs avant de choisir votre prochaine escale.</p></article>
<article class="feat reveal"><h3>Posts des voyageurs</h3><p>Partagez vos expériences, commentez et découvrez les récits de la communauté AeroConnect.</p></article>
<article class="feat reveal"><h3>Annonces &amp; notifications</h3><p>Restez informé grâce aux annonces et aux notifications, sans manquer une information importante.</p></article>
<article class="feat reveal"><h3>Réclamations &amp; support</h3><p>Un souci pendant le voyage ? Déposez une réclamation et suivez-la depuis votre espace.</p></article>
<article class="feat reveal"><h3>Votre profil voyageur</h3><p>Vos informations, votre activité et vos préférences, réunis dans votre espace personnel sécurisé.</p></article>
</section>
<section class="reveal"><h2>Comment ça marche</h2><div class="steps">
<div class="step"><b>1</b><h3>Créez votre compte</h3><p>Inscrivez-vous en quelques instants et accédez à votre espace AeroConnect.</p></div>
<div class="step"><b>2</b><h3>Préparez votre voyage</h3><p>Consultez les vols, les destinations et les avis pour choisir en toute confiance.</p></div>
<div class="step"><b>3</b><h3>Voyagez connecté</h3><p>Recevez vos notifications, partagez vos posts et gardez vos billets près de vous.</p></div>
</div></section>
<section class="cta reveal"><div><h2>Prêt à décoller ?</h2><p>Connectez-vous pour retrouver vos vols, vos billets et votre communauté.</p></div><button type="button" id="ctaLogin">Se connecter</button></section>
<footer>AeroConnect — Leave the itinerary behind.</footer>
</div></main>
<button class="back" id="backBtn" type="button" aria-label="Retour"><span class="arr" aria-hidden="true">&larr;</span>Retour</button>
<script>
const bgv=document.getElementById('bgVideo');bgv?.play().catch(()=>{});if(matchMedia('(prefers-reduced-motion: reduce)').matches)bgv?.pause();
const goLanding=()=>{document.body.classList.remove('login','nav-back');document.body.classList.add('landing');location.hash='landing'};
const goLogin=(instant)=>{document.body.classList.remove('nav-hidden','leave-fading','scrolled');document.querySelector('.leave').style.opacity='';document.body.classList.add('landing','login');location.hash='login';scrollTo({top:0,behavior:instant?'auto':'smooth'});
 setTimeout(()=>document.getElementById('email')?.focus({preventScroll:true}),instant?50:900)};
const goClosed=()=>{scrollTo(0,0);document.body.classList.remove('landing','login','nav-hidden','scrolled','nav-back','leave-fading');document.querySelector('.leave').style.opacity='';history.replaceState(null,'',location.pathname)};
const backStage=()=>{if(document.body.classList.contains('login'))goLanding();else goClosed()};
document.body.addEventListener('click',e=>{
 if(e.target.closest('.navbar,.panel,.back,.info,a,button,input,label'))return;
 if(!document.body.classList.contains('landing'))goLanding();
});
document.querySelector('.navbar').addEventListener('click',e=>{
 const item=e.target.closest('a,.login-btn');if(!item)return;
 e.preventDefault();e.stopPropagation();
 if(!document.body.classList.contains('login'))goLogin(false);
 else document.getElementById('email')?.focus({preventScroll:true});
});
document.getElementById('ctaLogin')?.addEventListener('click',e=>{e.stopPropagation();goLogin(false)});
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
if(location.hash==='#login'||location.hash==='#open')goLogin(true);
else if(location.hash==='#landing')goLanding();
const pw=document.getElementById('password'),sb=document.getElementById('showBtn');
sb?.addEventListener('click',e=>{e.stopPropagation();const s=pw.type==='password';pw.type=s?'text':'password';sb.textContent=s?'Masquer':'Voir';sb.setAttribute('aria-pressed',String(s))});
@if ($errors->any() || session('success') || session('status'))goLogin(true);@endif
</script></body></html>
