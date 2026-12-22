document.addEventListener('DOMContentLoaded', () => {
  const errorSummary=document.querySelector('.alert.error');
  if(errorSummary){errorSummary.tabIndex=-1;errorSummary.focus();}
  const text = document.getElementById('doc-content');
  const count = document.getElementById('char-count');
  const meter = document.getElementById('char-meter');
  const stats = document.getElementById('doc-stats');
  const update = () => {
    if (!text || !count) return;
    const length = text.value.length;
    count.textContent = `${length.toLocaleString('tr-TR')} / 100.000`;
    if (meter) { meter.style.width = Math.min(100, length / 1000) + '%'; meter.className = length > 100000 ? 'over' : (length >= 100 ? 'ok' : ''); }
    if (stats) { const words = (text.value.trim().match(/\S+/g) || []).length; stats.textContent = words ? `${words.toLocaleString('tr-TR')} kelime · ~${Math.max(1, Math.round(words / 200))} dk okuma` : ''; }
  };
  text?.addEventListener('input', update); update();
  document.querySelectorAll('[data-sample]').forEach(button => button.addEventListener('click', () => {
    const sample = document.getElementById(`sample-${button.dataset.sample}`);
    text.value = sample.content.textContent.trim();
    document.getElementById('doc-title').value = sample.dataset.title;
    document.getElementById('doc-sector').value = sample.dataset.sector;
    update(); text.focus();
  }));
  document.querySelectorAll('form[data-confirm]').forEach(form => form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  }));
  document.querySelectorAll('[data-loading]').forEach(button => button.form.addEventListener('submit', () => {
    button.disabled = true; button.textContent = button.dataset.loading;
  }));
  document.getElementById('print-report')?.addEventListener('click', () => {
    const details = Array.from(document.querySelectorAll('details'));
    const states = details.map(d => d.open);
    details.forEach(d => d.open = true);
    window.addEventListener('afterprint', () => details.forEach((d,i) => d.open = states[i]), { once: true });
    window.print();
  });
  document.querySelectorAll('.password-toggle').forEach(button => button.addEventListener('click', () => {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    const show = input.type === 'password'; input.type = show ? 'text' : 'password';
    button.setAttribute('aria-pressed',String(show)); button.setAttribute('aria-label',show?'Parolayı gizle':'Parolayı göster');
  }));
  // ---- Üst gezinme (mobil menü) ----
  const menu = document.querySelector('.mobile-toggle');
  const nav = document.getElementById('sidebar');
  const mobile = window.matchMedia('(max-width:1100px)');
  const setMenu = (open, restore = true) => {
    const active = !!open && mobile.matches;
    document.body.classList.toggle('menu-open', active);
    menu?.setAttribute('aria-expanded', String(active));
    menu?.setAttribute('aria-label', active ? 'Menüyü kapat' : 'Menüyü aç');
    if (nav) nav.inert = mobile.matches && !active;
    if (!active && restore && mobile.matches) menu?.focus();
  };
  menu?.addEventListener('click', () => { setMenu(!document.body.classList.contains('menu-open')); if (document.body.classList.contains('menu-open')) nav?.querySelector('.sidebar-close')?.focus(); });
  document.querySelector('.sidebar-close')?.addEventListener('click', () => setMenu(false));
  document.querySelector('.menu-backdrop')?.addEventListener('click', () => setMenu(false));
  mobile.addEventListener('change', () => setMenu(false, false));
  setMenu(false, false);
  document.addEventListener('click', event => {
    if (document.body.classList.contains('menu-open') && !event.target.closest('#sidebar,.mobile-toggle')) setMenu(false, false);
    const userMenu = document.querySelector('.user-menu[open]');
    if (userMenu && !userMenu.contains(event.target)) userMenu.open = false;
  });
  document.addEventListener('keydown', event => {
    if (event.key !== 'Escape') return;
    if (document.body.classList.contains('menu-open')) { event.preventDefault(); setMenu(false); }
    const userMenu = document.querySelector('.user-menu[open]');
    if (userMenu) { userMenu.open = false; userMenu.querySelector('summary')?.focus(); }
  });

  // ---- Tema (açık / koyu) ----
  const themeButton = document.querySelector('.theme-toggle');
  const root = document.documentElement;
  const isDark = () => root.dataset.theme ? root.dataset.theme === 'dark' : window.matchMedia('(prefers-color-scheme:dark)').matches;
  const syncTheme = () => { themeButton?.setAttribute('aria-pressed', String(isDark())); themeButton?.setAttribute('aria-label', isDark() ? 'Açık temaya geç' : 'Koyu temaya geç'); };
  themeButton?.addEventListener('click', () => {
    const next = isDark() ? 'light' : 'dark';
    root.dataset.theme = next;
    try { localStorage.setItem('verilex-theme', next); } catch (e) { /* tercih saklanamazsa oturum boyunca geçerli */ }
    syncTheme();
  });
  syncTheme();

  // ---- Bildirim (toast) ----
  const toast = message => {
    let box = document.getElementById('toast');
    if (!box) { box = document.createElement('div'); box.id = 'toast'; box.className = 'toast'; box.setAttribute('role', 'status'); document.body.append(box); }
    box.textContent = message; box.classList.add('show');
    clearTimeout(box._t); box._t = setTimeout(() => box.classList.remove('show'), 2600);
  };

  // ---- Raporu özet olarak kopyala ----
  const copyButton = document.getElementById('copy-summary');
  copyButton?.addEventListener('click', async () => {
    const summary = copyButton.dataset.summary || '';
    try { await navigator.clipboard.writeText(summary); toast('Özet panoya kopyalandı.'); }
    catch (e) {
      const area = document.createElement('textarea'); area.value = summary; area.style.position = 'fixed'; area.style.opacity = '0';
      document.body.append(area); area.select();
      try { document.execCommand('copy'); toast('Özet panoya kopyalandı.'); } catch (err) { toast('Kopyalanamadı. Metni elle seçebilirsiniz.'); }
      area.remove();
    }
  });

  // ---- Sürükle-bırak ile belge yükleme ----
  const zone = document.getElementById('dropzone');
  const fileInput = document.getElementById('text-file');
  if (zone && fileInput) {
    let depth = 0;
    const hasFiles = event => Array.from(event.dataTransfer?.types || []).includes('Files');
    zone.addEventListener('dragenter', event => { if (!hasFiles(event)) return; event.preventDefault(); depth++; zone.classList.add('dragging'); });
    zone.addEventListener('dragover', event => { if (hasFiles(event)) event.preventDefault(); });
    zone.addEventListener('dragleave', () => { depth = Math.max(0, depth - 1); if (!depth) zone.classList.remove('dragging'); });
    zone.addEventListener('drop', event => {
      if (!hasFiles(event)) return;
      event.preventDefault(); depth = 0; zone.classList.remove('dragging');
      const file = event.dataTransfer.files[0]; if (!file) return;
      const transfer = new DataTransfer(); transfer.items.add(file); fileInput.files = transfer.files;
      fileInput.dispatchEvent(new Event('change', { bubbles: true }));
    });
  }

  // ---- Yükleme ayarları penceresi ----
  const settings = document.getElementById('import-settings');
  if (settings) {
    const form = settings.querySelector('form');
    const fields = document.getElementById('pdf-range-fields');
    const start = document.getElementById('pdf-start');
    const end = document.getElementById('pdf-end');
    const custom = document.getElementById('pdf-range-custom');
    const ocr = document.getElementById('force-ocr');
    const summary = document.getElementById('import-summary');
    const sync = () => {
      fields.hidden = !custom.checked;
      if (!custom.checked) { start.value = '1'; end.value = ''; }
      end.setCustomValidity(end.value && Number(end.value) < Number(start.value || 1) ? 'Son sayfa, ilk sayfadan küçük olamaz.' : '');
      const parts = [];
      if (custom.checked) parts.push(`sayfa ${start.value || 1}–${end.value || 'son'}`);
      if (ocr.checked) parts.push('hep OCR');
      summary.hidden = !parts.length;
      summary.textContent = parts.length ? `Sonraki yükleme: ${parts.join(' · ')}` : '';
    };
    form.addEventListener('input', sync);
    form.addEventListener('change', sync);
    document.getElementById('open-import-settings').addEventListener('click', () => settings.showModal());
    document.getElementById('reset-import-settings').addEventListener('click', () => { form.reset(); sync(); });
    settings.querySelector('[data-close-dialog]').addEventListener('click', () => settings.close());
    sync();
  }

  // ---- Anlık ön tarama (yaklaşık; asıl analiz sunucuda yapılır) ----
  const live = document.getElementById('live-list');
  if (live && text) {
    const rules = {
      identity: [/veri\s+sorumlu/, /anonim\s+şirket|limited\s+şirket|a\.?ş\.?|ltd|üniversite|belediye|dernek|kurum/],
      purpose: [/amaç|işlen/, /sipariş|teslimat|fatura|sözleşme|eğitim|müşteri|üyelik|ödeme|muhasebe|randevu|satış|pazarlama|destek|güvenlik|istihdam/],
      transfer: [/aktar|paylaş/, /kargo|tedarikçi|iş\s+orta|kamu|kurum|hizmet\s+sağlayıcı|alıcı/],
      collection: [/toplan|elde\s+edil/, /form|web\s+site|internet\s+site|elektronik|mobil|e-posta|çerez|kamera|çağrı|otomatik/],
      legal: [/hukuki\s+(?:sebep|sebeb|dayanak)|kanun|madde/, /sözleşme|hukuki\s+yükümlülük|meşru\s+menfaat|açık\s+rıza/],
      rights: [/11\.?\s*(?:inci\s+)?madde|haklar|hakkınız/, /düzeltil|silin|itiraz|bilgi\s+talep|zarar|işlenip/],
      contact: [/başvur/, /@|kep|posta\s+adres/],
      retention: [/sakla|muhafaza/, /süre|yıl|imha|sili|anonim/]
    };
    const items = Array.from(live.querySelectorAll('li'));
    const counter = document.getElementById('live-count');
    const names = { idle: 'Bekliyor', found: 'Görünüyor', partial: 'Kısmen', none: 'Görünmüyor' };
    let timer;
    const scan = () => {
      const value = text.value.toLocaleLowerCase('tr-TR');
      let hits = 0;
      items.forEach(item => {
        const group = rules[item.dataset.key]; let state = 'idle';
        if (value.trim().length >= 40 && group) {
          const matched = group.filter(rule => rule.test(value)).length;
          state = matched === group.length ? 'found' : (matched ? 'partial' : 'none');
        }
        if (state === 'found') hits++;
        item.dataset.state = state;
        item.querySelector('.live-state').textContent = names[state];
      });
      if (counter) counter.textContent = `${hits}/${items.length}`;
    };
    text.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(scan, 160); });
    document.querySelectorAll('[data-sample]').forEach(button => button.addEventListener('click', () => setTimeout(scan, 0)));
    scan();
  }

  // ---- Sayfa içi kaydırmada başlık gölgesi ----
  const header = document.getElementById('site-header');
  if (header) { const onScroll = () => header.classList.toggle('scrolled', window.scrollY > 6); window.addEventListener('scroll', onScroll, { passive: true }); onScroll(); }
});

// Keep sensitive document drafts in memory only. Warn before accidental navigation;
// never persist submitted texts in localStorage on a shared computer.
document.addEventListener('DOMContentLoaded', () => {
  const form = document.querySelector('[data-draft-guard]');
  if (!form) return;
  let dirty = false;
  const feedback = document.getElementById('draft-feedback');
  const mark = () => { dirty = true; if (feedback) feedback.textContent = 'Kaydedilmemiş metin var. Sayfadan ayrılırsanız taslak kaybolabilir.'; };
  form.addEventListener('input', mark);
  form.addEventListener('change', mark);
  form.querySelectorAll('[data-sample]').forEach(button => button.addEventListener('click', mark));
  form.addEventListener('submit', () => { dirty = false; });
  window.addEventListener('beforeunload', event => { if (dirty) { event.preventDefault(); event.returnValue = ''; } });
});

// Evidence navigation uses text nodes only: source documents are never interpreted as HTML.
(()=>{
 const source=document.getElementById('report-source-content');
 const details=document.getElementById('report-source');
 if(!source||!details)return;
 const original=source.textContent;
 const tools=document.getElementById('source-evidence-status');
 let returnButton=null;
 function normalized(text){
  let value='',starts=[],ends=[];
  for(let i=0;i<text.length;i++){
   const character=text[i];
   if(/\s/u.test(character)){
    if(value.endsWith(' ')){ends[ends.length-1]=i+1;continue;}
    value+=' ';
   }else value+=character;
   starts.push(i);ends.push(i+1);
  }
  return {value,starts,ends};
 }
 const haystack=normalized(original);
 document.querySelectorAll('.criterion-body blockquote').forEach(quote=>{
  const needle=normalized(quote.textContent).value.trim();
  if(!needle)return;
  const ranges=[];let offset=0,index;
  while((index=haystack.value.indexOf(needle,offset))!==-1){
   ranges.push([haystack.starts[index],haystack.ends[index+needle.length-1]]);offset=index+needle.length;
  }
  const button=document.createElement('button');button.type='button';button.className='evidence-source-link';
  button.textContent=ranges.length?'Kaynak metinde göster':'Kaynakta tam eşleşme bulunamadı';
  button.disabled=!ranges.length;
  button.setAttribute('aria-controls','report-source-content');
  quote.after(button);
  button.addEventListener('click',()=>{
   const fragment=document.createDocumentFragment();let cursor=0;
   ranges.forEach(([start,end])=>{
    fragment.append(document.createTextNode(original.slice(cursor,start)));
    const mark=document.createElement('mark');mark.className='source-evidence-mark';mark.textContent=original.slice(start,end);mark.tabIndex=-1;fragment.append(mark);cursor=end;
   });
   fragment.append(document.createTextNode(original.slice(cursor)));source.replaceChildren(fragment);
   returnButton=button;details.open=true;tools.hidden=false;
   const title=quote.closest('.criterion').querySelector('.criterion-title strong').textContent;
   tools.querySelector('p').textContent=title+' · Seçilen kanıt kaynak metinde vurgulandı.'+(ranges.length>1?' '+ranges.length+' tekrar bulundu.':'');
   const mark=source.querySelector('mark');mark.focus({preventScroll:true});mark.scrollIntoView({block:'center',behavior:matchMedia('(prefers-reduced-motion: reduce)').matches?'instant':'smooth'});
  });
 });
 document.getElementById('clear-source-evidence').addEventListener('click',()=>{
  source.textContent=original;tools.hidden=true;returnButton?.focus();
 });
})();

(()=>{
 const findings=document.getElementById('findings-panel'),source=document.getElementById('source-panel'),switcher=document.querySelector('.report-view-switch');
 if(!findings||!source||!switcher)return;
 const mobile=matchMedia('(max-width:1000px)');let current='findings';
 function show(name){current=name;findings.hidden=mobile.matches&&name!=='findings';source.hidden=mobile.matches&&name!=='source';switcher.hidden=!mobile.matches;switcher.querySelectorAll('button').forEach(button=>button.setAttribute('aria-pressed',String(button.dataset.reportPane===name)));}
 switcher.querySelectorAll('button').forEach(button=>button.addEventListener('click',()=>show(button.dataset.reportPane)));
 // Run before evidence handlers so the destination is visible when focus moves.
 document.addEventListener('click',event=>{const link=event.target.closest('a[href^="#"],.evidence-source-link');if(!link)return;const href=link.getAttribute('href');if(link.classList.contains('evidence-source-link')||href==='#report-source')show('source');else if(href?.startsWith('#criterion-')||href==='#findings-panel'){show('findings');if(href.startsWith('#criterion-')){const criterion=document.getElementById(href.slice(1));if(criterion)criterion.open=true;}}},true);
 document.getElementById('clear-source-evidence').addEventListener('click',()=>show('findings'),true);
 mobile.addEventListener('change',()=>show(current));show(current);
})();

// Kaydırınca beliren bölümler (JS yoksa içerik zaten görünür kalır)
(()=>{
 if(!('IntersectionObserver' in window)||matchMedia('(prefers-reduced-motion: reduce)').matches)return;
 document.querySelectorAll('.dashboard>*,.workbench>*,.account-grid>*').forEach(el=>el.classList.add('reveal'));
 const items=[...document.querySelectorAll('.reveal')];if(!items.length)return;
 document.documentElement.classList.add('reveal-ready');
 const io=new IntersectionObserver(entries=>entries.forEach(entry=>{
  if(!entry.isIntersecting)return;
  const el=entry.target,siblings=[...el.parentElement.children].filter(c=>c.classList.contains('reveal'));
  el.style.transitionDelay=Math.min(siblings.indexOf(el),5)*70+'ms';
  el.classList.add('in');io.unobserve(el);
 }),{threshold:.12,rootMargin:'0px 0px -6% 0px'});
 items.forEach(el=>io.observe(el));
})();
