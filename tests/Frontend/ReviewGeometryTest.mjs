import test from 'node:test';
import assert from 'node:assert/strict';
import { normalizedPoint, rectangle, normalizePhone, whatsappUrl } from '../../resources/js/review-geometry.js';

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
test('WhatsApp uses official encoded manual links and rejects arbitrary URLs or invalid numbers', () => {
    assert.equal(normalizePhone('081234567890'),'6281234567890');
    assert.equal(normalizePhone('+62 (812) 3456-7890'),'6281234567890');
    assert.equal(normalizePhone('javascript:alert(1)'),null);
    assert.equal(normalizePhone('123'),null);
    assert.equal(whatsappUrl(null,'Message'),null);
    const url=new URL(whatsappUrl(normalizePhone('081234567890'),'Halo Admin\nNo: LPKA-2026-A&B'));
    assert.equal(url.hostname,'wa.me');assert.equal(url.pathname,'/6281234567890');
    assert.equal(url.searchParams.get('text'),'Halo Admin\nNo: LPKA-2026-A&B');
});
