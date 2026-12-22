const {renderReportPdf}=await import('./pdf-renderer.mjs?v='+encodeURIComponent(new URL(import.meta.url).searchParams.get('v')||'local'));
const button=document.getElementById('download-pdf');
if(button){
  const base=new URL('.',import.meta.url);
  async function script(path){await new Promise((resolve,reject)=>{const s=document.createElement('script');s.src=new URL(path,base).href;s.onload=resolve;s.onerror=()=>reject(new Error('PDF bileşeni yüklenemedi.'));document.head.append(s);});}
  const base64=buffer=>{const bytes=new Uint8Array(buffer);let text='';for(let i=0;i<bytes.length;i+=8192)text+=String.fromCharCode(...bytes.subarray(i,i+8192));return btoa(text);};
  button.addEventListener('click',async()=>{
    const feedback=document.getElementById('pdf-feedback');button.disabled=true;button.setAttribute('aria-busy','true');feedback.textContent='PDF raporu hazırlanıyor…';
    try{
      const dataResponse=await fetch(button.dataset.reportUrl,{headers:{Accept:'application/json'}});const data=await dataResponse.json();
      if(!dataResponse.ok)throw new Error(data.error||'Rapor yüklenemedi.');
      if(!window.jspdf) await script('vendor/pdf/jspdf.umd.min.js');
      if(!window.jspdf.jsPDF.API.autoTable) await script('vendor/pdf/jspdf.plugin.autotable.min.js');
      const fonts=await Promise.all(['regular','bold'].map(async weight=>{const r=await fetch(new URL(`fonts/manrope-pdf-${weight}.ttf`,base));if(!r.ok)throw new Error('PDF yazı tipi yüklenemedi.');return base64(await r.arrayBuffer());}));
      const doc=renderReportPdf(data,{regular:fonts[0],bold:fonts[1]},window.jspdf.jsPDF,(doc,options)=>doc.autoTable(options));
      doc.save(`verilex-rapor-${data.id||'misafir'}.pdf`);feedback.textContent='PDF raporu indirildi.';
    }catch(error){feedback.textContent=error.message||'PDF hazırlanamadı. Yazdır seçeneğini kullanabilirsiniz.';}
    finally{button.disabled=false;button.removeAttribute('aria-busy');}
  });
}
