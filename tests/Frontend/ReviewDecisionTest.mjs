import test from 'node:test';
import assert from 'node:assert/strict';
import {initializeReviewDecision,decisionMessages} from '../../resources/js/review-decision.js';
import {initializeProposalIntake} from '../../resources/js/proposal-workspace.js';

function setup(operation='approved') {
    const elements=new Map();
    const create=()=>({handlers:{},value:'',disabled:false,hidden:false,dataset:{},textContent:'',addEventListener(name,fn){this.handlers[name]=fn;},emit(name,extra={}){const event={preventDefault(){this.defaultPrevented=true;},...extra};this.handlers[name]?.(event);return event;},focus(){this.focused=true;},showModal(){this.open=true;},close(){this.open=false;}});
    for(const key of ['form','save','draft','submit-status','confirm','confirm-title','confirm-description','confirm-cancel','confirm-accept']) elements.set(`[data-pdf-${key==='form'?'review-form':key}]`,create());
    const form=elements.get('[data-pdf-review-form]');form.dataset.draftUrl='/private/draft';
    form.elements={operation:{value:operation},applicant_message:{value:'',focus(){}},admin_instruction:{value:'',focus(){}},hardcopy_document:{value:'',focus(){}},draft_revision:{value:'0'}};
    form.querySelector=()=>null; form.reportValidity=()=>true;
    form.requestSubmit=()=>{form.lastSubmit=form.emit('submit');};
    const field=create(); field.dataset.reviewField='meeting hardcopy';field.querySelectorAll=()=>[];
    const root={querySelector:key=>elements.get(key),querySelectorAll:()=>[field]};
    const on=(el,name,fn)=>el?.addEventListener(name,fn);
    return {elements,form,field,root,on};
}

test('decision uses specific custom modal and only confirmed valid action submits',()=>{
    const c=setup();
    initializeReviewDecision(c.root,{on:c.on,sync(){},valid:()=>true},{});
    assert.equal(c.field.hidden,true);
    const first=c.form.emit('submit');assert.equal(first.defaultPrevented,true);
    assert.equal(c.elements.get('[data-pdf-confirm-title]').textContent,'Setujui Proposal?');
    c.elements.get('[data-pdf-confirm-cancel]').emit('click');assert.equal(c.elements.get('[data-pdf-confirm]').open,false);assert.equal(c.form.lastSubmit,undefined);
    c.form.emit('submit');c.elements.get('[data-pdf-confirm-accept]').emit('click');
    assert.equal(c.form.lastSubmit.defaultPrevented,undefined);assert.equal(c.elements.get('[data-pdf-save]').disabled,true);
    assert.equal(c.form.emit('submit').defaultPrevented,true);
    assert.equal(new Set(Object.values(decisionMessages).map(row=>row[0])).size,7);
});

test('revision and return admin enforce their own fields before showing modal',()=>{
    for(const operation of ['revision_requested','return_admin','hardcopy','meeting','rejected']) {
        const c=setup(operation);
        initializeReviewDecision(c.root,{on:c.on,sync(){},valid:()=>true},{});
        c.form.emit('submit');assert.equal(c.elements.get('[data-pdf-confirm]').open,undefined);
        assert.ok(c.elements.get('[data-pdf-submit-status]').textContent.includes('wajib'));
        if(operation==='meeting'||operation==='hardcopy') assert.equal(c.field.hidden,false);
    }
});

test('draft performs real save without final completeness and keeps errors visible',async()=>{
    const c=setup('revision_requested');
    const OriginalFormData=globalThis.FormData;
    globalThis.FormData=class extends Map { constructor(){super([['annotation_payload','[]']]);} };
    let calls=0;
    try {
        initializeReviewDecision(c.root,{on:c.on,sync(){},valid:()=>true},{fetch:async(url,options)=>{
            calls++; assert.equal(url,'/private/draft');assert.equal(options.body.get('_method'),'PUT');assert.equal(options.body.get('visibility'),'APPLICANT');
            return {ok:calls===1,status:calls===1?200:409,json:async()=>({revision:1,message:'Draft tersimpan'})};
        }});
        await c.elements.get('[data-pdf-draft]').handlers.click();assert.equal(c.form.elements.draft_revision.value,'1');assert.equal(c.form.lastSubmit,undefined);
        assert.equal(c.elements.get('[data-pdf-submit-status]').textContent,'Draft tersimpan');
        await c.elements.get('[data-pdf-draft]').handlers.click();assert.match(c.elements.get('[data-pdf-submit-status]').textContent,/berubah/);
    }finally{globalThis.FormData=OriginalFormData;}
});

test('proposal intake progress reflects real fields and category controls organization inputs',()=>{
    const listeners={};const organization={hidden:false,querySelectorAll:()=>[input],querySelector:()=>select};
    const input={disabled:false};const select={value:'1',selectedOptions:[{hidden:true}]};
    const radio={value:'INDIVIDUAL'};const options=[{dataset:{category:'UKM'},hidden:false}];
    const category={dataset:{},querySelector:s=>s.includes(':checked')?radio:organization,querySelectorAll:()=>options,addEventListener:(name,fn)=>listeners.category=fn};
    const fields=[{type:'text',value:'Kegiatan'},{type:'file',files:[]}];const progress={value:0},label={textContent:''};
    const organizationName={value:''};
    const intake={dataset:{profileReady:'false'},querySelectorAll:()=>fields,querySelector:s=>({'[data-proposal-progress]':progress,'[data-proposal-progress-label]':label,'[name=proposer_category]:checked':radio,'[name=ormawa_id]':select,'[name=proposer_name]':organizationName})[s],addEventListener:(name,fn)=>listeners[name]=fn};
    initializeProposalIntake({querySelectorAll:s=>s==='[data-proposal-category]'?[category]:[intake]});
    assert.equal(organization.hidden,true);assert.equal(input.disabled,true);assert.equal(progress.value,33);
    radio.value='BEM';listeners.category();assert.equal(organization.hidden,false);assert.equal(select.value,'');assert.equal(options[0].hidden,true);
    intake.dataset.profileReady='true';fields[1].files=[{}];listeners.change();assert.equal(progress.value,75);
    organizationName.value='Himpunan Mahasiswa';listeners.input();assert.equal(progress.value,100);
});
