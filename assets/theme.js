// Kaydedilmiş tema tercihini (yoksa sistem tercihini) sayfa çizilmeden önce uygular.
try{var t=localStorage.getItem('verilex-theme');document.documentElement.dataset.theme=(t==='dark'||t==='light')?t:(matchMedia('(prefers-color-scheme: dark)').matches?'dark':'light');}catch(e){}
