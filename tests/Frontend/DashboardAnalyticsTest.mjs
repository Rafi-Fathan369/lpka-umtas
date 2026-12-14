import test from 'node:test';
import assert from 'node:assert/strict';
import { chartConfiguration, dashboardFilterUrl, palette } from '../../resources/js/dashboard-chart-options.js';
import { initializeDashboardAnalytics } from '../../resources/js/dashboard-analytics.js';

test('chart values labels stacking orientation and status colors follow the server payload', () => {
    const config = chartConfiguration({ type:'bar', labels:['PMB','KWI'], series:[{label:'Selesai',values:[2,1],color:'green'}], horizontal:true, stacked:true });
    assert.deepEqual(config.data.datasets[0].data,[2,1]);
    assert.equal(config.data.datasets[0].backgroundColor,palette.green);
    assert.equal(config.options.indexAxis,'y');
    assert.equal(config.options.scales.x.stacked,true);
    const donut = chartConfiguration({type:'doughnut',labels:['Selesai','Revisi'],series:[{label:'Status',values:[3,2],keys:['COMPLETED','REVISION_REQUIRED']}]},true);
    assert.deepEqual(donut.data.datasets[0].backgroundColor,[palette.green,palette.red]);
    assert.equal(donut.options.animation,false);
    assert.equal(donut.options.scales,undefined);
});

test('filter URLs encode actual selections and omit empty fields', () => {
    const url=dashboardFilterUrl('http://localhost:8000/dashboard',[['period','custom'],['date_from','2026-10-01'],['status',''],['service_type_id','12']]);
    assert.equal(url.searchParams.get('service_type_id'),'12');
    assert.equal(url.searchParams.has('status'),false);
    assert.equal(url.pathname,'/dashboard');
});

class Element extends EventTarget {
    constructor() { super(); this.dataset={}; this.attrs=new Map(); this.queries=new Map(); this.value=''; }
    querySelector(key) { return this.queries.get(key) ?? null; }
    querySelectorAll(key) { return this.queries.get(key) ?? []; }
    setAttribute(key,value) { this.attrs.set(key,value); }
    removeAttribute(key) { this.attrs.delete(key); }
}
function fixture() {
    const doc=new Element(),win=new Element(),root=new Element(),form=new Element(),content=new Element(),feedback=new Element(),reset=new Element(),motion=new Element();
    doc.defaultView=win; doc.queries.set('[data-analytics-dashboard]',root);
    root.dataset={endpoint:'http://localhost:8000/dashboard',defaultMonth:'10',defaultYear:'2026'};
    for(const [key,value] of [['[data-analytics-filters]',form],['[data-analytics-content]',content],['[data-analytics-feedback]',feedback],['[data-analytics-reset]',reset]]) root.queries.set(key,value);
    form.elements=['period','month','year','date_from','date_to','status','academic_year_id'].map(name=>({name,value: name==='period'?'6':name==='month'?'10':name==='year'?'2026':'',disabled:false,matches:()=>false}));
    form.elements.forEach(el=>form.elements[el.name]=el);
    form.reportValidity=()=>true;
    const canvas=new Element(); canvas.parentElement={hidden:false};
    content.queries.set('[data-analytics-payload]',{textContent:JSON.stringify([{id:'submissions',type:'bar',labels:['Okt'],series:[{label:'Jumlah',values:[1]}]}])});
    content.queries.set('[data-analytics-chart="submissions"]',canvas);
    win.matchMedia=()=>motion; motion.matches=true;
    win.location={href:'http://localhost:8000/dashboard'};
    win.history={pushState(_a,_b,url){win.location.href=String(url);}};
    const requests=[],charts=[];
    class FakeChart { constructor(_canvas,config) {this.options=config.options;charts.push(this);} destroy(){this.destroyed=true;} update(){this.updated=true;} }
    class FakeData { constructor(form) {return form.elements.filter(el=>!el.disabled).map(el=>[el.name,el.value]);} }
    const fetch=(url,options)=>new Promise(resolve=>requests.push({url,options,resolve}));
    initializeDashboardAnalytics(doc,{fetch,Chart:FakeChart,FormData:FakeData});
    return {doc,win,root,form,content,feedback,reset,motion,requests,charts};
}
const flush=()=>new Promise(resolve=>setImmediate(resolve));
const submit=f=>f.form.dispatchEvent(new Event('submit',{cancelable:true}));
const response=html=>({ok:true,status:200,redirected:false,json:async()=>({html})});

test('AJAX filters abort stale requests replace content and destroy old charts', async () => {
    const f=fixture(); submit(f); f.form.elements.status.value='COMPLETED'; submit(f);
    assert.equal(f.requests[0].options.signal.aborted,true);
    f.requests[1].resolve(response('latest')); await flush();
    assert.equal(f.content.innerHTML,'latest'); assert.equal(f.charts[0].destroyed,true);
    f.requests[0].resolve(response('stale')); await flush();
    assert.equal(f.content.innerHTML,'latest'); assert.equal(f.root.attrs.get('aria-busy'),'false');
    assert.match(f.win.location.href,/status=COMPLETED/);
    f.doc.dispatchEvent(new Event('livewire:navigating'));
    assert.equal(f.charts.at(-1).destroyed,true);
});

test('validation errors retain existing content and reset restores server WIB defaults', async () => {
    const f=fixture(); submit(f);
    f.requests[0].resolve({ok:false,status:422,redirected:false,json:async()=>({errors:{date_to:['Tanggal tidak sesuai.']}})}); await flush();
    assert.equal(f.feedback.textContent,'Tanggal tidak sesuai.'); assert.equal(f.content.innerHTML,undefined);
    f.form.elements.status.value='REVISED'; f.form.elements.year.value='2024';
    f.reset.dispatchEvent(new Event('click',{cancelable:true}));
    assert.equal(f.form.elements.year.value,'2026'); assert.equal(f.form.elements.status.value,'');
    assert.equal(String(f.requests[1].url),'http://localhost:8000/dashboard');
    f.requests[1].resolve(response('reset')); await flush();
    f.doc.dispatchEvent(new Event('livewire:navigating'));
});

test('back navigation restores filters and reduced motion changes update live charts', async () => {
    const f=fixture(); f.win.location.href='http://localhost:8000/dashboard?status=COMPLETED';
    f.win.dispatchEvent(new Event('popstate'));
    assert.equal(f.form.elements.status.value,'COMPLETED');
    f.requests[0].resolve(response('back')); await flush();
    f.win.location.href='http://localhost:8000/dashboard'; f.win.dispatchEvent(new Event('popstate'));
    assert.equal(f.form.elements.status.value,'');
    f.requests[1].resolve(response('default')); await flush();
    assert.equal(f.charts.at(-1).options.animation,false);
    f.motion.matches=false; f.motion.dispatchEvent(new Event('change'));
    assert.equal(f.charts.at(-1).options.animation.duration,200);
    f.doc.dispatchEvent(new Event('livewire:navigating'));
});

test('leaving the page aborts requests and prevents detached DOM writes', async () => {
    const f=fixture(); submit(f); f.doc.dispatchEvent(new Event('livewire:navigating'));
    assert.equal(f.requests[0].options.signal.aborted,true);
    f.requests[0].resolve(response('detached')); await flush();
    assert.equal(f.content.innerHTML,undefined);
});
