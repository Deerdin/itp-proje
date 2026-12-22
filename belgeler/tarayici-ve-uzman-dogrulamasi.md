# Tarayıcı ve uzman doğrulaması

17 Kasım 2026 tarihinde yerel, geçici SQLite veritabanıyla doğrulandı. Gerçek kullanıcı verileri kullanılmadı; canlıya yükleme veya GitHub'a gönderme yapılmadı.

## Tarayıcı sonucu

Ayrı Chrome test profilinde **24 kontrol başarılı**. Masaüstü 1440 × 1000 ve mobil 390 × 844 görünümde ekran görüntüleri gözle incelendi.

- Gerçek dosya seçicisiyle DOCX, metinli PDF ve TXT önizleme.
- Taranmış PDF'den Türkçe OCR; kapsam uyarısı; metni düzenleyip aktarma.
- Vazgeçince mevcut taslağın korunması; aktarınca klavye odağının metne dönmesi.
- Belge yüklemenin misafir hakkını tüketmemesi; ikinci analizde giriş istenmesi.
- Tarayıcıdan gerçek PDF ve JSON indirme; mobil görünümde PDF indirme.
- Yeni belge sürümünü kaydetme.
- Mobil yatay taşma, menü ve önizlemede Escape davranışı.
- JavaScript/CSP hatası yok; test edilen belge/OCR/PDF akışlarında dış kaynağa ağ isteği yok.

Yükleme kontrolündeki `UPLOAD_ERR_INI_SIZE` sabiti düzeltildi. Önizlemeyi uyguladıktan sonra odağın yükleme düğmesine dönmesi giderildi. Test belgeleri kurgu olup 5 MB sınırına uygundur. Fiziksel telefon, Safari ve ekran okuyucuda ayrıca saha denetimi yapılmış sayılmaz.

## Yeniden çalıştırma

```sh
npm ci --ignore-scripts
npx playwright install chromium
node tests/browser_fixtures.mjs /tmp/verilex-browser-fixtures
KVKK_TEST_DB=/tmp/verilex-browser.sqlite DEMO_PASSWORD='KvkkDemo!2026' php bin/setup.php --demo
KVKK_TEST_DB=/tmp/verilex-browser.sqlite php -S 127.0.0.1:8091 router.php
```

Sunucu çalışırken başka terminalde:

```sh
VERILEX_BROWSER_FIXTURES=/tmp/verilex-browser-fixtures npm run test:browser
php tests/expert_evaluation.php
```

Her tekrar için yeni bir geçici veritabanı yolu kullanın. Browser testi yalnız localhost adresini ve `KVKK_TEST_DB` ile işaretlenen test sunucusunu kabul eder. Sonuç JSON'u, ekran görüntüleri ve indirilen dosyalar terminalde belirtilen geçici çıktı klasörüne yazılır. Testler GitHub Actions akışına da eklendi; bu turda uzak CI çalıştırılmadı.

## Bağımsız uzman değerlendirmesi

Kullanıcının tercihi doğrultusunda gerçek uzman henüz olmadığı için [kör değerlendirme seti](uzman-degerlendirme-seti/OKU.md) hazırlandı:

- Altı sektörde toplam 24 kurgusal metin.
- İki uzmana ayrı sıralanmış, her biri 192 satırlık boş form (24 metin × 8 kriter).
- Etiketler, gerekçe, metinden kanıt ve anonim uzman kodu alanları.
- Uzmanlardan gizli tutulacak dondurulmuş model tahminleri, kriterler ve SHA-256 özeti.
- Uzmanlar arası uyuşma ve Cohen kappa; uyuşmazlıklarda üçüncü uzman için hakem formu.
- Tüm etiketler uzlaştırılınca kriter/sektör ve çekirdek/tamamlayıcı gruplarında precision, recall, F1 ve karışıklık matrisi.

**Gerçek uzman etiketi sayısı: 0. Bağımsız doğruluk ölçümü henüz yoktur.** Sentetik pilot set, gerçek dünyadaki hukuki doğruluğu kanıtlamaz. Araç kişilerin uzmanlığını veya bağımsızlığını doğrulayamaz. Altyapının 20 teknik testi örnek test etiketleriyle geçti; bunlar insan değerlendirmesi yerine kullanılmadı.

Sonraki insan adımı: Her uzmana yalnız kendi klasörünü ve içindeki yönergeyi verin. Doldurulan formları depoya koymayın; `storage/expert-reviews/` altında saklayın. İki form tamamlanınca `bin/compare-expert-reviews.php` ile karşılaştırın; uyuşmazlık varsa hakem doldursun. Formlar tamamlanmadan doğruluk puanı yayımlamayın.
