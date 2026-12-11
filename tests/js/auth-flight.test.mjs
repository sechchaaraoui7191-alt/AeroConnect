import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import vm from 'node:vm';
import * as THREE from 'three';
import { createAircraft } from '../../resources/js/auth/aircraft-model.js';
import { clamp, flightPose, flightCameraDistance } from '../../resources/js/auth/flight-motion.js';

test('the aircraft is one opaque 3D assembly with finite geometry and two engines',()=>{
    const {aircraft,fans}=createAircraft();
    assert.equal(fans.length,2);
    let vertices=0;
    aircraft.traverse(mesh=>{
        if(!mesh.geometry)return;
        const positions=mesh.geometry.attributes.position.array;
        vertices+=positions.length/3;
        for(const coordinate of positions)assert.ok(Number.isFinite(coordinate));
        assert.notEqual(mesh.material?.transparent,true);
        assert.equal(mesh.visible,true);
    });
    assert.ok(vertices>5000);
    const size=new THREE.Box3().setFromObject(aircraft).getSize(new THREE.Vector3());
    assert.ok(size.x>16 && size.z>11 && size.y>3);
});

test('there is no empty stage before the form appears, on desktop and mobile',()=>{
    const {aircraft}=createAircraft();
    for(const aspect of [1920/1080,390/844]) {
        const distance=flightCameraDistance(aspect);
        const camera=new THREE.PerspectiveCamera(40,aspect,.1,200);
        camera.position.set(0,.65,distance);camera.lookAt(0,.2,0);camera.updateMatrixWorld();
        let previous=flightPose(0,distance);
        for(let step=0;step<=100;step++) {
            const p=step/100,pose=flightPose(p,distance);
            assert.ok(pose.y>=previous.y && pose.z>=previous.z);
            assert.ok(Math.abs(pose.pitch-previous.pitch)<.03);
            aircraft.position.set(pose.x,pose.y,pose.z);aircraft.rotation.set(pose.pitch,0,pose.roll);aircraft.updateMatrixWorld(true);
            if(pose.form<.05){
                let visible=false;
                aircraft.traverse(mesh=>{
                    if(visible || !mesh.geometry || mesh.isInstancedMesh)return;
                    const positions=mesh.geometry.attributes.position;
                    for(let i=0;i<positions.count;i+=12){
                        const point=new THREE.Vector3().fromBufferAttribute(positions,i).applyMatrix4(mesh.matrixWorld).project(camera);
                        if(Math.abs(point.x)<=1 && Math.abs(point.y)<=1 && point.z>=-1 && point.z<=1){visible=true;break;}
                    }
                });
                assert.ok(visible,`aircraft absent before form: aspect=${aspect}, progress=${p}`);
            }
            previous=pose;
        }
        assert.equal(previous.form,1);
    }
});

async function controller({keep=false,reduced=false,fail=false}={}) {
    const events={},windowEvents={},planeEvents={},canvasEvents={},props={},classes=new Set(),queue=new Map(),timers=new Map(),draws=[];
    let id=0,time=0,disposed=0;
    const panel={inert:false,addEventListener(){},querySelector:()=>({focus(){}})};
    const plane={inert:false,addEventListener:(name,fn)=>planeEvents[name]=fn};
    const canvas={addEventListener:(name,fn)=>canvasEvents[name]=fn};
    const nodes={'[data-sky-panel]':panel,'[data-sky-plane]':plane,'[data-sky-aircraft]':canvas,'[data-sky-open]':{addEventListener(){}},'[data-sky-video]':{pause(){},play:()=>Promise.resolve()}};
    const scene={dataset:{keepVisible:String(keep)},querySelector:selector=>nodes[selector],style:{setProperty:(name,value)=>props[name]=value},classList:{toggle:(name,on)=>on?classes.add(name):classes.delete(name),add:(...names)=>names.forEach(name=>classes.add(name))}};
    const document={querySelector:()=>scene,hidden:false,addEventListener:(name,fn)=>events[name]=fn,documentElement:{addEventListener(){}}};
    const source=fs.readFileSync(new URL('../../resources/js/auth-sky.js',import.meta.url),'utf8').replace(/^import .*?;\s*/,'').replace("import('./auth/aircraft-renderer.js')",'loadRenderer()');
    vm.runInNewContext(source,{
        clamp,flightPose,document,navigator:{},
        loadRenderer:()=>fail?Promise.reject(new Error('WebGL unavailable')):Promise.resolve({createAircraftRenderer:()=>({draw:p=>draws.push(p),dispose:()=>disposed++})}),
        window:{matchMedia:()=>({matches:reduced,addEventListener(){}}),setTimeout:fn=>{timers.set(++id,fn);return id},clearTimeout:i=>timers.delete(i),requestAnimationFrame:fn=>{queue.set(++id,fn);return id},cancelAnimationFrame:i=>queue.delete(i),addEventListener:(name,fn)=>windowEvents[name]=fn},
    });
    await new Promise(resolve=>setImmediate(resolve));
    return {panel,plane,props,classes,events,planeEvents,canvasEvents,windowEvents,draws,document,flush(){let limit=2000;while(queue.size && limit--){const[i,fn]=queue.entries().next().value;queue.delete(i);time+=16;fn(time);}assert.ok(limit>0);},get disposed(){return disposed;}};
}

test('cursor movement follows the same model from front to overhead to form',async()=>{
    const s=await controller();assert.equal(s.panel.inert,true);assert.equal(s.classes.has('sky-three-ready'),true);
    s.events.pointermove({clientX:0,clientY:0,pointerType:'mouse'});
    for(let i=1;i<=28;i++)s.events.pointermove({clientX:i*50,clientY:0,pointerType:'mouse'});
    s.flush();assert.equal(s.panel.inert,false);assert.equal(s.draws[0],0);assert.equal(s.draws.at(-1),1);
    assert.ok(s.draws.length>20);
    for(let i=1;i<s.draws.length;i++)assert.ok(s.draws[i]>=s.draws[i-1]);
});

test('tap animates, and keyboard, saved errors and reduced motion remain accessible',async()=>{
    let s=await controller();s.planeEvents.click();s.flush();assert.equal(s.panel.inert,false);
    s=await controller();s.events.keydown({key:'Tab'});assert.equal(s.panel.inert,false);
    assert.equal((await controller({keep:true})).panel.inert,false);
    assert.equal((await controller({reduced:true})).panel.inert,false);
});

test('failed WebGL or lost context reveals the login without blocking it',async()=>{
    assert.equal((await controller({fail:true})).panel.inert,false);
    const s=await controller();s.canvasEvents.webglcontextlost({preventDefault(){}});
    assert.equal(s.panel.inert,false);assert.equal(s.disposed,1);
});
