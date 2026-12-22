# Tekrarlayan PHP sürümü hatası ve güvenli güncelleme

18 Kasım 2026 tarihli canlı hata kaydında tüm yeni hatalar `PHP_VERSION_UNSUPPORTED`. `d27f4b06` da bu hatadır. Uygulama PHP 8.2+ gerektirir; minimum sürüm kontrolü kaldırılmamıştır.

cPanel PHP sürümünü `.htaccess` içine yazabilir. Yereldeki genel `.htaccess` bu sunucuya özel bloğu içermez. Dosyayı komple değiştirmeniz sürüm seçimini kaybettirebilir. Sunucunun gerçek `.htaccess` dosyası görülmeden bu mekanizma kesinleştirilmiş sayılmaz; log yalnız etkin PHP'nin düşük olduğunu kanıtlar.

## Mevcut siteyi düzeltme

1. cPanel → MultiPHP Yöneticisi → `verilex.tabsoft.com.tr` → PHP 8.3 → Uygula. Zaten 8.3 görünse de tekrar uygulayın.
2. Alan adının belge kökü `/public_html/verilex` olmalı. Sürüm düzelmezse hosting desteğinden bu belge kökünün **web PHP** sürümünü düzeltmesini isteyin. CLI PHP sürümü farklı olabilir.
3. Bu işlemden sonra sunucudaki `.htaccess` dosyasını bilgisayarınıza indirin ve gelecekteki yüklemelerde bu dosyayı koruyun.
4. PHP düzeldikten sonra `/upgrade.php` sayfasında veritabanını güncelleyin. Başarıdan sonra kurulum ve upgrade dosyalarını kaldırın.

## Sonraki yüklemeler

Sunucudaki `.env`, `storage/`, `.htaccess`, `.user.ini` ve varsa `php.ini` dosyalarını genel yerel kopyalarla değiştirmeyin. `.git`, `node_modules`, testler ve belgeler canlıya yüklenmez. Kod/asset dosyaları aktarılır. Hosting ayar dosyaları yalnız gerekli uygulama kuralı değiştiğinde, mevcut hosting blokları korunarak güncellenir.

Yeni bir `.htaccess` kuralı gerekirse cPanel'den indirdiğiniz güncel dosyayla birleştirme aracı kullanılabilir:

```sh
python3 bin/merge-cpanel-htaccess.py /INDIRILEN/SUNUCU.htaccess /tmp/verilex-cpanel.htaccess
```

Araç cPanel'in gerçek PHP ve php_ini bloklarını korur; sağlayıcı/handler adı tahmin etmez. PHP 8.2 altındaki veya tanınmayan ayarla çıktı üretmez. Girdi dosyasını ve yerel proje `.htaccess` dosyasını değiştirmez. Mevcut diğer özel sunucu kuralları ayrıca incelenmelidir. Çıktıyı sunucuya `.htaccess` adıyla yükleyin. Bu dosya **XAMPP'a kopyalanmamalıdır**: cPanel handler'ı yerelde mevcut değildir.

Artık bu sürüm hatası genel HTTP 500 yerine HTTP 503 ve etkin PHP sürümünü açıklayan bir sayfa verir. Bu açıklama sürüm uyuşmazlığını düzeltmez; sorunu doğru yerde çözmeyi sağlar. Kaynak kodu değiştirmek cPanel'in sunucu ayarını uzaktan değiştiremez.

Kaynak: https://docs.cpanel.net/cpanel/software/multiphp-manager-for-cpanel/
