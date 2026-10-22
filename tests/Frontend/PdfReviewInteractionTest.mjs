import test from 'node:test';
import assert from 'node:assert/strict';
import { initializePdfReview } from '../../resources/js/pdf-review.js';

class Element {
    handlers=new Map(); children=[]; dataset={}; style={}; value=''; attributes={}; hidden=false;
    classList={toggle(){}};
    addEventListener(name,fn){this.handlers.set(name,fn);}
    removeEventListener(name){this.handlers.delete(name);}
    emit(name,event={}){this.handlers.get(name)?.({preventDefault(){},...event});}
    setAttribute(name,value){this.attributes[name]=value;}
    replaceChildren(){this.children=[];}
    append(el){this.children.push(el);}
    setPointerCapture(){}
    getBoundingClientRect(){return {left:10,top:20,width:1000,height:1500};}
    closest(){return this;}
    focus(){} scrollIntoView(){}
    showModal(){this.open=true;} close(){this.open=false;}
}

test('actual PDF interaction controller draws saves reloads and erases only own version annotations', async()=>{
    const priorDocument=globalThis.document, priorWindow=globalThis.window;
    const elements=new Map();
    for(const selector of ['[data-pdf-status]','[data-pdf-canvas]','[data-pdf-overlay]','[data-pdf-review-form]','[data-pdf-payload]','[data-pdf-save]','[data-pdf-annotations]','[data-pdf-comments]','[data-pdf-page]','[data-pdf-total]','[data-pdf-zoom]','[data-pdf-prev]','[data-pdf-next]','[data-pdf-zoom-out]','[data-pdf-zoom-in]','[data-pdf-comment]','[data-pdf-undo]','[data-pdf-submit-status]','.v5-pdf-scroll','.v5-pdf-sheet']) elements.set(selector,new Element());
    const saved={page:1,tool:'highlight',geometry:{x:.1,y:.1,w:.2,h:.1},comment:'Catatan terkirim',author:'Kepala LPKA'};
    for(const selector of ['[data-pdf-confirm]','[data-pdf-confirm-title]','[data-pdf-confirm-description]','[data-pdf-confirm-cancel]','[data-pdf-confirm-accept]']) elements.set(selector,new Element());
    elements.get('[data-pdf-annotations]').textContent=JSON.stringify([saved]);
    elements.get('[data-pdf-payload]').value='[]';elements.get('.v5-pdf-scroll').clientWidth=1032;
    const tools=['pan','highlight','red','pen','comment','erase'].map(pdfTool=>Object.assign(new Element(),{dataset:{pdfTool}}));
    const form=elements.get('[data-pdf-review-form]');form.elements={operation:{value:'note'}};form.elements.operation=new Element();form.elements.operation.value='note';
    form.requestSubmit=()=>form.emit('submit');
    const root={dataset:{source:'/private/pdf',editable:'true'},querySelector:s=>elements.get(s),querySelectorAll:s=>s==='[data-pdf-tool]'?tools:[]};
    globalThis.document={createElementNS:()=>new Element(),createElement:()=>new Element()};globalThis.window={devicePixelRatio:1,confirm:()=>true};
    let destroyed=0,renders=0;
    const runtime=async()=>({getDocument:options=>{
        assert.equal(options.withCredentials,true);assert.equal(options.isEvalSupported,false);
        return {promise:Promise.resolve({numPages:2,getPage:async()=>({getViewport:({scale})=>({width:1000*scale,height:1500*scale}),render:()=>{renders++;return {promise:Promise.resolve(),cancel(){}};}})}),destroy(){destroyed++;}};
    }});
    try{
        await initializePdfReview(root,runtime);
        assert.equal(elements.get('[data-pdf-save]').disabled,false);
        const overlay=elements.get('[data-pdf-overlay]');
        tools[1].emit('click');overlay.emit('pointerdown',{clientX:210,clientY:320,pointerId:1});overlay.emit('pointermove',{clientX:510,clientY:470});overlay.emit('pointerup');
        let marks=JSON.parse(elements.get('[data-pdf-payload]').value);assert.equal(marks.length,1);assert.equal(marks[0].x,.2);assert.equal(marks[0].y,.2);
        const original=overlay.children[0];assert.equal(original.dataset.draft,'');
        tools[5].emit('click');overlay.emit('pointerdown',{target:original});assert.equal(JSON.parse(elements.get('[data-pdf-payload]').value).length,1);
        overlay.emit('pointerdown',{target:overlay.children[1]});assert.equal(JSON.parse(elements.get('[data-pdf-payload]').value).length,0);
        tools[3].emit('click');overlay.emit('pointerdown',{clientX:110,clientY:170,pointerId:2});overlay.emit('pointermove',{clientX:210,clientY:320});overlay.emit('pointerup');
        marks=JSON.parse(elements.get('[data-pdf-payload]').value);assert.equal(marks[0].tool,'pen');assert.equal(marks[0].points.length,2);
        elements.get('[data-pdf-comment]').value='Perbaiki anggaran';tools[4].emit('click');overlay.emit('pointerdown',{clientX:310,clientY:470});
        marks=JSON.parse(elements.get('[data-pdf-payload]').value);assert.equal(marks[1].comment,'Perbaiki anggaran');assert.equal(marks[1].x,.3);
        form.emit('submit');assert.equal(elements.get('[data-pdf-confirm]').open,true);assert.equal(elements.get('[data-pdf-save]').disabled,false);
        elements.get('[data-pdf-confirm-accept]').emit('click');assert.equal(elements.get('[data-pdf-save]').disabled,true);
        const payload=elements.get('[data-pdf-payload]').value;
        await initializePdfReview(root,runtime);assert.equal(destroyed,1);assert.equal(elements.get('[data-pdf-payload]').value,payload);
        elements.get('[data-pdf-zoom-in]').emit('click');await new Promise(resolve=>setTimeout(resolve,0));assert.equal(elements.get('[data-pdf-zoom]').textContent,'125%');assert.ok(renders>=3);
        assert.equal(JSON.parse(elements.get('[data-pdf-payload]').value)[1].x,.3);
        await initializePdfReview(null,runtime);assert.equal(destroyed,2);
    }finally{globalThis.document=priorDocument;globalThis.window=priorWindow;}
});
