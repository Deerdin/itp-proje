import assert from 'node:assert/strict';
import {createRequire} from 'node:module';
import {readFile} from 'node:fs/promises';
import {resolve} from 'node:path';
const root=resolve(import.meta.dirname,'..');const require=createRequire(import.meta.url);
const modules=process.env.VERILEX_TEST_MODULES||resolve(root,'node_modules');
const native=require(modules+'/@napi-rs/canvas');
globalThis.DOMMatrix=native.DOMMatrix;globalThis.Path2D=native.Path2D;globalThis.ImageData=native.ImageData;
const pdfjs=await import('../assets/vendor/pdfjs/pdf.mjs');pdfjs.GlobalWorkerOptions.workerSrc=root+'/assets/vendor/pdfjs/pdf.worker.mjs';
const {jsPDF}=require('../assets/vendor/pdf/jspdf.umd.min.js');
const tesseract=require((process.env.VERILEX_OCR_MODULES||modules)+'/tesseract.js');
class CanvasFactory {
 create(width,height){const canvas=native.createCanvas(width,height);return {canvas,context:canvas.getContext('2d')};}
 reset(target,width,height){target.canvas.width=width;target.canvas.height=height;}
 destroy(target){target.canvas.width=0;target.canvas.height=0;target.canvas=null;target.context=null;}
 getNoAlphaContext(canvas){return canvas.getContext('2d',{alpha:false});}
}
const line='Kişisel veriler sipariş ve teslimat amacıyla işlenir.';
const font=(await readFile(root+'/assets/fonts/manrope-pdf-regular.ttf')).toString('base64');
const textPdf=new jsPDF();textPdf.addFileToVFS('Manrope.ttf',font);textPdf.addFont('Manrope.ttf','Manrope','normal');textPdf.setFont('Manrope');textPdf.setFontSize(13);textPdf.text(line,20,40);
const options={isEvalSupported:false,disableFontFace:true,CanvasFactory,standardFontDataUrl:root+'/assets/vendor/pdfjs/standard_fonts/',wasmUrl:root+'/assets/vendor/pdfjs/wasm/'};
let task=pdfjs.getDocument({...options,data:new Uint8Array(textPdf.output('arraybuffer'))});
let document=await task.promise;let page=await document.getPage(1);let text=(await page.getTextContent()).items.filter(x=>'str' in x).map(x=>x.str).join(' ');assert.ok(text.includes('sipariş')&&text.includes('teslimat'));await task.destroy();
native.GlobalFonts.registerFromPath(root+'/assets/fonts/manrope-pdf-regular.ttf','VeriLexManrope');
const image=native.createCanvas(1654,2339);const context=image.getContext('2d');context.fillStyle='white';context.fillRect(0,0,1654,2339);context.fillStyle='black';context.font='32px VeriLexManrope';
for(const [i,value] of ['KURGUSAL VERILEX OCR TESTI',line,'Veriler web sitesi formundan elektronik olarak toplanır.'].entries())context.fillText(value,70,200+i*95);
const scanned=new jsPDF();scanned.addImage(image.toDataURL('image/png'),'PNG',10,15,190,268);
task=pdfjs.getDocument({...options,data:new Uint8Array(scanned.output('arraybuffer'))});document=await task.promise;page=await document.getPage(1);assert.equal((await page.getTextContent()).items.length,0);
const viewport=page.getViewport({scale:2.2});const raster=native.createCanvas(Math.ceil(viewport.width),Math.ceil(viewport.height));await page.render({canvas:raster,viewport}).promise;
const worker=await tesseract.createWorker('tur+eng',1,{langPath:root+'/assets/vendor/ocr/lang',cacheMethod:'none'});
try {
 const result=await worker.recognize(raster.toBuffer('image/png'));assert.ok(result.data.text.includes('sipariş')&&result.data.text.includes('teslimat'));console.log('3 PDF/OCR checks passed: text layer, scanned page detection, Turkish OCR.');
}finally{await worker.terminate();await task.destroy();}
