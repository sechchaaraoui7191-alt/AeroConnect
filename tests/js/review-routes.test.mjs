import test from 'node:test';
import assert from 'node:assert/strict';
import { destinationArc } from '../../resources/js/review-routes.js';

test('links start and end at the actual destination coordinates', () => {
    const from=[31.63,-7.98], to=[40.71,-74.01];
    const arc=destinationArc(from,to).flat();
    assert.ok(Math.abs(arc[0][0]-from[0])<1e-8);
    assert.ok(Math.abs(arc[0][1]-from[1])<1e-8);
    assert.ok(Math.abs(arc.at(-1)[0]-to[0])<1e-8);
    assert.ok(Math.abs(arc.at(-1)[1]-to[1])<1e-8);
    assert.ok(arc[24][0]>(from[0]+to[0])/2);
});
test('crossing the date line splits the path instead of drawing across the whole map', () => {
    const segments=destinationArc([35,170],[40,-160]);
    assert.equal(segments.length,2);
    for(const segment of segments) for(let i=1;i<segment.length;i++) assert.ok(Math.abs(segment[i][1]-segment[i-1][1])<180);
});
test('all sampled connections have finite coordinates within world bounds', () => {
    for(const [from,to] of [[[64,-150],[35,140]],[[-34,18],[48,2]],[[0,0],[0,0]],[[80,-170],[80,170]]]) {
        for(const point of destinationArc(from,to).flat()) {
            assert.ok(point.every(Number.isFinite)); assert.ok(Math.abs(point[0])<=90); assert.ok(Math.abs(point[1])<=180);
        }
    }
});
