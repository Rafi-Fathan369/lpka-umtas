import test from 'node:test';
import assert from 'node:assert/strict';

test('installed PDF.js parses a real local PDF and retains page geometry across zoom', async () => {
    const {getDocument}=await import('pdfjs-dist/legacy/build/pdf.mjs');
    const objects=[
        '<< /Type /Catalog /Pages 2 0 R >>',
        '<< /Type /Pages /Kids [3 0 R 4 0 R] /Count 2 >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 600 800] /Resources << >> >>',
        '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 600 800] /Resources << >> >>',
    ];
    let pdf='%PDF-1.4\n';const offsets=[0];
    objects.forEach((object,i)=>{offsets.push(Buffer.byteLength(pdf));pdf+=`${i+1} 0 obj\n${object}\nendobj\n`;});
    const xref=Buffer.byteLength(pdf);pdf+=`xref\n0 ${objects.length+1}\n0000000000 65535 f \n`;
    offsets.slice(1).forEach(offset=>{pdf+=`${String(offset).padStart(10,'0')} 00000 n \n`;});
    pdf+=`trailer\n<< /Size ${objects.length+1} /Root 1 0 R >>\nstartxref\n${xref}\n%%EOF\n`;
    const loading=getDocument({data:new Uint8Array(Buffer.from(pdf)),isEvalSupported:false});
    try{
        const document=await loading.promise;assert.equal(document.numPages,2);
        const page=await document.getPage(2),small=page.getViewport({scale:1}),large=page.getViewport({scale:2});
        assert.equal(small.width,600);assert.equal(large.width,1200);
        const normalized={x:.2,y:.3};assert.equal(normalized.x*large.width,240);assert.equal(normalized.y*small.height,240);
    }finally{await loading.destroy();}
});
