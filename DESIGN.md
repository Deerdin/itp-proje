---
name: VeriLex
description: Güvenlik baskısı — tapu ve noter belgeleri gibi seri numaralı, mühürlü, izlenebilir rapor; petrol güvenlik mürekkebi, gilyoş desen, mühür altını.
colors:
  ground: "#edf1ee"
  sheet: "#ffffff"
  sheet-2: "#f5f8f6"
  sheet-3: "#e8eeeb"
  ink: "#13262b"
  ink-2: "#2c4247"
  muted: "#566b67"
  rule: "#d5dfdb"
  rule-strong: "#b4c4bf"
  petrol: "#0f3940"
  petrol-2: "#164a52"
  petrol-3: "#1d5a63"
  on-petrol: "#e4efec"
  on-petrol-muted: "#a3c0ba"
  gold: "#d2a246"
  gold-2: "#e3b862"
  gold-ink: "#7a560c"
  on-gold: "#1d1608"
  link: "#0c6170"
  focus: "#1f8796"
  found: "#1b7547"
  found-bg: "#e2f1e8"
  found-line: "#a9d6bc"
  partial: "#9a5306"
  partial-bg: "#fbeedc"
  partial-line: "#ecc48f"
  missing: "#b0213a"
  missing-bg: "#fae5e8"
  missing-line: "#eeb0ba"
  mark: "#ffe7a3"
typography:
  seal:
    fontFamily: "Manrope, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: "44px"
    fontWeight: 800
    lineHeight: 1
    letterSpacing: "-0.04em"
    fontFeature: "\"tnum\" 1"
  headline:
    fontFamily: "Manrope, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: "30px"
    fontWeight: 750
    lineHeight: 1.2
    letterSpacing: "-0.025em"
  title:
    fontFamily: "Manrope, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: "19px"
    fontWeight: 700
    lineHeight: 1.35
    letterSpacing: "-0.012em"
  body:
    fontFamily: "Manrope, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: "15px"
    fontWeight: 400
    lineHeight: 1.6
  label:
    fontFamily: "Manrope, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: "13px"
    fontWeight: 650
    lineHeight: 1.35
  serial:
    fontFamily: "Manrope, -apple-system, BlinkMacSystemFont, Segoe UI, sans-serif"
    fontSize: "12.5px"
    fontWeight: 700
    lineHeight: 1.6
    letterSpacing: "0.08em"
    fontFeature: "\"tnum\" 1"
rounded:
  xs: "4px"
  sm: "6px"
  md: "10px"
  pill: "999px"
spacing:
  xs: "6px"
  sm: "10px"
  md: "16px"
  lg: "20px"
  xl: "24px"
  2xl: "32px"
  3xl: "40px"
components:
  button-primary:
    backgroundColor: "{colors.petrol}"
    textColor: "{colors.sheet}"
    rounded: "{rounded.sm}"
    padding: "9px 18px"
    height: "42px"
  button-primary-hover:
    backgroundColor: "{colors.petrol-3}"
  button-gold:
    backgroundColor: "{colors.gold}"
    textColor: "{colors.on-gold}"
    rounded: "{rounded.sm}"
    padding: "9px 18px"
    height: "42px"
  button-gold-hover:
    backgroundColor: "{colors.gold-2}"
  button-secondary:
    backgroundColor: "{colors.sheet}"
    textColor: "{colors.ink}"
    rounded: "{rounded.sm}"
    padding: "9px 18px"
    height: "42px"
  button-secondary-hover:
    backgroundColor: "{colors.sheet-2}"
  input:
    backgroundColor: "{colors.sheet}"
    textColor: "{colors.ink}"
    rounded: "{rounded.sm}"
    padding: "9px 12px"
    height: "42px"
  nav-item:
    textColor: "{colors.on-petrol}"
    rounded: "{rounded.sm}"
    padding: "8px 10px"
    height: "40px"
  panel:
    backgroundColor: "{colors.sheet}"
    textColor: "{colors.ink}"
    rounded: "{rounded.md}"
    padding: "24px"
  badge-found:
    backgroundColor: "{colors.found-bg}"
    textColor: "{colors.found}"
    rounded: "{rounded.pill}"
    padding: "3px 9px"
  badge-partial:
    backgroundColor: "{colors.partial-bg}"
    textColor: "{colors.partial}"
    rounded: "{rounded.pill}"
    padding: "3px 9px"
  badge-missing:
    backgroundColor: "{colors.missing-bg}"
    textColor: "{colors.missing}"
    rounded: "{rounded.pill}"
    padding: "3px 9px"
  next-step-band:
    backgroundColor: "{colors.petrol}"
    textColor: "{colors.on-petrol}"
    rounded: "{rounded.md}"
    padding: "20px 24px"
  stamp-tag:
    textColor: "{colors.muted}"
    rounded: "{rounded.xs}"
    padding: "1px 7px"
  stamp-tag-current:
    textColor: "{colors.gold-ink}"
---

# Design System: VeriLex

## Overview

**Creative North Star: "Güvenlik baskısı"**

Her VeriLex raporu güvenlik baskılı bir belgedir: seri numaralı, mühürlü, izlenebilir. Tapu senedi ve noter evrakının dili; derin petrol güvenlik mürekkebi kenar çubuğunu ve "Sıradaki adım" bandını sahiplenir, ince gilyoş çizgi alanları rapor başlığının ve çalışma kâğıdının sağ kenarına basılır, puan ise gilyoş rozetli, 100 çentikli bir mühür olarak okunur. Zemin serin yeşil-gridir; iş beyaz kâğıtlar üzerinde, 1px cetvel çizgileriyle yapılır.

Mühür altını tek vurgudur: etkin menü ögesinin ikonu, skor mührünün basılmış çentikleri, "Bu rapor" damgası ve sıradaki adımın tek eylem düğmesi. Durum renkleri (yeşil, kehribar, kırmızı) hiçbir zaman yalnız gelmez; her biri bir çizgi biçimi (dolu, kesikli, içi boş) ve bir metin etiketiyle eşleşir. Sistem, jenerik mavi SaaS kart panosunu ve bir önceki "resmî yazı" kostümünü bilinçli olarak reddeder.

Arayüz yoğun ama sakindir: tek yazı ailesi (Manrope), seri ve sayılarda tablo rakamları, gölgesiz kâğıtlar, ve yalnızca güvenlik baskısının kendi araçları olan desen, mühür ve damga.

**Key Characteristics:**
- Petrol mürekkep yüzeyleri (kenar çubuğu, sıradaki adım bandı, giriş hikâye paneli, mobil üst çubuk) ve beyaz çalışma kâğıtları.
- Gilyoş: CSS `repeating-radial-gradient` çizgi alanları ve sunucuda üretilen SVG rozet.
- Seri numarası (VLX-YYYY-000123) ve sürüm, rapor başlığının ilk satırı.
- Durum = renk + çizgi biçimi + metin; hiçbiri tek başına durumu taşımaz.
- Mühür altını yalnız tek vurgu olarak.

## Colors

Serin, mürekkep ağırlıklı bir palet: petrol mürekkep ve yeşil-gri kâğıt, tek bir altın vurgu, ve yalnız durum taşıyan üç işlevsel renk.

### Primary
- **Petrol güvenlik mürekkebi** (#0f3940): kenar çubuğu, mobil üst çubuk, "Sıradaki adım" bandı, giriş hikâye paneli, birincil düğme, bildirim (toast), mühür yüzünün çizgileri. Hover tonu **Petrol 3** (#1d5a63); **Petrol 2** (#164a52) ara tondur.
- **Petrol üzeri metin** (#e4efec) ve **petrol üzeri soluk** (#a3c0ba): petrol yüzeylerdeki metin, ikon ve grup etiketleri.

### Secondary
- **Mühür altını** (#d2a246): skor mührünün basılmış çentikleri ve orta bant halkası, etkin ögeler, avatar, altın düğme, misafir bandı ve kota notunun kenarı. Açık tonu **Altın 2** (#e3b862) petrol üzerindeki vurgu ve altın düğme hover'ıdır; **Altın mürekkep** (#7a560c) kâğıt üzerindeki altın metindir; altın zemin üzerindeki metin **#1d1608**.

### Tertiary
- **Bağlantı camgöbeği** (#0c6170): metin bağlantıları, bilgi notu ikonları, "Lex" yazısı; **odak** (#1f8796) tüm odak halkaları ve girdi odak kenarı.

### Neutral
- **Zemin** (#edf1ee): sayfa arka planı. **Kâğıt** (#ffffff) paneller ve rapor başlığı; **Kâğıt 2** (#f5f8f6) tablo başlıkları, hover satırları, metin alanı; **Kâğıt 3** (#e8eeeb) izler, sekme rayları, ikon kutuları.
- **Mürekkep** (#13262b) gövde metni; **Mürekkep 2** (#2c4247) ikincil metin; **Soluk** (#566b67) açıklama ve meta.
- **Cetvel** (#d5dfdb) tüm 1px ayırıcı ve kenarlar; **Güçlü cetvel** (#b4c4bf) girdi kenarları, kapalı çentikler, ayırıcı noktalar.
- **Vurgu işareti** (#ffe7a3): kaynak metindeki kanıt vurgusu ve metin seçimi.

### Durum
- **Bulgu var** (#1b7547 / zemin #e2f1e8 / çizgi #a9d6bc), **Kısmi** (#9a5306 / #fbeedc / #ecc48f), **Bulgu yok** (#b0213a / #fae5e8 / #eeb0ba). Her durumun metin, zemin ve çizgi üçlüsü birlikte kullanılır.

Koyu tema (`[data-theme="dark"]`) aynı rolleri tersine çevirir: zemin #0b181b, kâğıt #112428, petrol #071417, altın #d9ab55, bağlantı #6fc3cf; durum zeminleri %13 saydam renktir. Koyu temada birincil düğme #2e7f8a'ya döner, çünkü petrol koyu kâğıttan ayrışmaz.

### Named Rules
**The Tek Altın Rule.** Altın yalnızca bir şeyi işaret eder: etkin olan, basılmış olan ya da yapılacak tek eylem. Bir ekranda birden fazla altın düğme olmaz.

**The Üç Biçim Rule.** Durum hiçbir zaman yalnız renkle verilmez: bulgu var dolu çizgi ve dolu onay dairesi, kısmi kesikli çizgi ve çerçeveli eksi, bulgu yok içi boş çerçeve ve içi boş çarpı; her birinin yanında "Bulgu var / Kısmi / Bulgu yok" metni durur.

## Typography

**Tek aile:** Manrope (yerel TTF, 200–800 değişken ağırlık, Türkçe karakterler dahil), yedek -apple-system, Segoe UI, sans-serif. Kamusal, düz ve okunaklı; resmî ama soğuk değil. Seri numarası, skor, sayaç ve metriklerde her zaman `font-variant-numeric: tabular-nums`.

### Hierarchy
- **Mühür rakamı** (800, 44px, 1, -0.04em, tablo rakamı): yalnız skor mührünün içi; küçük mühürde 17px.
- **Headline** (750, 30px, 1.2, -0.025em, `text-wrap: balance`): sayfa ve çalışma başlığı; rapor başlığında 28px, genel bakışta 32px, 720px altında 25px.
- **Title** (700, 19px, 1.35, -0.012em): panel başlıkları ve "Sıradaki adım" başlığı; yardımcı panellerde 17px.
- **Body** (400, 15px, 1.6): gövde; panel içi açıklamalar 14–14.5px, kaynak metin 14.5px / 1.75.
- **Label** (650, 13px): sayaç etiketleri, durum etiketleri, menü grup etiketleri (12px), tablo başlıkları (12.5px).
- **Seri** (12.5px, 0.04em; numaranın kendisi 700 ve 0.08em, tablo rakamı): rapor başlığının üstündeki "Rapor No VLX-… · Sürüm N" satırı.

### Named Rules
**The Seri Rule.** Seri ve sürüm numarası raporun ilk satırıdır ve geniş harf aralıklı, tablo rakamlı yazılır; başka hiçbir metin bu geniş aralığı kullanmaz.

## Layout

- **Kabuk:** sabit sol kenar çubuğu (264px, petrol), içerik `margin-left` ile kayar; ana alan en fazla 1280px, iç boşluk 32px üst / 40px yan. Ana bloklar arası 20px.
- **Rapor:** başlık üç sütunlu ızgara (mühür · gövde · eylemler, 28px aralık); altında tam genişlik "Sıradaki adım" bandı; yapışkan bölüm gezintisi; sonra bulgular (1.2fr) ve yapışkan kaynak metin (1fr), 20px aralık.
- **Analiz:** çalışma kâğıdı + 320px yan sütun.
- **Ritim:** 6 / 10 / 16 / 20 / 24 / 32 / 40px. Panel iç boşluğu 24px (mobilde 18×16px).
- **Kırılımlar:** 1240px (rapor eylemleri alta iner), 1100px (kenar çubuğu çekmeceye döner, 56px petrol üst çubuk belirir), 1000px (iki sütunlu ızgaralar teke iner), 720px (mobil yoğunluk, mühür 132px).
- **Yazdırma:** kenar çubuğu, gezinti ve eylemler gizlenir; mühür, bant, çizgiler ve rozetler `print-color-adjust: exact` ile basılır.

## Elevation & Depth

Kâğıtlar düzdür: paneller gölgesiz, 1px cetvel kenarıyla zeminden ayrılır. Derinlik tonal katmanlardan gelir (zemin → kâğıt → kâğıt 2 → kâğıt 3) ve petrol yüzeyler en üst katman gibi okunur.

**Shadow Vocabulary**
- `--shadow` (`0 1px 2px rgba(15,40,45,.06), 0 8px 24px -12px rgba(15,40,45,.18)`): yalnız yüzen ögeler — açılır indirme menüsü, toast, atlama bağlantısı, seçili sekme/segment.
- Diyalog (`0 24px 64px -16px rgba(0,0,0,.45)`), arka plan `rgba(7,22,25,.55)` + 2px bulanıklık.
- Mobil çekmece (`16px 0 48px rgba(0,0,0,.3)`).

### Named Rules
**The Düz Kâğıt Rule.** Sayfada duran hiçbir panel gölge almaz; gölge yalnızca kâğıdın üzerinde yüzen geçici ögelere aittir.

## Shapes

Yumuşak ama belge disiplinli köşeler: paneller, rapor başlığı ve bant 10px; düğmeler, girdiler, menü ögeleri ve notlar 6px; damga etiketleri ve iç satırlar 4px; rozet, sayaç, sektör çipi ve örnek düğmeleri hap (999px); avatar ve durum ikonları daire.

Kenarlar her zaman 1px cetvel çizgisidir. Gilyoş alanları kâğıdın sağ kenarından taşar ve doğrusal maskeyle sola doğru söner (rapor başlığında %52'den, çalışma kâğıdında sağ üst %58'lik alanda, kenar çubuğunun alt 420px'inde). Damgalar hafif eğik basılır: sürüm damgası -1.5°, örnek rapor mührü -12°.

### Named Rules
**The Gilyoş Kenar Rule.** Gilyoş yalnızca petrol yüzeylere ve masthead/çalışma kâğıdının bir kenarına basılır, maskelenerek söner; metnin altına tam yoğunlukta girmez ve sıradan panellere yayılmaz.

## Components

### Skor mührü (imza bileşeni)
Raporun kimliği. 200×200 SVG: sunucuda üretilen beş dalgalı gilyoş halka (0.55 çizgi, petrol, %55 opaklık), petrol çerçeveli kâğıt yüz (r=79), 100 çentik (her onuncusu uzun) ve iç halka (r=59). Skor kadar çentik basılır: orta skorda altın, 75 ve üstünde bulgu yeşili, 40 altında bulgu yok kırmızısı. Rakam ortada 44px/800, altında "/100". Boyutlar 176 / 132 / 56px; 56px'lik küçük mühür gilyoşsuz, 10 kalınlığında halka çizer. Altında durum renginde hap başlık ("Güçlü kapsam / Geliştirilebilir / Belirgin eksikler").

### Sıradaki adım bandı
Petrol zemin, 10px köşe, 20×24px iç boşluk, sağ %40'ında soluk gilyoş halkalar. Solda 30px durum ikonu, ortada 19px beyaz başlık ve petrol üzeri soluk açıklama, sağda tek altın düğme. Koyu temada #173b41 zemin ve #275a61 kenar.

### Durum defteri
Üst ve satır cetvelleriyle `ol`; her satır numara (12.5px tablo rakamı) · başlık · çizgi · durum ızgarası. Çizgi SVG'si durumu biçimle taşır: bulgu var dolu çubuk, kısmi kesikli (7/4) çizgi, bulgu yok içi boş çerçeve. Hover kâğıt 2.

### Düğmeler
Kararlı, kâğıda basılmış düğmeler: 42px yükseklik, 6px köşe, 650 ağırlık, 14.5px. **Birincil** petrol (hover petrol 3; koyu temada #2e7f8a); **altın** tek eylem için; **ikincil** kâğıt + güçlü cetvel kenar; **hayalet** şeffaf; **tehlike** kâğıt + bulgu yok metni/kenarı. Basılınca 1px aşağı; devre dışı %60 opaklık. Küçük boy 34px.

### Girdiler
42px, 6px köşe, güçlü cetvel kenar, kâğıt zemin. Hover soluk kenar; odakta odak renginde kenar ve 3px %22 halka; geçersizde bulgu yok kenarı. Analiz metin alanı kâğıt 2 zeminli, odakta beyaza döner.

### Gezinme
Petrol kenar çubuğu, grup etiketleri 12px soluk. Öge 40px, 6px köşe, 14.5px/550; hover %7 beyaz, etkin %11 beyaz + beyaz metin + altın ikon, `aria-current="page"`. Alt kısımda tema düğmesi ve profil kartı (altın avatar).

### Rozetler ve damgalar
Durum rozeti: hap, 1px durum çizgisi kenar, durum zemini, 12.5px/650. Durum ikonu 22px daire (bulgu var dolu, kısmi çerçeveli soluk zemin, bulgu yok içi boş). Sürüm damgası: 4px köşe, 11.5px, -1.5° eğik; "Bu rapor" altın, "Önceki sürüm" soluk.

### Paneller ve notlar
Panel: kâğıt, 1px cetvel, 10px köşe, 24px iç boşluk; başlık satırında sağda hap sayaç etiketi. Bilgi notu kâğıt 2 zemin, camgöbeği ikon. Uyarı kısmi renk üçlüsüyle; hata ve başarı varyantları.

### Kanıt vurgusu
Bulgudaki alıntı durum zeminli `blockquote`; "kaynakta göster" ile kaynak metinde vurgu işareti rengi (#ffe7a3) ve 2px aynı renkli halka.

## Do's and Don'ts

### Do:
- **Do** petrol (#0f3940) yüzeyleri kenar çubuğu, sıradaki adım bandı ve giriş hikâye paneline ayırın; işi beyaz kâğıtta (#ffffff) ve 1px cetvelle (#d5dfdb) yapın.
- **Do** her durum gösterimini renk + çizgi biçimi + metin etiketiyle verin (dolu / kesikli / içi boş; "Bulgu var / Kısmi / Bulgu yok").
- **Do** seri, skor, sayaç ve metriklerde tablo rakamı kullanın; seri satırını raporun ilk satırı yapın.
- **Do** altını (#d2a246) ekranda tek bir etkin öge ya da tek bir eylem için kullanın.
- **Do** gilyoş deseni bir kenardan basıp maskeyle söndürün; skor mührünü `scoreRing()` ile üretin, elle yeniden çizmeyin.
- **Do** CSP'ye uyun: satır içi stil yok, SVG boyutları sınıf ve özniteliklerle.

### Don't:
- **Don't** jenerik mavi SaaS kart panosuna ya da önceki "resmî yazı" görünümüne (lacivert mürekkep, marka mavisi #1f4fd8, kare köşeler) dönün.
- **Don't** duran panellere gölge verin; `--shadow` yalnız yüzen menü, toast ve seçili segment içindir.
- **Don't** bir ekranda ikinci bir altın düğme ya da altın dolgulu dekor kullanın.
- **Don't** gilyoşu metnin altına tam yoğunlukta ya da her panele yayın.
- **Don't** başlıkların üstüne küçük harf aralıklı üst etiket (eyebrow) koyun; geniş harf aralığı yalnız seri numarası ve damgalara aittir.
- **Don't** ikinci bir yazı ailesi ya da emoji/glif ikon ekleyin; ikonlar `icon()` setindeki çizgi SVG'lerdir.
