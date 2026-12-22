# VeriLex: belge, rapor ve analiz geliştirmeleri

Bu çalışma yerelde yapıldı. Canlıya yükleme ve GitHub'a gönderme ertelendi; dağıtım ZIP'i oluşturulmadı.

## Eklenen kullanım akışları

- **Belge yükleme:** PDF, DOCX, TXT, PNG ve JPEG. En fazla 5 MB; çıkarılan metin en fazla 50.000 karakter. Kullanıcı metni önizleyip düzenler ve “Metne aktar” der. Belge okumak misafir analiz hakkını tüketmez.
- **PDF ve OCR:** PDF.js ve Tesseract.js tamamen sitenin yerel dosyalarıyla çalışır. Türkçe ve İngilizce modeller dahildir. PDF'nin metin katmanı varsa kullanılır; taranmış sayfalarda OCR otomatik devreye girer. Kullanıcı sayfa aralığını ve zorla OCR seçeneğini belirleyebilir. Bir işlemde en fazla 10 sayfa; büyük belgede aralık seçilmeden kısmi içerik sessizce aktarılmaz. İptal ve zaman aşımı uygulanır.
- **Word okuma:** ZIP/XML metin çıkarma; şifre/makro, aşırı büyüyen arşiv, bozuk XML, DTD ve dış varlıklar reddedilir. Orijinal dosya uygulama deposunda saklanmaz. Ana gövdedeki paragraflar alınır; üstbilgi, altbilgi, resim, yorum ve metin kutuları için kapsam notu önizlemede gösterilir.
- **PDF raporu:** Tek düğmeyle indirilebilir A4 rapor. VeriLex'in verilen logosu, gömülü Manrope yazı tipi, Türkçe karakterler, sayfa numaraları, kriter kanıtları, öncelikli düzenlemeler, uzman notları ve kaynak metin dahildir. Üretim tarayıcıda gerçekleşir; sunucuda kalıcı PDF dosyası oluşturulmaz. Çok uzun kanıtlar PDF içinde açıkça işaretlenerek kısaltılır; kaynak metin rapor sonunda bulunur.
- **Belge sürümleri:** Rapordan yeni sürüm oluşturma; eski metin/rapor korunur. Silinen sürüm numarası yeniden kullanılmaz. Her sürümün uzman paylaşımı bağımsızdır. Sürüm listesi, karşılaştırma bağlantıları ve geçmişte belge grubu filtresi eklendi. Aynı adlı belgeler otomatik birleştirilmez.
- **Analiz geliştirmeleri:** Başlık altında verilen açıklamalar, açık gerçek kişi kimlik beyanları, daha fazla sektör amacı, olumsuz beyan kipleri ve öneri/fiilî beyan ayrımı. İlgili kişi hakları için ayrı alt başlık kontrol listesi.
- **Erişilebilirlik:** Daha güçlü metin kontrastı, görünür klavye odağı, menü odağının içeride tutulması, Escape ile kapatma, kapalı menünün klavye/okuyucu akışından çıkarılması, form etiketleri, aktif sayfa bilgisi, tablo başlık kapsamları ve erişilebilir önizleme diyaloğu.

## Doğrulama

| Test grubu | Sonuç |
| --- | --- |
| Temel uygulama / veri erişimi | 44 kontrol; SQLite ve MariaDB |
| Hesap / erişim güvenliği | 42 kontrol; SQLite ve MariaDB |
| Belge sürümleri | 18 kontrol; SQLite ve MariaDB |
| Eski şema geçişi | 7 kontrol; SQLite ve MariaDB |
| Analiz regresyonu | 55 kontrol, 49 sentetik vaka |
| Belge okuyucu güvenliği | 17 kontrol |
| Temel HTTP | 58 kontrol; SQLite ve MariaDB |
| Hesap HTTP | 35 kontrol; SQLite ve MariaDB |
| Belge / sürüm / PDF verisi HTTP | 24 kontrol; SQLite ve MariaDB |
| PDF üretimi | 5 kontrol; kısa/uzun rapor, Türkçe font, marka ve çoklu sayfa |
| PDF okuma / OCR | 3 kontrol; metinli PDF, taranmış PDF ve Türkçe metin |
| Gerçek tarayıcı | 24 kontrol; masaüstü ve mobil görünüm |
| Uzman değerlendirme altyapısı | 20 teknik kontrol; gerçek insan etiketleri bekleniyor |

Ayrıca 55 kurgusal metindeki 97 kriter etiketi için çevrimdışı değerlendirme aracı hazırlandı. Bunlar geliştirici tarafından belirlenen sentetik beklentilerdir; bağımsız uzman etiketli doğruluk ölçümü değildir.

Ana analiz sayfası gerçek tarayıcıda axe ile tarandı; bulunan kontrast sorunları giderildikten sonra WCAG 2 A/AA ve 2.1 A/AA etiketli denetimde ihlal çıkmadı. On bir sayfanın HTML/ARIA yapısı DOM ortamında da denetlendi. DOM denetimi renk, gerçek yerleşim, ekran okuyucu veya fiziksel klavye testi yerine geçmez.

Gerçek Chrome tarayıcısında dosya seçme, DOCX/TXT/PDF önizleme, taranmış PDF OCR, önizlemeyi düzenleme ve vazgeçme, PDF/JSON indirme, misafir hakkı ve sürüm oluşturma akışları doğrulandı. Masaüstü ve 390 × 844 mobil görünüm incelendi. Aktarımdan sonra klavye odağı metne döner. Bu, fiziksel telefon veya ekran okuyucu denetimi değildir. Ayrıntı: [Tarayıcı ve uzman doğrulaması](tarayici-ve-uzman-dogrulamasi.md).

## Yerel çalıştırma

Asıl kaynak: `/Applications/XAMPP/xamppfiles/htdocs/kvkk-denetci/`.

```sh
php bin/setup.php
php -S 127.0.0.1:8080 router.php
```

Tarayıcıda `http://127.0.0.1:8080/` açılır. Canlı mod hâlâ PHP 8.2+ gerektirir; yerel XAMPP PHP 8.0 uyumluluğu korunur. Word için PHP `zip`, `dom`, `mbstring`; veri erişimi için ilgili PDO sürücüsü gerekir. `php bin/doctor.php` ortamı ve gerekli yerel belge bileşenlerini kontrol eder.

## Bağımlılıklar ve yeniden hazırlama

Üretimde Node.js veya Composer gerekmez. Gerekli tarayıcı dosyaları `assets/vendor` içinde hazırdır; yalnızca ilgili özellik kullanıldığında yüklenir. Kaynak sürümleri ve SHA-256 özetleri `assets/vendor/manifest.json` içindedir. PDF.js, Tesseract.js, modeller, jsPDF ve yazı tiplerinin lisansları korunur. Npm bağımlılıkları `package-lock.json` ile sabittir.

```sh
npm ci --ignore-scripts
npm run vendor
npm run check
npm run test:pdf
npm run test:ocr
```

`npm run vendor` sürüm kilidindeki dağıtımları kopyalar; model klasörünün `.htaccess` dosyasını koruyun. Statik Manrope PDF fontları, depodaki OFL lisanslı değişken fonttan 400 ve 700 ağırlıklarında türetildi.

## İleride canlıya aktarılırken

Önce yedek alınır. Önceki güncelleme rehberine ek olarak `import.php`, `report-data.php`, `.user.ini`, `.htaccess`, `assets/` ve `app/` **tamamı** gerekir. `.mjs` ve `.wasm` MIME türleri korunmalı; `assets/vendor/ocr/lang` içindeki `.gz` dosyaları otomatik açılmadan sunulmalıdır. `.env`, gerçek `storage/`, `node_modules`, testler ve test çıktıları kopyalanmaz. `upgrade.php` mevcut yöneticiyle ikinci şema adımını da uygular; eski raporları yeniden hesaplamaz.

## Bağımsız uzman değerlendirmesi

```sh
php bin/evaluate.php tests/fixtures/benchmark-synthetic.json /tmp/verilex-degerlendirme.json
```

Araç kriter başına karışıklık matrisi, precision/recall/F1 ve sektör bazında etiket uyuşması üretir; belge metinlerini sonuç dosyasına yazmaz. Gerçek değerlendirme için uzmanların bağımsız etiketlediği, kişisel verileri temizlenmiş metinler gerekir. Veri seti `metadata` ve `cases` içerir; her vakada `id`, `sector`, `text` ve `expected` kriter etiketleri bulunur. Etiketler `found`, `partial`, `missing` değerleridir. `metadata.kind` ve `metadata.label_origin` gerçek etiket kaynağını belirtmelidir. Sentetik veriler uzman doğrulaması yapılmış gibi işaretlenmemelidir.


### Kör insan değerlendirmesi için hazır set

[Değerlendirme paketi](uzman-degerlendirme-seti/OKU.md) 24 kurgusal vaka ve her uzman için 192 boş kriter satırı içerir. Altı sektör, sekiz kriter; iki uzmana farklı sıralı formlar verilir. Model tahminleri ve kriterler set hazırlanırken dondurulur ve uzman klasörlerinden ayrı tutulur. [Yönerge](uzman-degerlendirme-yonergesi.md) etiketleri ve kanıt koşullarını açıklar. `bin/compare-expert-reviews.php` uyuşmayı, Cohen kappa ve hakem sonrası model ölçümlerini üretir. Gerçek uzman etiketleri henüz yoktur; bağımsız doğruluk sonucu beklemededir. Bu altyapının 20 teknik kontrolü geçti.
