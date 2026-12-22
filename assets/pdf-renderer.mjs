/** Pure PDF layout shared by the browser download and fixture verification. */
export function renderReportPdf(data,resources,jsPDF,autoTable) {
  const doc=new jsPDF({unit:'mm',format:'a4',compress:true,putOnlyUsedFonts:true});
  doc.addFileToVFS('ManropeRegular.ttf',resources.regular);doc.addFont('ManropeRegular.ttf','Manrope','normal');
  doc.addFileToVFS('ManropeBold.ttf',resources.bold);doc.addFont('ManropeBold.ttf','Manrope','bold');
  doc.setFont('Manrope','normal');doc.setLanguage('tr-TR');doc.setProperties({title:data.title+' - VeriLex analiz raporu',author:'VeriLex',subject:'Aydınlatma metni incelemesi',creator:'VeriLex'});
  const left=18,width=174,bottom=274;let y=38;
  const clean=value=>String(value??'').replace(/[\u0000-\u0008\u000B\u000C\u000E-\u001F]/g,'').replace(/\t/g,'    ');
  const shortDate=value=>new Intl.DateTimeFormat('tr-TR',{year:'numeric',month:'2-digit',day:'2-digit',hour:'2-digit',minute:'2-digit'}).format(new Date(value));
  const serial=data.guest?'VLX-MİSAFİR':`VLX-${new Date(data.created_at).getFullYear()}-${String(data.id??0).padStart(6,'0')}`;
  function header() {
    doc.setFillColor(15,57,64);doc.roundedRect(left,11,9,11,1.5,1.5,'F');doc.setFont('Manrope','bold');doc.setFontSize(13);doc.setTextColor(227,184,98);doc.text('V',left+4.5,19,{align:'center'});
    doc.setTextColor(19,38,43);doc.setFontSize(16);doc.text('VeriLex',left+12,19);
    doc.setFont('Manrope','normal');doc.setFontSize(8);doc.setTextColor(86,107,103);doc.text('Aydınlatma metni incelemesi',192,15.5,{align:'right'});doc.text('Rapor No '+serial,192,20.5,{align:'right'});
    doc.setDrawColor(15,57,64);doc.setLineWidth(0.6);doc.line(left,26,192,26);doc.setDrawColor(210,162,70);doc.setLineWidth(0.2);doc.line(left,27.2,192,27.2);
  }
  header();
  function ensure(height=12){if(y+height>bottom){doc.addPage();header();y=38;}}
  function paragraph(text,{size=9.5,bold=false,color=[44,66,71],indent=0,gap=4}={}){
    doc.setFont('Manrope',bold?'bold':'normal');doc.setFontSize(size);doc.setTextColor(...color);
    const lines=doc.splitTextToSize(clean(text),width-indent);const lineHeight=size*0.3528*1.55;
    for(const line of lines){ensure(lineHeight);doc.setFont('Manrope',bold?'bold':'normal');doc.setFontSize(size);doc.setTextColor(...color);doc.text(line,left+indent,y);y+=lineHeight;}y+=gap;
  }
  function heading(text){ensure(18);y+=3;paragraph(text,{size:12,bold:true,color:[15,57,64],gap:3});}
  paragraph(data.title,{size:18,bold:true,color:[19,38,43],gap:3});
  paragraph(`${data.sector} · ${shortDate(data.created_at)}${data.version?' · Belge sürümü '+data.version.version_no:''}${data.guest?' · Misafir raporu':''}`,{size:8.5});
  const criteria=Object.values(data.analysis.criteria);const found=criteria.filter(c=>c.status==='found').length;const missing=criteria.filter(c=>c.status==='missing').length;
  autoTable(doc,{startY:y,margin:{left,right:18,top:36,bottom:25},styles:{font:'Manrope',fontSize:9,cellPadding:4,overflow:'linebreak',textColor:[19,38,43],lineColor:[213,223,219],lineWidth:0.2},headStyles:{fillColor:[15,57,64],fontStyle:'bold',textColor:[255,255,255]},head:[['Örüntü kapsam skoru','Bulgu var','Kısmi bulgu','Bulgu yok']],body:[[data.analysis.score+'/100',String(found),String(8-found-missing),String(missing)]],didDrawPage:()=>{if(doc.getNumberOfPages()>1) header();}});
  y=doc.lastAutoTable.finalY+8;
  paragraph(data.analysis.notice,{size:8.5,color:[122,86,12]});
  paragraph('Skor, altı çekirdek kriterde örüntü kapsamını gösterir. Hukuki uyumluluk puanı değildir. İki tamamlayıcı kontrol skora dahil değildir.',{size:8.5});
  if(data.analysis.warnings?.length){heading('İncelenmesi önerilen ifadeler');for(const warning of data.analysis.warnings) paragraph('- '+warning,{size:9});}
  const tasks=criteria.filter(c=>c.status!=='found').sort((a,b)=>((a.weight===0?2:a.status==='missing'?0:1)-(b.weight===0?2:b.status==='missing'?0:1))||b.weight-a.weight);
  if(tasks.length){heading('Öncelikli düzenlemeler');tasks.forEach((c,i)=>paragraph(`${i+1}. ${c.title}: ${c.advice}`,{size:9}));}
  heading('Kriter bazlı bulgular');
  const statuses={found:'Bulgu var',partial:'Kısmi bulgu',missing:'Bulgu yok'};
  for(const [key,c] of Object.entries(data.analysis.criteria)){
    ensure(28);paragraph(`${c.title} - ${statuses[c.status]}`,{size:10.5,bold:true,color:{found:[27,117,71],partial:[154,83,6],missing:[176,33,58]}[c.status],gap:2});paragraph(`${c.basis} · ${c.kind}`,{size:8,color:[82,98,120],gap:3});
    if(c.evidence?.length){for(const quote of c.evidence) paragraph('Metin kanıtı: '+([...quote].length>2000?[...quote].slice(0,2000).join('')+' […] (kanıt kısaltıldı; tam metin raporun sonunda)':quote),{size:9,indent:3});}
    else paragraph('Bu yöntemle eşleşen metin kanıtı bulunamadı.',{size:9});
    for(const issue of c.issues||[]) paragraph('İnceleme notu: '+issue,{size:8.5});
    paragraph('Öneri: '+c.advice,{size:9});
    if(c.checks?.length) for(const check of c.checks) paragraph((check.found?'[Var] ':'[İncelenmeli] ')+check.title,{size:8.5});
    ensure(5);doc.setDrawColor(213,223,219);doc.line(left,y,192,y);y+=6;
  }
  heading('Uzman değerlendirmeleri');
  if(!data.reviews.length) paragraph('Bu rapora uzman değerlendirmesi eklenmemiş.');
  else for(const review of data.reviews){
    ensure(22);paragraph(`${data.analysis.criteria[review.criterion]?.title||review.criterion} - ${{sufficient:'Yeterli',insufficient:'Yetersiz',uncertain:'Belirsiz'}[review.verdict]}`,{bold:true});
    paragraph(review.note);paragraph(`${review.expert} · ${shortDate(review.updated_at)}`,{size:8});
  }
  if(data.reviews.length===100) paragraph('Uzman değerlendirmelerinin en son 100 kaydı gösterilmiştir.',{size:8});
  heading('İncelenen metin');paragraph(data.content,{size:9});
  const total=doc.getNumberOfPages();
  for(let page=1;page<=total;page++){
    doc.setPage(page);doc.setDrawColor(213,223,219);doc.line(left,281,192,281);doc.setFont('Manrope','normal');doc.setFontSize(7.5);doc.setTextColor(82,98,120);
    doc.text('VeriLex · Otomatik kapsam taraması; uzman incelemesi gerekir.',left,287);doc.text(`${page} / ${total}`,192,287,{align:'right'});
  }
  return doc;
}
