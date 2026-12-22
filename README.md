# VeriLex

Türkçe aydınlatma metinlerini analiz eden PHP uygulaması. Cümle kanıtları, kriter bazlı bulgular, kayıtlı raporlar ve uzman değerlendirmesi sunar. Otomatik sonuçlar hukuki görüş veya uyumluluk belgesi değildir.

## Yayın ve kurulum

Yayın adresi: [verilex.tabsoft.com.tr](https://verilex.tabsoft.com.tr/).

Mevcut canlı siteyi güncelleme adımları `belgeler/yayin-guncelleme.md`, ilk cPanel kurulumu `belgeler/cpanel-kurulum.md` içindedir. Hosting üzerindeki PHP sürümü, MySQL kullanıcı yetkileri ve `.env` ayarları kuruluma göre yapılandırılır. Bu deponun güncellenmesi sunucu dosyalarını kendiliğinden güncellemez.

İlk yönetici `install.php` üzerinden özel kurulum anahtarıyla oluşturulur; tamamlandıktan sonra kurulum kilitlenir ve kurulum dosyası kaldırılır. Gerçek `.env`, veritabanı, oturumlar, loglar ve demo kayıtları depoya alınmaz. Veritabanı kullanıcı parolaları ve kurulum anahtarları README'ye yazılmaz.

PHP 8.3/8.4, MySQL 8 veya MariaDB 10.6+, HTTPS ve `pdo_mysql`/`mbstring` uzantıları hedeflenir. Canlı mod PHP 8.2 altını, SQLite kullanımını ve eksik sır/domain ayarlarını reddeder.

Belge/OCR, PDF raporu, sürüm takibi ve en güncel doğrulama notları `belgeler/belge-ve-analiz-guncellemeleri.md` içindedir. Canlıya aktarım ertelendi.

## Yerel geliştirme

```sh
cd /Applications/XAMPP/xamppfiles/htdocs/kvkk-denetci
/Applications/XAMPP/xamppfiles/bin/php bin/setup.php
/Applications/XAMPP/xamppfiles/bin/php -S 127.0.0.1:8080 router.php
```

Yerel adres: http://127.0.0.1:8080 . Yerelde SQLite kullanılabilir; MySQL için `.env` içinde DB_DRIVER, DB_HOST/DB_SOCKET, DB_NAME, DB_USER ve DB_PASSWORD ayarlanır. `.env.production.example` canlı ortam şablonudur. Gerçek `.env` ve veritabanları sürüm kontrolüne eklenmez.

## Temel davranışlar

- Hesapsız kullanıcı bir metni analiz edebilir. İkinci analizde giriş gerekir. Hatalı form hakkı tüketmez.
- Deneme kotası bir yıllık HttpOnly çerez ve sunucuda belirteç özetiyle tutulur. Çerezlerin tamamını silmek veya farklı tarayıcı kullanmak yeni ziyaretçi gibi görünür. Kişi başına mutlak kota garantisi yoktur.
- Misafir raporu oturumda geçici tutulur; girişten sonra kullanıcı isterse hesaba kaydeder. Hesaba kaydedilmeden uzmanlara gösterilmez.
- Kayıtlı kullanıcı kendi raporlarını arar, karşılaştırır, yeniden adlandırır ve siler. Uzmanlar yalnızca kullanıcının inceleme istediği ve kendilerine atanan metinlere erişir. Kullanıcı erişimi geri alabilir. Yönetici rolleri yönetir; rol değişikliği eski oturumları geçersizleştirir.
- Hesap ayarlarından profil/parola güncelleme, diğer oturumları kapatma, veri indirme ve hesap silme yapılır. E-posta gönderimi etkinse süreli bağlantılarla parola yenileme ve adres doğrulama kullanılabilir.
- Skor altı çekirdek kriterden üretilir; iki tamamlayıcı kontrol ayrıca gösterilir. Motor kural tabanlıdır ve bağlama duyarlı örüntüler kullanır; eğitilmiş dil modeli veya ölçülmüş NLP başarım iddiası yoktur.

## Arayüz ("Güvenlik baskısı" tasarımı)

Arayüz, tapu ve noter belgelerindeki güvenlik baskısını örnek alır: petrol yeşili sol panel, gilyoş çizgi deseni, mühür altını vurgu ve seri numaralı raporlar. Rapor ekranı skor mührü, "Sıradaki adım" bandı, sekiz kontrolün durum defteri ve kaynak metinde kanıt vurgusundan oluşur. Durumlar renk, çizgi biçimi (dolu, kesikli, boş) ve metin etiketiyle birlikte gösterilir. Tasarım kararları `DESIGN.md`, ürün bilgisi `PRODUCT.md` dosyasındadır.

- Tek stil dosyası: `assets/app.css` (Manrope `assets/fonts/` altından yerel sunulur).
- Açık/koyu tema: `assets/theme.js`, tercihi `localStorage['verilex-theme']` içinde saklar.
- Mühür ve çubuklar SVG ile çizilir; katı CSP nedeniyle satır içi stil ve betik kullanılmaz.
- PDF raporu `assets/pdf-renderer.mjs` ile tarayıcıda oluşturulur.

## Testler

```sh
php tests/run.php
php tests/security.php
php tests/analyzer_regression.php
php tests/import.php
php tests/versions.php
php tests/migrations.php
node tests/pdf_report.mjs
# HTTP testlerini yalnızca ayrı, kurgusal verili test sunucusuna karşı çalıştırın.
python3 tests/http_smoke.py http://127.0.0.1:8081
python3 tests/account_http.py http://127.0.0.1:8081 /tmp/verilex-outbox.jsonl
```

HTTP senaryoları test hesabı ve belge oluşturur; canlı veritabanına karşı çalıştırılmaz. Güncel sonuçlar `belgeler/iyilestirme-dogrulamasi.md` içindedir. Hesap HTTP testleri yalnızca `MAIL_TEST_OUTBOX` ayarlı izole test sunucusunda çalışır. MySQL birim testleri yalnızca `verilex_test_*` adlı geçici veritabanlarını kabul eder. MySQL testi mevcut yerel verilere dokunmadan ayrı MariaDB sürecinde yapıldı. `.github/workflows/checks.yml` PHP 8.2/8.3/8.4 kontrolünü tanımlar. ZIP oluşturulmadı.

## Dosya yapısı

- `index.php`, `api.php`: sayfalar, form işlemleri ve oturumla korunan API.
- `install.php`: tek seferlik ilk yönetici kurulumu. `upgrade.php`: eski şemayı yönetici onayıyla yükseltme; şema güncelse 404 döner.
- `app`: yapılandırma, PDO veri erişimi, analiz ve şablonlar.
- `assets`: VeriLex logosu ve favicon, yerel CSS, JavaScript ve Manrope fontu.
- `storage`: özel veritabanı/oturum dosyaları; yayın paketine yerel veriler alınmaz.
- `bin`: CLI kurulum, bakım ve paketleme araçları.
- `tests`, `belgeler`: geliştirme kontrolleri ve işletim dokümantasyonu.

## İşletim ve kapsam notları

HTTPS, PHP sürümü ve veritabanı bağlantısı hosting üzerinde doğrulanmalıdır. Site işletmecisinin kimlik/iletişim ve saklama süreçlerine uygun hukuki metinler ayrıca tamamlanmalıdır. E-posta doğrulama ve parola sıfırlama için MAIL_ENABLED/MAIL_FROM ayarlanmalı ve gerçek teslim denenmelidir. Bakım görevi günlük çalıştırılmalıdır. Sentetik regresyon testleri bağımsız uzman veri seti üzerinde ölçülmüş analiz başarımı değildir.

## Lisanslar ve kaynaklar

Manrope fontu SIL Open Font License 1.1 ile kullanılır; lisans `assets/fonts/OFL.txt` içinde. Kaynak: https://github.com/google/fonts/tree/main/ofl/manrope . Harici tema kullanılmaz. PDF.js, Tesseract.js ve jsPDF dağıtımları siteden sunulur; belge işleme için üçüncü taraf CDN/servis çağrısı yapılmaz. Lisanslar ve sürüm manifesti `assets/vendor` içindedir. Üretim sunucusunda Node veya Composer gerekmez. Kod için lisans kararı proje sahibi tarafından verilecektir.

Analiz kriteri kaynakları: https://www.kvkk.gov.tr/Icerik/2033/Aydinlatma-Yukumlulugu- ve https://www.kvkk.gov.tr/Icerik/4132/aydinlatma-yukumlulugunun-yerine-getirilmesinde-uyulacak-usul-ve-esaslar-hakkinda-teblig .

Uygulama ve testlerin hazırlanmasında Codex desteği kullanılmıştır. Kaynak dokümanlar geliştirme alanında korunur; yayın paketine konulmaz.

Tarayıcı ve kör uzman değerlendirme seti: [Doğrulama notları](belgeler/tarayici-ve-uzman-dogrulamasi.md).

Otomatik uzman dağıtımı ve e-posta kurulumu: [Kurulum ve davranış](belgeler/otomatik-uzman-atamasi.md). Bu özellik üçüncü şema güncellemesini gerektirir.

Sunucuya güncelleme yüklerken `.env`, `storage/`, `.htaccess`, `.user.ini` ve varsa `php.ini` ayarlarını koruyun. [Tekrarlayan PHP sürümü hatası ve güncelleme kuralları](belgeler/sunucu-guncelleme-kurallari.md).
