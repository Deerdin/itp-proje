const form=document.querySelector('.analysis-form');
if(form) {
  const fileInput=document.getElementById('text-file');
  const choose=document.getElementById('choose-document');
  const urlInput=document.getElementById('url-import-input');
  const fetchUrlButton=document.getElementById('fetch-url-button');
  const feedback=document.getElementById('file-feedback');
  const cancel=document.getElementById('cancel-import');
  const preview=document.getElementById('import-preview');
  const previewText=document.getElementById('import-preview-text');
  let job=null;let pending=null;let returnFocus='choose-document';
  const say=(message,error=false)=>{feedback.setAttribute('role',error?'alert':'status');feedback.textContent=message;};
  const progress=document.querySelector('.import-progress');
  function step(name){progress.hidden=false;progress.querySelectorAll('li').forEach(item=>{if(item.dataset.importStep===name)item.setAttribute('aria-current','step');else item.removeAttribute('aria-current');});}
  const assets=path=>new URL(path,import.meta.url).href;
  function setBusy(busy) {
    choose.disabled=busy;if(fetchUrlButton)fetchUrlButton.disabled=busy;if(urlInput)urlInput.disabled=busy;cancel.hidden=!busy;form.setAttribute('aria-busy',String(busy));
    form.querySelector('button[data-loading]').disabled=busy;
  }
  const cancellation=()=>new Error('İşlem iptal edildi. Metniniz değiştirilmedi.');
  function check(current){if(current.cancelled) throw cancellation();}
  async function stop(current){
    current.cancelled=true;current.abort?.abort();current.rejectCancel?.(cancellation());
    await Promise.allSettled([()=>current.task?.destroy(),()=>current.worker?.terminate()].map(fn=>Promise.resolve().then(fn)));
  }
  async function loadOcr(current) {
    check(current);if(current.worker) return current.worker;
    if(!window.Tesseract) await new Promise((resolve,reject)=>{
      const script=document.createElement('script');script.src=assets('vendor/ocr/tesseract.min.js');script.onload=resolve;script.onerror=()=>reject(new Error('OCR bileşeni yüklenemedi.'));document.head.append(script);
    });
    check(current);
    let previous=-1;
    current.worker=await window.Tesseract.createWorker('tur+eng',1,{
      workerPath:assets('vendor/ocr/worker.min.js'),corePath:assets('vendor/ocr/core'),langPath:assets('vendor/ocr/lang'),
      workerBlobURL:false,cacheMethod:'none',logger:message=>{
        const percent=Math.round((message.progress||0)*100);
        if(percent!==previous && !current.cancelled){previous=percent;say(`${current.label} · Metin okunuyor %${percent}`);}
      },errorHandler:()=>{}
    });
    if(current.cancelled){await current.worker.terminate();throw cancellation();}return current.worker;
  }
  async function recognize(current,source) {
    const worker=await loadOcr(current);const result=await worker.recognize(source,{}, {text:true});check(current);
    if(result.data.confidence<70) current.warnings.push('Bazı satırların OCR güveni düşük. Özellikle rakamları ve Türkçe karakterleri kontrol edin.');
    return result.data.text;
  }
  async function readPdf(file,current) {
    const pdfjs=await import('./vendor/pdfjs/pdf.mjs');check(current);
    pdfjs.GlobalWorkerOptions.workerSrc=assets('vendor/pdfjs/pdf.worker.mjs');
    current.task=pdfjs.getDocument({data:new Uint8Array(await file.arrayBuffer()),isEvalSupported:false,enableXfa:false,
      cMapUrl:assets('vendor/pdfjs/cmaps/'),cMapPacked:true,standardFontDataUrl:assets('vendor/pdfjs/standard_fonts/'),wasmUrl:assets('vendor/pdfjs/wasm/'),
      disableFontFace:true,maxImageSize:12000000,canvasMaxAreaInBytes:16000000,stopAtErrors:true});
    const pdf=await current.task.promise;check(current);
    const start=Number(document.getElementById('pdf-start').value||1);
    const end=Number(document.getElementById('pdf-end').value||pdf.numPages);
    if(!Number.isInteger(start)||!Number.isInteger(end)||start<1||end<start||end>pdf.numPages) throw new Error(`PDF ${pdf.numPages} sayfa. Geçerli bir sayfa aralığı seçin.`);
    if(end-start+1>10) throw new Error(`PDF ${pdf.numPages} sayfa. “Yükleme ayarları”ndan en fazla 10 sayfalık bir aralık seçin.`);
    const texts=[];let usedOcr=false;
    for(let number=start;number<=end;number++) {
      check(current);current.label=`Sayfa ${number}/${pdf.numPages}`;say(`${current.label} · Metin çıkarılıyor…`);
      const page=await pdf.getPage(number);const data=await page.getTextContent();check(current);
      let text='';let previousY=null;
      for(const item of data.items) if('str' in item) {
        const y=item.transform?.[5];if(previousY!==null && y!==undefined && Math.abs(y-previousY)>5 && !text.endsWith('\n')) text+='\n';
        text+=item.str+(item.hasEOL?'\n':' ');previousY=y;
      }
      if(document.getElementById('force-ocr').checked || text.replace(/\s/g,'').length<40) {
        usedOcr=true;const base=page.getViewport({scale:1});const scale=Math.min(2.2,Math.sqrt(4000000/(base.width*base.height)));
        const viewport=page.getViewport({scale});const canvas=document.createElement('canvas');canvas.width=Math.ceil(viewport.width);canvas.height=Math.ceil(viewport.height);
        try {await page.render({canvas,viewport}).promise;check(current);text=await recognize(current,canvas);} finally {canvas.width=0;canvas.height=0;}
      }
      if(text.trim().length<10) current.warnings.push(`Sayfa ${number} boş veya okunamadı. Bu sayfayı özgün belgeden kontrol edin.`);
      texts.push(text.trim());page.cleanup();
      if([...texts.join('\n\n')].length>100000) throw new Error('Çıkarılan metin 100.000 karakteri aşıyor. Daha küçük bir sayfa aralığı seçin.');
    }
    current.warnings.push(`PDF: ${pdf.numPages} sayfa; ${start}-${end} aralığı alındı.`);
    if(usedOcr) current.warnings.push('OCR ile çıkarılan metni analizden önce kontrol edin. Okuma sırası ve karakterler belgeden farklı olabilir.');
    return {title:file.name.replace(/\.pdf$/i,''),content:texts.join('\n\n'),warnings:current.warnings};
  }
  choose.addEventListener('click',()=>fileInput.click());
  cancel.addEventListener('click',()=>{if(job){say('İşlem iptal ediliyor…');void stop(job);}});
  if(urlInput && fetchUrlButton) {
    urlInput.addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();fetchUrlButton.click();}});
    fetchUrlButton.addEventListener('click',async()=>{
      const rawUrl=urlInput.value.trim();
      if(!rawUrl){say('Önce bir web adresi (URL) girin.',true);urlInput.focus();return;}
      const current={cancelled:false,warnings:[],label:'Web adresi',task:null,worker:null};job=current;step('reading');setBusy(true);say('Web sayfasından metin çekiliyor…');
      current.cancelPromise=new Promise((_,reject)=>{current.rejectCancel=reject;});
      const timeout=setTimeout(()=>{current.timedOut=true;void stop(current);},25000);
      try {
        const result=await Promise.race([current.cancelPromise,(async()=>{
          current.abort=new AbortController();const body=new FormData();body.append('url',rawUrl);
          const res=await fetch('import.php',{method:'POST',body,headers:{'X-CSRF-Token':form.querySelector('[name=csrf]').value},signal:current.abort.signal});
          let data;try{data=await res.json();}catch{throw new Error('Web sayfası yanıtı alınamadı. Sayfayı yenileyip tekrar deneyin.');}
          if(!res.ok) throw new Error(data.error||'Web sayfasından metin çekilemedi.');
          return data;
        })()]);
        check(current);if(!result.content.trim()) throw new Error('Sayfadan okunabilir metin bulunamadı.');
        step('preview');pending=result;previewText.value=result.content.trim();
        document.getElementById('import-preview-note').textContent=[...new Set(result.warnings||[])].join(' ');
        document.getElementById('import-replace-note').hidden=!document.getElementById('doc-content').value.trim();
        returnFocus='fetch-url-button';preview.showModal();previewText.focus();previewText.setSelectionRange(0,0);previewText.scrollTop=0;say('Web sayfası metni hazır. Önizlemeyi kontrol edip metin alanına aktarın.');
      } catch(error) {
        progress.hidden=true;say(current.timedOut?'Web sayfasına erişim zaman aşımına uğradı.':current.cancelled?cancellation().message:(error.message||'Web sayfasından metin çekilemedi.'),!current.cancelled);
      } finally {
        clearTimeout(timeout);current.rejectCancel=null;await stop(current);current.abort?.abort();job=null;setBusy(false);
      }
    });
  }
  fileInput.addEventListener('change',async()=>{
    const file=fileInput.files[0];if(!file) return;
    if(file.size>5242880){say('En fazla 5 MB boyutunda bir belge seçin.',true);fileInput.value='';return;}
    const current={cancelled:false,warnings:[],label:'Belge',task:null,worker:null};job=current;step('reading');setBusy(true);say('Belge açılıyor…');
    current.cancelPromise=new Promise((_,reject)=>{current.rejectCancel=reject;});
    const timeout=setTimeout(()=>{current.timedOut=true;void stop(current);},180000);
    try {
      const result=await Promise.race([current.cancelPromise,(async()=>{
      let result;
      if(/\.pdf$/i.test(file.name)) result=await readPdf(file,current);
      else if(/\.(?:png|jpe?g)$/i.test(file.name)) {
        current.label='Görsel';const bitmap=await createImageBitmap(file);check(current);
        if(bitmap.width*bitmap.height>12000000){bitmap.close();throw new Error('Görsel en fazla 12 megapiksel olabilir.');}
        bitmap.close();result={title:file.name.replace(/\.[^.]+$/,''),content:await recognize(current,file),warnings:current.warnings.concat('Görsel OCR ile okundu. Metni analizden önce kontrol edin.')};
      } else if(/\.(?:docx|txt)$/i.test(file.name)) {
        current.abort=new AbortController();const body=new FormData();body.append('document',file);
        const res=await fetch('import.php',{method:'POST',body,headers:{'X-CSRF-Token':form.querySelector('[name=csrf]').value},signal:current.abort.signal});
        let data;try{data=await res.json();}catch{throw new Error(res.status===413?'Dosya sunucunun yükleme sınırını aşıyor. Daha küçük bir dosya seçin.':'Belge okuma yanıtı alınamadı. Sayfayı yenileyip tekrar deneyin.');}if(!res.ok) throw new Error(data.error||'Belge okunamadı.');result=data;
      } else throw new Error('PDF, Word (.docx), TXT, PNG veya JPEG dosyası seçin.');
      return result;
      })()]);
      check(current);if(!result.content.trim()) throw new Error('Belgede okunabilir metin bulunamadı.');
      if([...result.content].length>100000) throw new Error('Çıkarılan metin 100.000 karakteri aşıyor.');
      step('preview');pending=result;previewText.value=result.content.trim();
      document.getElementById('import-preview-note').textContent=[...new Set(result.warnings||[])].join(' ');
      document.getElementById('import-replace-note').hidden=!document.getElementById('doc-content').value.trim();
      returnFocus='choose-document';preview.showModal();previewText.focus();previewText.setSelectionRange(0,0);previewText.scrollTop=0;say('Metin hazır. Önizlemeyi kontrol edip metin alanına aktarın.');
    } catch(error) {
      const known={PasswordException:'Şifreli PDF desteklenmiyor. Şifresiz bir kopya seçin.',InvalidPDFException:'PDF dosyası bozuk veya desteklenmiyor.'};
      progress.hidden=true;say(current.timedOut?'Belgenin okunması çok uzun sürdü. Daha az sayfa seçip tekrar deneyin.':current.cancelled?cancellation().message:known[error.name]||(/[çğıöşüÇĞİÖŞÜ]/.test(error.message||'')?error.message:'Belge okunamadı. Farklı bir dosya seçin veya metni yapıştırın.'),!current.cancelled);
    } finally {
      clearTimeout(timeout);current.rejectCancel=null;await stop(current);current.abort?.abort();job=null;setBusy(false);fileInput.value='';
    }
  });
  document.getElementById('apply-import').addEventListener('click',()=>{
    const content=previewText.value.trim();if([...content].length>100000){document.getElementById('import-preview-note').textContent='Metin 100.000 karakteri aşmamalıdır.';return;}
    if(!content){document.getElementById('import-preview-note').textContent='Aktarılacak metin boş olamaz.';return;}
    const target=document.getElementById('doc-content');target.value=content;
    if(!document.getElementById('doc-title').value.trim()) document.getElementById('doc-title').value=pending.title.slice(0,150);
    step('ready');target.dispatchEvent(new Event('input',{bubbles:true}));returnFocus='doc-content';preview.close();say('Belge metin alanına aktarıldı. Analizden önce son kez kontrol edin.');target.focus();
  });
  document.getElementById('discard-import').addEventListener('click',()=>{progress.hidden=true;preview.close();});
  preview.addEventListener('close',()=>{if(returnFocus!=='doc-content')progress.hidden=true;pending=null;previewText.value='';document.getElementById(returnFocus)?.focus();returnFocus='choose-document';});
  window.addEventListener('pagehide',()=>{if(job){job.abort?.abort();void stop(job);}});
}
