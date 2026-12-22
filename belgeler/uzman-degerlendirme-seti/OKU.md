# Kör uzman değerlendirmesi

Her uzmana yalnızca kendi uzman-A veya uzman-B klasörünü verin.
`yonetici` klasörü model tahminlerini içerir; uzmanlara gösterilmemelidir.
Formlardaki etiket, gerekce, kanit ve uzman_kodu alanları gerçek uzmanlarca doldurulmalıdır.
Boş alanlar otomatik doldurulmamıştır. Bu paket bir doğruluk sonucu değildir.

Tamamlanan iki form için:

```sh
php bin/compare-expert-reviews.php PAKET A.csv B.csv SONUC_KLASORU
```

Uyuşmazlık varsa araç hakem formu oluşturur ve model doğruluk ölçümünü bekletir.
Hakem doldurduğunda son argüman olarak bu form eklenir.
