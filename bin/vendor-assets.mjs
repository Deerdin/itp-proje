import {mkdir,copyFile,readFile,writeFile,readdir} from 'node:fs/promises';
import {resolve,join,relative} from 'node:path';
import {createHash} from 'node:crypto';
const root=resolve(import.meta.dirname,'..');
const modules=resolve(process.argv[2]||join(root,'node_modules'));
const records={};
async function copy(source,dest){await mkdir(resolve(dest,'..'),{recursive:true});await copyFile(source,dest);records[relative(root,dest)]=createHash('sha256').update(await readFile(dest)).digest('hex');}
const assets=join(root,'assets/vendor');
for(const name of ['pdf.mjs','pdf.worker.mjs']) await copy(join(modules,'pdfjs-dist/legacy/build',name),join(assets,'pdfjs',name));
for(const dir of ['cmaps','standard_fonts','wasm']) for(const name of await readdir(join(modules,'pdfjs-dist',dir))) if(!name.startsWith('LICENSE')) await copy(join(modules,'pdfjs-dist',dir,name),join(assets,'pdfjs',dir,name));
await copy(join(modules,'pdfjs-dist/LICENSE'),join(assets,'pdfjs/LICENSE.txt'));
for(const name of ['tesseract.min.js','worker.min.js']) await copy(join(modules,'tesseract.js/dist',name),join(assets,'ocr',name));
for(const name of await readdir(join(modules,'tesseract.js-core'))) if(name.endsWith('.wasm.js')) await copy(join(modules,'tesseract.js-core',name),join(assets,'ocr/core',name));
for(const lang of ['tur','eng']) {
  await copy(join(modules,'@tesseract.js-data',lang,'4.0.0_best_int',lang+'.traineddata.gz'),join(assets,'ocr/lang',lang+'.traineddata.gz'));
  await copy(join(modules,'@tesseract.js-data',lang,'package.json'),join(assets,'ocr/lang',lang+'-package.json'));
  await copy(join(modules,'@tesseract.js-data',lang,'README.md'),join(assets,'ocr/lang',lang+'-README.txt'));
}
for(const [source,dest] of [['tesseract.js/LICENSE.md','ocr/LICENSE.txt'],['tesseract.js-core/LICENSE','ocr/core/LICENSE.txt'],['jspdf/dist/jspdf.umd.min.js','pdf/jspdf.umd.min.js'],['jspdf/LICENSE','pdf/LICENSE-jspdf.txt'],['jspdf-autotable/dist/jspdf.plugin.autotable.min.js','pdf/jspdf.plugin.autotable.min.js'],['jspdf-autotable/LICENSE.txt','pdf/LICENSE-autotable.txt'],['axe-core/axe.min.js','audit/axe.min.js'],['axe-core/LICENSE','audit/LICENSE.txt']]) await copy(join(modules,source),join(assets,dest));
const versions={};for(const name of ['pdfjs-dist','tesseract.js','tesseract.js-core','jspdf','jspdf-autotable','axe-core']) versions[name]=JSON.parse(await readFile(join(modules,name,'package.json'),'utf8')).version;
await writeFile(join(assets,'manifest.json'),JSON.stringify({versions,files:records},null,2)+'\n');
console.log(Object.keys(records).length+' local vendor assets prepared.');
