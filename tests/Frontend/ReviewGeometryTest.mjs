import test from 'node:test';
import assert from 'node:assert/strict';
import { normalizedPoint, rectangle } from '../../resources/js/review-geometry.js';

test('stored annotation geometry survives zoom pan mobile sizing and JSON reload', () => {
    const p = normalizedPoint(250, 400, {left:50,top:100,width:1000,height:1500});
    assert.deepEqual(p,{x:.2,y:.2});
    const q = normalizedPoint(150, 250, {left:50,top:100,width:500,height:750});
    assert.deepEqual(q,p);
    const box = rectangle(p,{x:.7,y:.3});
    const saved = JSON.parse(JSON.stringify({page:3,tool:'highlight',...box}));
    assert.equal(saved.page,3); assert.equal(saved.x*2000,400); assert.equal(saved.y*3000,600);
    assert.deepEqual(normalizedPoint(-10,999,{left:0,top:0,width:100,height:100}),{x:0,y:1});
    assert.deepEqual(rectangle({x:.8,y:.6},{x:.2,y:.1}),{x:.2,y:.1,w:.6000000000000001,h:.5});
});
