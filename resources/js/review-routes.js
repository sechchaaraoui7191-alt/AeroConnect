// Decorative links between reviewed destinations, never scheduled flight routes.
export function destinationArc(from, to) {
    let delta = to[1] - from[1];
    if (delta > 180) delta -= 360;
    if (delta < -180) delta += 360;
    const lift = Math.min(26, Math.hypot(to[0]-from[0], delta) * .2);
    const control = Math.min(80, (from[0]+to[0])/2 + lift);
    const segments = [[]];
    for (let i=0; i<=48; i++) {
        const t=i/48;
        const lat=(1-t)*(1-t)*from[0]+2*(1-t)*t*control+t*t*to[0];
        const raw=from[1]+delta*t;
        const lon=((raw+180)%360+360)%360-180;
        let segment=segments[segments.length-1];
        if (segment.length && Math.abs(lon-segment[segment.length-1][1])>180) {
            segment=[]; segments.push(segment);
        }
        segment.push([lat,lon]);
    }
    return segments.filter(segment=>segment.length>1);
}
