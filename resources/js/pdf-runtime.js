import { getDocument as loadDocument, GlobalWorkerOptions } from 'pdfjs-dist';
import workerUrl from 'pdfjs-dist/build/pdf.worker.mjs?url';

GlobalWorkerOptions.workerSrc = workerUrl;
export function getDocument(options) {
    const base = import.meta.env.PROD ? import.meta.env.BASE_URL : '/build/';
    const assets = new URL(`${base}pdfjs/`, window.location.origin).href;
    return loadDocument({...options, cMapUrl:`${assets}cmaps/`, cMapPacked:true, standardFontDataUrl:`${assets}standard_fonts/`, wasmUrl:`${assets}wasm/`, iccUrl:`${assets}iccs/`});
}
