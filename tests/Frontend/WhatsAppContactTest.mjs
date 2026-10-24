import test from 'node:test';
import assert from 'node:assert/strict';
import {initializeWhatsAppContact, normalizePhone, whatsappUrl} from '../../resources/js/whatsapp-contact.js';

function contact(phone='081234567890',text='Assalamu\'alaikum & bantuan?') {
    let handler,bindings=0;
    const message={textContent:''};
    const button={addEventListener:(name,fn)=>{assert.equal(name,'click');handler=fn;bindings++;}};
    const form={dataset:{},elements:{phone:{value:phone},default_message:{value:text}},querySelector:s=>s==='[data-wa-test]'?button:message};
    const doc={querySelector:()=>form};const opened=[];
    const win={open:(...args)=>opened.push(args)};
    return {doc,win,opened,message,click:()=>handler(),bindings:()=>bindings};
}

test('test button opens official encoded WhatsApp with current unsaved fields only on explicit click',()=>{
    const c=contact();initializeWhatsAppContact(c.doc,c.win);assert.equal(c.opened.length,0);
    c.click();assert.equal(c.opened.length,1);
    const [url,target,features]=c.opened[0];const parsed=new URL(url);
    assert.equal(parsed.hostname,'wa.me');assert.equal(parsed.pathname,'/6281234567890');assert.equal(parsed.searchParams.get('text'),"Assalamu'alaikum & bantuan?");
    assert.equal(target,'_blank');assert.equal(features,'noopener,noreferrer');assert.match(c.message.textContent,/Pesan belum dikirim/);assert.match(c.message.textContent,/perlu disimpan/);
});

test('invalid number or empty template does not open WhatsApp',()=>{
    for(const [phone,message] of [['javascript:alert(1)','Hello'],['123','Hello'],['081234567890','   ']]) {
        const c=contact(phone,message);initializeWhatsAppContact(c.doc,c.win);c.click();assert.equal(c.opened.length,0);assert.match(c.message.textContent,/valid/);
    }
});

test('initialization is safe on other pages and does not duplicate handlers',()=>{
    initializeWhatsAppContact({querySelector:()=>null},{});
    const c=contact();initializeWhatsAppContact(c.doc,c.win);initializeWhatsAppContact(c.doc,c.win);assert.equal(c.bindings(),1);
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