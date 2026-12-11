import { clamp, flightPose } from './auth/flight-motion.js';

const page = document.querySelector('[data-sky-login]');
if (page) initializeFlight(page);

function initializeFlight(scene) {
    const panel=scene.querySelector('[data-sky-panel]');
    const plane=scene.querySelector('[data-sky-plane]');
    const canvas=scene.querySelector('[data-sky-aircraft]');
    const open=scene.querySelector('[data-sky-open]');
    const video=scene.querySelector('[data-sky-video]');
    if(!panel || !plane || !canvas || !open) return;
    const motion=window.matchMedia('(prefers-reduced-motion: reduce)');
    let progress=scene.dataset.keepVisible==='true' || motion.matches ? 1 : 0;
    let target=progress,previousPoint=null,distance=0,frame=null,lastTime=null;
    let aircraft=null,disposed=false,fallback=false,automatic=false,lastDraw=0;
    const render=(time=0) => {
        scene.style.setProperty('--flight-progress',String(progress));
        scene.style.setProperty('--form-reveal',String(flightPose(progress,19).form));
        scene.classList.toggle('sky-flight-started',progress>.44);
        scene.classList.toggle('sky-flight-complete',progress>=1);
        panel.inert=progress<1;plane.inert=progress>=1;
        if(aircraft && !disposed) {
            try { aircraft.draw(progress,time); } catch { failSafely(); }
        }
    };
    function revealForm(focus=false) {
        target=progress=1;automatic=false;
        if(frame!==null) window.cancelAnimationFrame(frame);
        frame=null;
        if(fallback) { aircraft?.dispose();aircraft=null; }
        scene.style.setProperty('--flight-progress','1');
        scene.style.setProperty('--form-reveal','1');
        scene.classList.add('sky-flight-started','sky-flight-complete');
        panel.inert=false;plane.inert=true;
        if(focus)panel.querySelector('input:not([type="hidden"])')?.focus({preventScroll:true});
    }
    function failSafely() { fallback=true;revealForm(); }
    const animate=(time) => {
        frame=null;
        if(disposed || document.hidden)return;
        const elapsed=lastTime===null ? 16 : Math.min(48,time-lastTime);lastTime=time;
        if(automatic)target=Math.min(1,target+elapsed/2400);
        progress+=(target-progress)*(1-Math.exp(-elapsed/130));
        if(target-progress<.0005)progress=target;
        if(automatic && target===1 && progress>.999)progress=1;
        if(time-lastDraw>=15 || progress>=1) {render(time);lastDraw=time;}
        if(progress>=1)revealForm();
        else if(automatic || progress<target)frame=window.requestAnimationFrame(animate);
    };
    const schedule=() => {if(frame===null && progress<1 && !document.hidden){lastTime=null;frame=window.requestAnimationFrame(animate);}};
    const takeOff=() => {
        if(!aircraft || motion.matches || fallback)return revealForm(true);
        automatic=true;schedule();
    };
    document.addEventListener('pointermove',event => {
        if(progress>=1 || automatic || !aircraft || event.pointerType==='touch')return;
        const point={x:event.clientX,y:event.clientY};
        if(previousPoint){distance+=Math.min(100,Math.hypot(point.x-previousPoint.x,point.y-previousPoint.y));target=clamp(distance/1400);schedule();}
        previousPoint=point;
    },{passive:true});
    document.documentElement.addEventListener('pointerleave',()=>{previousPoint=null;});
    document.addEventListener('keydown',event=>{if(event.key==='Tab')revealForm();});
    plane.addEventListener('click',takeOff);open.addEventListener('click',()=>revealForm(true));
    panel.addEventListener('focusin',()=>revealForm());panel.addEventListener('input',()=>revealForm());
    canvas.addEventListener('webglcontextlost',event=>{event.preventDefault();failSafely();});
    const updateVideo=() => {
        if(!video)return;video.muted=true;
        if(document.hidden || motion.matches || navigator.connection?.saveData){video.autoplay=false;video.pause();}
        else{video.autoplay=true;video.play()?.catch(()=>{});}
    };
    motion.addEventListener('change',()=>{if(motion.matches)revealForm();updateVideo();});
    document.addEventListener('visibilitychange',()=>{updateVideo();if(!document.hidden){if(aircraft)render();schedule();}});
    window.addEventListener('pageshow',()=>{if(aircraft && !disposed)render();});
    window.addEventListener('pagehide',event=>{
        if(frame!==null)window.cancelAnimationFrame(frame);frame=null;
        if(!event.persisted){disposed=true;aircraft?.dispose();aircraft=null;}
    });
    render();updateVideo();
    if(progress>=1)return;
    const timeout=window.setTimeout(()=>{if(!aircraft)failSafely();},6500);
    import('./auth/aircraft-renderer.js').then(({createAircraftRenderer})=>{
        window.clearTimeout(timeout);
        if(disposed || fallback || progress>=1)return;
        try {
            aircraft=createAircraftRenderer(canvas);
            scene.classList.add('sky-three-ready');
            scene.dataset.threeReady='true';render();
        } catch { failSafely(); }
    }).catch(()=>{window.clearTimeout(timeout);failSafely();});
}
