import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeDocumentReview } from '../../resources/js/document-review.js';

class Element {
    handlers=new Map(); children=[]; dataset={}; style={}; value=''; attributes={}; hidden=false;
    classList={toggle(){}};
    addEventListener(name,fn){this.handlers.set(name,[...(this.handlers.get(name)||[]),fn]);}
    removeEventListener(name){this.handlers.delete(name);}
    emit(name,event={}){const e={defaultPrevented:false,preventDefault(){this.defaultPrevented=true;},...event};for(const fn of this.handlers.get(name)||[])fn(e);return e;}
    setAttribute(name,value){this.attributes[name]=value;}
    removeAttribute(name){delete this.attributes[name];}
    replaceChildren(){this.children=[];}
    append(el){this.children.push(el);}
    setPointerCapture(){}
    getBoundingClientRect(){return {left:10,top:20,width:1000,height:1500};}
    closest(){return this;}
    focus(){} scrollIntoView(){}
    showModal(){this.open=true;} close(){this.open=false;}
}

test('actual PDF interaction controller draws saves reloads and erases only own version annotations', async()=>{
    const priorDocument=globalThis.document, priorWindow=globalThis.window, priorFetch=globalThis.fetch, priorFormData=globalThis.FormData;
    const flush=()=>new Promise(resolve=>setTimeout(resolve,0));
    const elements=new Map();
    for(const selector of ['[data-pdf-status]','[data-pdf-canvas]','[data-pdf-overlay]','[data-pdf-review-form]','[data-pdf-payload]','[data-pdf-save]','[data-pdf-annotations]','[data-pdf-comments]','[data-pdf-page]','[data-pdf-total]','[data-pdf-zoom]','[data-pdf-prev]','[data-pdf-next]','[data-pdf-zoom-out]','[data-pdf-zoom-in]','[data-pdf-comment]','[data-pdf-undo]','[data-pdf-submit-status]','.v5-pdf-scroll','.v5-pdf-sheet']) elements.set(selector,new Element());
    const saved={page:1,tool:'highlight',geometry:{x:.1,y:.1,w:.2,h:.1},comment:'Catatan terkirim',comment_number:'1',author:'Kepala LPKA'};
    for(const selector of ['[data-pdf-comment-editor]','[data-pdf-comment-heading]','[data-pdf-comment-save]','[data-pdf-comment-cancel]']) elements.set(selector,new Element());
    elements.get('[data-pdf-annotations]').textContent=JSON.stringify([saved]);
    elements.get('[data-pdf-payload]').value='[]';elements.get('.v5-pdf-scroll').clientWidth=1032;
    const tools=['pan','highlight','red','pen','comment','erase','signature','stamp'].map(pdfTool=>Object.assign(new Element(),{dataset:{pdfTool}}));
    const form=elements.get('[data-pdf-review-form]');form.elements={operation:{value:'note'}};form.elements.operation=new Element();form.elements.operation.value='note';
    form.requestSubmit=()=>form.emit('submit');
    const savedImages=['signature','stamp'].map(kind=>Object.assign(new Element(),{dataset:{savedEndorsementImage:kind,source:'/assets/'+kind}}));
    const stampToggle = new Element(); stampToggle.checked=true; elements.set('[data-pdf-use-stamp]', stampToggle);
    elements.set('[data-endorsement-asset="stamp"]',new Element());
    elements.set('[data-endorsement-save]',new Element());
    const endorse = new Element(); elements.set('[data-pdf-endorse-form]', endorse);
    const messages=new Map(), buttons=new Map();
    for(const target of [form,endorse]) {
        const feedback=new Element(), button=new Element(); messages.set(target,feedback);buttons.set(target,button);
        target.action=target===form?'/review/save':'/review/sign';
        target.querySelector=selector=>selector==='[data-pdf-submit-status]'?feedback:button;
    }
    for(const kind of ['signature','stamp'])for(const coordinate of ['page','x','y','w','h'])elements.set('[data-endorsement-position="'+kind+'-'+coordinate+'"]',new Element());
    const root={dataset:{source:'/private/pdf',editable:'true'},querySelector:s=>elements.get(s),querySelectorAll:s=>s==='[data-pdf-tool]'?tools:s==='[data-saved-endorsement-image]'?savedImages:[]};
    const navigations=[],requests=[];
    globalThis.document=Object.assign(new Element(),{createElementNS:()=>new Element(),createElement:()=>new Element()});globalThis.window=Object.assign(new Element(),{devicePixelRatio:1,confirm:()=>true,location:{href:'http://lpka.test/review',origin:'http://lpka.test',assign:url=>navigations.push(url)}});
    globalThis.FormData=class {constructor(target){this.form=target;}};
    const success=async(url,options)=>{
        if(url.startsWith('/assets/')) {assert.equal(options.credentials,'same-origin');return {ok:true,blob:async()=>new Blob(['PNG_QA'],{type:'image/png'})};}
        requests.push({url,options});return {ok:true,headers:{get:()=> 'application/json'},json:async()=>({message:'Tersimpan',redirect:'/submission'})};
    };
    globalThis.fetch=success;
    let destroyed=0,renders=0;
    const runtime=async()=>({getDocument:options=>{
        assert.equal(options.withCredentials,true);assert.equal(options.isEvalSupported,false);assert.equal(options.httpHeaders['X-Requested-With'],'XMLHttpRequest');
        return {promise:Promise.resolve({numPages:2,getPage:async()=>({getViewport:({scale})=>({width:1000*scale,height:1500*scale}),render:()=>{renders++;return {promise:Promise.resolve(),cancel(){}};}})}),destroy(){destroyed++;}};
    }});
    try{
        await initializeDocumentReview(root,runtime);
        assert.equal(elements.get('[data-pdf-save]').disabled,false);
        assert.equal(elements.get('[data-endorsement-save]').disabled,false);
        window.confirm=()=>false;
        assert.equal(window.emit('beforeunload').defaultPrevented,false); // Loading saved images is not an unsaved change.
        window.confirm=()=>true;
        const overlay=elements.get('[data-pdf-overlay]');
        assert.equal(overlay.children[0].dataset.commentNumber,'1');
        assert.match(elements.get('[data-pdf-comments]').children[0].textContent,/^1\. Catatan terkirim/);
        tools[1].emit('click');overlay.emit('pointerdown',{clientX:210,clientY:320,pointerId:1});overlay.emit('pointermove',{clientX:510,clientY:470});overlay.emit('pointerup');
        let marks=JSON.parse(elements.get('[data-pdf-payload]').value);assert.equal(marks.length,1);assert.equal(marks[0].x,.2);assert.equal(marks[0].y,.2);
        const original=overlay.children[0];assert.equal(original.dataset.draft,'');
        tools[5].emit('click');overlay.emit('pointerdown',{target:original});assert.equal(JSON.parse(elements.get('[data-pdf-payload]').value).length,1);
        overlay.emit('pointerdown',{target:overlay.children[1]});assert.equal(JSON.parse(elements.get('[data-pdf-payload]').value).length,0);
        tools[3].emit('click');overlay.emit('pointerdown',{clientX:110,clientY:170,pointerId:2});overlay.emit('pointermove',{clientX:210,clientY:320});overlay.emit('pointerup');
        marks=JSON.parse(elements.get('[data-pdf-payload]').value);assert.equal(marks[0].tool,'pen');assert.equal(marks[0].points.length,2);
        tools[4].emit('click');overlay.emit('pointerdown',{clientX:310,clientY:470});
        assert.equal(elements.get('[data-pdf-comment-editor]').hidden,false);
        assert.equal(elements.get('[data-pdf-comment]').value,'');
        assert.equal(form.emit('submit').defaultPrevented,true);assert.equal(requests.length,0);
        elements.get('[data-pdf-comment]').value='Perbaiki anggaran';elements.get('[data-pdf-comment-save]').emit('click');
        marks=JSON.parse(elements.get('[data-pdf-payload]').value);assert.equal(marks[1].comment,'Perbaiki anggaran');assert.equal(marks[1].x,.3);
        assert.equal(overlay.children.at(-1).dataset.commentNumber,'2');
        assert.match(elements.get('[data-pdf-comments]').children.at(-1).textContent,/^2\. Perbaiki anggaran/);
        assert.equal(elements.get('[data-pdf-comment-editor]').hidden,true);
        overlay.emit('pointerdown',{target:overlay.children.at(-1),clientX:310,clientY:470});
        elements.get('[data-pdf-comment]').value='Perbaiki anggaran halaman ini';elements.get('[data-pdf-comment-save]').emit('click');
        marks=JSON.parse(elements.get('[data-pdf-payload]').value);assert.equal(marks.length,2);assert.equal(marks[1].comment,'Perbaiki anggaran halaman ini');
        overlay.emit('pointerdown',{clientX:410,clientY:570});elements.get('[data-pdf-comment-cancel]').emit('click');
        assert.equal(JSON.parse(elements.get('[data-pdf-payload]').value).length,2);
        // Validation errors stay in the viewer without downloading or losing corrections.
        globalThis.fetch=async()=>({ok:false,status:422,headers:{get:()=> 'application/json'},json:async()=>({errors:{applicant_message:['Isi alasan penolakan.']}})});
        const retained=elements.get('[data-pdf-payload]').value;
        form.emit('submit');await flush();assert.equal(root.dataset.submitted,undefined);assert.equal(navigations.length,0);
        assert.equal(messages.get(form).textContent,'Isi alasan penolakan.');assert.equal(elements.get('[data-pdf-payload]').value,retained);assert.equal(buttons.get(form).disabled,false);
        globalThis.fetch=async()=>({ok:true,redirected:true,headers:{get:()=> 'application/pdf'}});
        form.emit('submit');await flush();assert.equal(navigations.length,0);assert.match(messages.get(form).textContent,/Sesi berubah/);
        globalThis.fetch=async()=>{throw new TypeError('Failed to fetch');};
        form.emit('submit');await flush();assert.match(messages.get(form).textContent,/Koneksi terputus/);assert.equal(root.dataset.submitted,undefined);
        let resolveRequest;
        globalThis.fetch=(url,options)=>{requests.push({url,options});return new Promise(resolve=>{resolveRequest=resolve;});};
        form.emit('submit');form.emit('submit');assert.equal(requests.length,1);assert.equal(buttons.get(form).disabled,true);
        resolveRequest(await success('/review/save',{}));await flush();assert.equal(root.dataset.submitted,'true');assert.equal(navigations[0],'http://lpka.test/submission');
        assert.equal(requests[0].options.headers.Accept,'application/json');assert.equal(requests[0].options.credentials,'same-origin');
        globalThis.fetch=success;
        const payload=elements.get('[data-pdf-payload]').value;
        await initializeDocumentReview(root,runtime);assert.equal(destroyed,1);assert.equal(elements.get('[data-pdf-payload]').value,payload);
        elements.get('[data-pdf-zoom-in]').emit('click');await new Promise(resolve=>setTimeout(resolve,0));assert.equal(elements.get('[data-pdf-zoom]').textContent,'125%');assert.ok(renders>=3);
        assert.equal(JSON.parse(elements.get('[data-pdf-payload]').value)[1].x,.3);
        assert.equal(overlay.children.at(-1).dataset.commentNumber,'2');
        elements.get('[data-pdf-next]').emit('click');await flush();
        tools[4].emit('click');overlay.emit('pointerdown',{clientX:410,clientY:570});elements.get('[data-pdf-comment]').value='Halaman dua';elements.get('[data-pdf-comment-save]').emit('click');
        assert.equal(overlay.children.at(-1).dataset.commentNumber,'3');
        elements.get('[data-pdf-undo]').emit('click');elements.get('[data-pdf-prev]').emit('click');await flush();
        assert.equal(overlay.children.at(-1).dataset.commentNumber,'2');
        delete root.dataset.submitted;
        window.confirm=()=>false;
        assert.equal(document.emit('livewire:navigate').defaultPrevented,true);
        assert.equal(window.emit('beforeunload').defaultPrevented,true);
        window.confirm=()=>true;
        assert.equal(document.emit('livewire:navigate').defaultPrevented,false);
        assert.equal(endorse.emit('submit').defaultPrevented,true);
        stampToggle.checked=false;stampToggle.emit('change');
        assert.equal(elements.get('[data-endorsement-asset="stamp"]').disabled,true);
        tools[6].emit('click');overlay.emit('pointerdown',{clientX:210,clientY:320,pointerId:3});overlay.emit('pointermove',{clientX:510,clientY:620});overlay.emit('pointerup');
        assert.equal(endorse.emit('submit').defaultPrevented,true);await flush();
        assert.equal(elements.get('[data-endorsement-position="signature-x"]').value,'0.2');
        assert.equal(elements.get('[data-endorsement-position="signature-page"]').value,'1');
        stampToggle.checked=true;stampToggle.emit('change');
        assert.equal(elements.get('[data-endorsement-asset="stamp"]').disabled,false);
        assert.equal(endorse.emit('submit').defaultPrevented,true);
        tools[7].emit('click');overlay.emit('pointerdown',{clientX:110,clientY:170,pointerId:4});overlay.emit('pointermove',{clientX:210,clientY:320});overlay.emit('pointerup');
        assert.equal(endorse.emit('submit').defaultPrevented,true);await flush();
        assert.equal(elements.get('[data-endorsement-position="stamp-x"]').value,'0.1');
        globalThis.fetch=async()=>({ok:false,status:403});
        await initializeDocumentReview(root,runtime);assert.equal(destroyed,2);
        assert.equal(elements.get('[data-endorsement-save]').disabled,true);
        assert.match(elements.get('[data-pdf-status]').textContent,/Tanda tangan atau stempel tidak dapat dimuat/);
        assert.equal(endorse.emit('submit').defaultPrevented,true);
        await initializeDocumentReview(null,runtime);assert.equal(destroyed,3);
    }finally{globalThis.document=priorDocument;globalThis.window=priorWindow;globalThis.fetch=priorFetch;globalThis.FormData=priorFormData;}
});
