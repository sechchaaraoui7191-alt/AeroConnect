import * as THREE from 'three';
import { createAircraft } from './aircraft-model.js';
import { flightPose, flightCameraDistance } from './flight-motion.js';

export function createAircraftRenderer(canvas) {
    const renderer=new THREE.WebGLRenderer({canvas,alpha:true,antialias:true,powerPreference:'default'});
    renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1,1.5));
    renderer.setClearColor(0x000000,0);
    renderer.outputColorSpace=THREE.SRGBColorSpace;
    renderer.toneMapping=THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure=1.05;
    const scene=new THREE.Scene();
    const camera=new THREE.PerspectiveCamera(40,1,.1,200);
    const {aircraft,fans}=createAircraft();scene.add(aircraft);
    scene.add(new THREE.HemisphereLight(0xe1f1ff,0x788997,2.6));
    const sun=new THREE.DirectionalLight(0xffffff,3.4);sun.position.set(-5,9,12);scene.add(sun);
    const fill=new THREE.DirectionalLight(0xc9dfff,1.6);fill.position.set(7,2,-8);scene.add(fill);
    let cameraDistance=19,lastProgress=0,lastTime=0;
    const resize=() => {
        const width=window.innerWidth,height=window.innerHeight;
        camera.aspect=width/height;
        cameraDistance=flightCameraDistance(camera.aspect);
        camera.position.set(0,.65,cameraDistance);camera.lookAt(0,.2,0);camera.updateProjectionMatrix();
        renderer.setSize(width,height,false);
        draw(lastProgress,lastTime);
    };
    resize();
    function draw(progress,time=0) {
        lastProgress=progress;lastTime=time;
        const pose=flightPose(progress,cameraDistance);
        aircraft.position.set(pose.x,pose.y,pose.z);
        aircraft.rotation.set(pose.pitch,0,pose.roll);
        for(let i=0;i<fans.length;i++)fans[i].rotation.z=time*.0025*(i?1:-1);
        renderer.render(scene,camera);
    }
    draw(0);
    window.addEventListener('resize',resize);
    return {
        draw,
        dispose() {
            window.removeEventListener('resize',resize);
            const geometries=new Set(),materials=new Set();
            aircraft.traverse(object => {
                if(object.geometry)geometries.add(object.geometry);
                if(object.material)for(const material of Array.isArray(object.material)?object.material:[object.material])materials.add(material);
            });
            geometries.forEach(geometry=>geometry.dispose());materials.forEach(material=>material.dispose());
            renderer.dispose();
        },
    };
}
