export const clamp = value => Math.max(0,Math.min(1,value));
export function smooth(start,end,value) {
    const t=clamp((value-start)/(end-start));return t*t*(3-2*t);
}

export function flightCameraDistance(aspect) {
    return Math.max(19,9.3/(Math.tan(20*Math.PI/180)*aspect*.88));
}

// One smooth flight path in actual 3D space. The camera sees the same object throughout.
export function flightPose(progress,distance) {
    const p=clamp(progress);
    return {
        x: 0,
        y: distance*.58*Math.pow(p,2.05),
        z: distance*.83*smooth(.02,1,p),
        pitch: -.32*smooth(.08,.72,p),
        roll: .018*Math.sin(p*Math.PI),
        form: smooth(.44,.94,p),
    };
}
