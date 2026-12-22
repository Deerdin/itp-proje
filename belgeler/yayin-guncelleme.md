# VeriLex: mevcut canlı siteyi güncelleme

Bu çalışma yerel kaynak dosyalarında yapıldı. Sunucu dosyaları ve gerçek e-posta teslimi otomatik güncellenmedi. ZIP paketi oluşturulmadı.

## 1. Güncelleme öncesi

- cPanel/phpMyAdmin üzerinden `tabsoft1_verilex` veritabanını SQL olarak dışa aktarın. Mevcut site dosyalarının da yedeğini alın. Yedekleri herkese açık klasörde tutmayın.
- `verilex.tabsoft.com.tr` için PHP 8.3 veya 8.4 ve `pdo_mysql`, `mbstring` uzantılarının açık olduğunu doğrulayın.
- Kök `.env` dosyanızdaki mevcut APP_KEY, veritabanı adı/kullanıcısı/parolası ve APP_URL korunmalıdır. `.env.example` ile gerçek `.env` dosyasının üzerine yazmayın.

## 2. Yüklenecek dosyalar

Kaynak klasör: `/Applications/XAMPP/xamppfiles/htdocs/kvkk-denetci/`.

Mevcut FTP dizininiz `/public_html/verilex` ise aşağıdakileri aynı yapıyı koruyarak yükleyin:

- `app/` klasörünün tamamı (gizli `.htaccess` dahil).
- `assets/app.css` ve `assets/app.js`.
- Kök `index.php`, `api.php`, `upgrade.php`.
- `bin/maintenance.php`, `bin/doctor.php`, `bin/setup.php` ve `bin/.htaccess`.

`storage/` klasörünü ve içindeki gerçek dosyaları silmeyin, yerel SQLite veritabanını sunucuya göndermeyin. `.env`, `.git`, testler, kaynak belgeler ve test e-posta kutuları yüklenmez. Mevcut kurulum bittiyse `install.php` yeniden yüklenmez.

Dosyaları düşük trafikte yükleyin. SFTP/FTP sırasında `app/` dosyalarını önce, `index.php` ve `api.php` dosyalarını en son aktarın. Dosyalar tamamlanana kadar kısa bir bakım aralığı oluşabilir.

## 3. Veritabanını yükseltme

Dosya aktarımı tamamlandıktan sonra şu adresi açın:

https://verilex.tabsoft.com.tr/upgrade.php

Mevcut **yönetici hesabının** e-posta adresi ve parolasıyla onaylayın. Yeni bir kurulum anahtarı gerekmez. Bu işlem yeni tabloları ekler; mevcut kullanıcı, belge ve analizleri silmez. Var olan belgeler artık uzmanlara varsayılan olarak kapalıdır. Sahipleri rapordan inceleme talebi oluşturabilir.

Güncelleme tamamlanınca sayfa kendiliğinden 404 döner. `upgrade.php` dosyasını sunucudan da kaldırabilirsiniz. Eski raporların skorları yeniden hesaplanmaz; raporları güncel yöntemle karşılaştırmak istiyorsanız metni yeniden analiz edin.

Terminal varsa alternatif: doğru PHP sürümüyle `php bin/setup.php`. Canlı ortamda `--demo` kullanmayın.

## 4. E-posta ve işletmeci ayarları

cPanel'de alan adınıza bağlı gerçek bir gönderici e-posta adresi oluşturun. Hostingin PHP `mail()` gönderimine izin verdiğini doğrulayın. E-posta teslim edilebilirliği ekranında alan adının SPF/DKIM kayıtlarını kontrol edin. Bu sürüm PHP'nin hosting e-posta servisini kullanır; ayrı SMTP kullanıcı/parolası istemez.

Mevcut `.env` dosyanızın sonuna aşağıdaki alanları ekleyin. Örnek adres yerine oluşturduğunuz gerçek adresi yazın:

```dotenv
MAIL_ENABLED=1
MAIL_FROM=gercek-gonderici@alanadiniz.com
OPERATOR_NAME="Gerçek kişi veya şirket unvanınız"
OPERATOR_ADDRESS="Gerçek işletmeci adresiniz"
PRIVACY_EMAIL=gercek-iletisim@alanadiniz.com
BACKUP_RETENTION="Gerçek yedek saklama süreniz"
```

Gönderici henüz hazır değilse `MAIL_ENABLED=0` bırakın. Bu durumda parola yenileme e-postası ve e-posta doğrulama gönderilemez. Hazır olmayan özellik için kullanıcıya e-posta teslim edildiği iddiası yapılmaz.

Gerçek bir test hesabıyla “Parolamı unuttum” ve “Doğrulama bağlantısı gönder” işlemlerini deneyin. Gelen kutusu ve spam klasörünü kontrol edin. E-posta servisinin mesajı kabul etmesi, teslim garantisi değildir. Gönderim kabul edilmezse özel `storage/app.log` dosyasında `ACCOUNT_MAIL_NOT_ACCEPTED` görülür; parola veya bağlantı loga yazılmaz.

İşletmeci ve veri talepleri için gerçek iletişim bilgilerini doldurun. Veri kullanımı sayfasını gerçek işletim politikanızla karşılaştırarak hukuki incelemeye verin; oluşturulan teknik açıklama tek başına hukuki yeterlilik garantisi değildir.

## 5. Bakım, yedek ve son kontroller

- cPanel Cron Jobs ile `bin/maintenance.php` dosyasını her gece çalıştırın. Doğru PHP 8.3/8.4 CLI yolunu hostingten öğrenin; örnek uygulama yolu `/home/tabsoft1/public_html/verilex/bin/maintenance.php`.
- Bakım süresi dolmuş bağlantıları, geçici güvenlik kayıtlarını, 90 günü aşmış işlem kayıtlarını ve eski oturumları temizler. Cron çalışmıyorsa süreler dolsa da fiziksel temizlik gecikir. Bu görev yedek almaz.
- Otomatik veritabanı/dosya yedeğini etkinleştirin, saklama süresini belirleyin ve ayrı test ortamında geri yüklemeyi deneyin.
- Terminal erişiminde `php bin/doctor.php` ile PHP/eklenti/izin/DB/şema kontrolleri yapılabilir. Araç salt okunurdur ve sırları yazdırmaz.
- Canlıda `.env`, `storage/app.log`, `app/Database.php` ve `bin/doctor.php` adreslerinin herkese kapalı kaldığını doğrulayın.
- Bir misafir analizi, ikinci analizde giriş isteği, kayıt/giriş, belge silme, parola yenileme ve uzman erişimini kaldırma akışlarını gerçek sitede deneyin.
- İlk kurulum bitmişse `.env` içindeki INSTALL_TOKEN değerini ve sunucudaki `install.php` dosyasını kaldırın.

## Kullanıcı/işletmeci kararı gerekenler

- Bağımsız uzmanlarca etiketlenen, farklı sektörlerden gerçekçi ve kişisel verilerden arındırılmış bir değerlendirme veri seti hazırlanmalı. Sentetik regresyon testleri hukuki doğruluk ölçümü değildir.
- PDF/DOCX doğrudan yükleme ve tek tıklamalı sunucu PDF üretimi bu değişikliğin kapsamına eklenmedi. Mevcut `.txt`/yapıştırma, JSON indirme ve tarayıcıdan PDF'ye yazdırma çalışır.
- Kütüphane ağındaki FortiGuard “Not Rated” engeli uygulama koduyla kalkmaz. Alan adı değerlendirme talebi veya kurumun ağ yöneticisinden izin gerekir.
