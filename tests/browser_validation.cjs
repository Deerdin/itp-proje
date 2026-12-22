const {chromium}=require(process.env.VERILEX_PLAYWRIGHT_MODULE||'playwright');
const fs=require('node:fs/promises');const assert=require('node:assert/strict');
const path=require('node:path');const os=require('node:os');
const BASE=(process.env.VERILEX_BROWSER_BASE||'http://127.0.0.1:8091').replace(/\/$/,'');
if(!['127.0.0.1','localhost','[::1]'].includes(new URL(BASE).hostname))throw new Error('Only isolated localhost test servers are allowed.');
const OUT=process.env.VERILEX_BROWSER_OUTPUT||path.join(os.tmpdir(),'verilex-browser-'+Date.now());const FIX=process.env.VERILEX_BROWSER_FIXTURES||path.join(OUT,'fixtures');
let checks=0;const errors=[],external=[],screens=[];
const pass=(v,label)=>{assert.ok(v,label);console.log('PASS:',label);checks++;};
(async()=>{
 await fs.mkdir(OUT,{recursive:true});
 const executablePath=process.env.VERILEX_BROWSER_EXECUTABLE;
 const browser=await chromium.launch({...(executablePath?{executablePath}:{}),headless:true,chromiumSandbox:!process.env.CI});
 const ctx=await browser.newContext({viewport:{width:1440,height:1000},acceptDownloads:true});
 await ctx.route('**/*',route=>{const url=new URL(route.request().url());if(['http:','https:'].includes(url.protocol)&&url.origin!==BASE){external.push(url.origin);return route.abort();}return route.continue();});
 ctx.setDefaultTimeout(20000);const page=await ctx.newPage();page.on('pageerror',e=>errors.push(e.message));page.on('console',m=>{if(m.type()==='error')errors.push(m.text());});
 async function shot(name){const path=OUT+'/'+name+'.png';await page.screenshot({path,fullPage:false});screens.push(path);}
 async function choose(name){console.log('SELECTING:',name);const wait=page.waitForEvent('filechooser',{timeout:10000});await page.getByRole('button',{name:'Belge yükle',exact:true}).click();await (await wait).setFiles(FIX+'/'+name);}
 async function ready(){await page.waitForFunction(()=>document.querySelector('#import-preview').open||document.querySelector('#file-feedback').getAttribute('role')==='alert',{},{timeout:120000});assert.ok(await page.locator('#import-preview').isVisible(),await page.locator('#file-feedback').innerText());await page.getByRole('button',{name:'Belge yükle',exact:true}).waitFor({state:'visible'});}
 try {
  const response=await page.goto(BASE);if(response.headers()['x-verilex-test-environment']!=='isolated')throw new Error('Refusing to modify a non-test application. Set KVKK_TEST_DB on a disposable server.');await page.locator('#doc-content').fill('Var olan taslak metni.');
  await choose('ornek-belge.docx');await ready();
  pass((await page.locator('#import-preview-text').inputValue()).includes('sipariş'),'Gerçek dosya seçiciden DOCX önizlemesi');
  pass(await page.locator('#import-replace-note').isVisible(),'Taslak değiştirme bilgisi görünür');await shot('docx-preview');
  await page.getByRole('button',{name:'Vazgeç',exact:true}).click();pass(await page.locator('#doc-content').inputValue()==='Var olan taslak metni.','Vazgeç taslağı korur');
  await choose('metinli-belge.pdf');await ready();
  pass((await page.locator('#import-preview-text').inputValue()).includes('Şirketidir'),'PDF metin katmanı Türkçe okunur');await shot('pdf-preview');
  await page.locator('#import-preview-text').fill((await page.locator('#import-preview-text').inputValue())+' Önizlemede düzenlendi.');
  await page.getByRole('button',{name:'Metne aktar',exact:true}).click();pass((await page.locator('#doc-content').inputValue()).includes('Önizlemede düzenlendi.'),'Önizleme düzenlemesi metne aktarılır');
  await page.waitForFunction(()=>document.activeElement?.id==='doc-content');pass(true,'Aktarım sonrası klavye odağı metne döner');
  await choose('taranmis-belge.pdf');await ready();
  const ocr=await page.locator('#import-preview-text').inputValue();pass(ocr.includes('sipariş')&&ocr.includes('teslimat'),'Tarayıcıda taranmış PDF OCR Türkçe metni çıkarır');
  pass((await page.locator('#import-preview-note').innerText()).includes('OCR'),'OCR kapsam notu görünür');await shot('ocr-preview');
  await page.getByRole('button',{name:'Metne aktar',exact:true}).click();
  await page.waitForFunction(()=>document.activeElement?.id==='doc-content');pass(true,'OCR aktarımından sonra metin doğrudan düzenlenebilir');
  await page.locator('#doc-title').fill('Tarayıcı doğrulama raporu');await page.getByRole('button',{name:'Metni analiz et',exact:true}).click();await page.waitForURL('**guest=1');
  pass((await page.getByText('Analiziniz hazır.',{exact:true}).count())===1,'Dosya okuma misafir analiz hakkını tüketmez');
  await page.locator('.report-download-menu summary').click();
  const downloadWait=page.waitForEvent('download',{timeout:30000});await page.getByRole('button',{name:'PDF indir',exact:true}).click();const download=await downloadWait;
  await download.saveAs(OUT+'/browser-report.pdf');const bytes=await fs.readFile(OUT+'/browser-report.pdf');pass(bytes.subarray(0,5).toString()==='%PDF-','PDF düğmesi gerçek PDF dosyası indirir');
  await shot('download-desktop');
  if(!await page.locator('.report-download-menu').evaluate(el=>el.open)) await page.locator('.report-download-menu summary').click();
  const jsonWait=page.waitForEvent('download');await page.getByRole('link',{name:'JSON indir',exact:true}).click();await (await jsonWait).saveAs(OUT+'/browser-report.json');pass(JSON.parse(await fs.readFile(OUT+'/browser-report.json','utf8')).analysis.criteria.identity!==undefined,'JSON dosyası tarayıcıdan indirilir');
  await page.goto(BASE);pass((await page.locator('body').innerText()).includes('Giriş yaparak devam et'),'İlk analiz sonrası ikinci analiz giriş gerektirir');
  await page.setViewportSize({width:390,height:844});await page.reload();
  pass(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'Mobil analiz ekranında yatay taşma yok');
  await page.getByRole('button',{name:'Menüyü aç',exact:true}).click();pass(await page.locator('#sidebar').getAttribute('aria-modal')==='true','Mobil menü erişilebilir diyalog olur');
  await page.keyboard.press('Escape');pass(await page.locator('.mobile-toggle').getAttribute('aria-expanded')==='false','Escape mobil menüyü kapatır');
  await choose('ornek-belge.txt');await ready();pass((await page.locator('#import-preview-text').inputValue()).includes('Şeffaflık')|| (await page.locator('#import-preview-text').inputValue()).includes('sipariş'),'Mobil TXT önizlemesi çalışır');
  pass(await page.evaluate(()=>document.querySelector('#import-preview').getBoundingClientRect().right<=innerWidth),'Mobil önizleme ekrana sığar');await shot('mobile-preview');
  await page.keyboard.press('Escape');pass(await page.locator('#import-preview').isVisible()===false,'Escape önizlemeyi kapatır');
  await page.goto(BASE+'/index.php?page=auth');await page.locator('[name=email]').fill('kullanici@kvkk.test');await page.locator('[name=password]').fill('KvkkDemo!2026');await page.getByRole('button',{name:'Giriş yap',exact:true}).click();await page.waitForURL('**page=analyze');
  await page.goto(BASE+'/index.php?page=report&id=1');await page.getByRole('link',{name:'Yeni sürüm oluştur',exact:true}).click();pass(await page.locator('[name=parent_id]').inputValue()==='1','Yeni sürüm formu eski rapora bağlıdır');
  await page.locator('#doc-content').fill((await page.locator('#doc-content').inputValue())+' Metin tarayıcı testi için güncellendi.');await page.getByRole('button',{name:'Metni analiz et',exact:true}).click();await page.waitForURL('**page=report&id=*');
  pass((await page.locator('.version-panel').innerText()).includes('Sürüm 2'),'Yeni sürüm tarayıcıda kaydedilir');
  if(!await page.locator('.report-download-menu').evaluate(el=>el.open)) await page.locator('.report-download-menu summary').click();
  const mobileDownload=page.waitForEvent('download');await page.getByRole('button',{name:'PDF indir',exact:true}).click();await (await mobileDownload).saveAs(OUT+'/mobile-report.pdf');pass((await fs.readFile(OUT+'/mobile-report.pdf')).subarray(0,5).toString()==='%PDF-','Mobil görünümde PDF indirme çalışır');await shot('mobile-report');
  pass(external.length===0,'Belge/OCR/PDF işlemleri üçüncü tarafa istek yapmaz');pass(errors.length===0,'Tarayıcıda JavaScript veya güvenlik ilkesi hatası yok');
 }catch(e){await shot('failure');console.error('BROWSER ERRORS:',errors);console.error('FEEDBACK:',await page.locator('#file-feedback').innerText().catch(()=>''));throw e;}finally{await fs.writeFile(OUT+'/results.json',JSON.stringify({checks,errors,external,screens},null,2));await browser.close();}
 console.log(checks+' real-browser checks passed.');
})().catch(e=>{console.error(e.stack);process.exit(1)});
