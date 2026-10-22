import { cpSync, existsSync, mkdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';
import { resolve } from 'node:path';

const root=fileURLToPath(new URL('..',import.meta.url));
const source=resolve(root,'node_modules/pdfjs-dist');
const target=resolve(root,'public/build/pdfjs');
if (!existsSync(resolve(root,'public/build/manifest.json'))) throw new Error('Build the frontend before copying PDF.js assets.');
mkdirSync(target,{recursive:true});
for(const name of ['cmaps','standard_fonts','wasm','iccs','LICENSE']) cpSync(resolve(source,name),resolve(target,name),{recursive:true});
console.log('PDF.js CMaps, fonts, WASM, color profiles and license copied to local build assets.');
