# Otomatik uzman ataması ve e-posta

Kullanıcı bir analiz için uzman incelemesi istediğinde otomatik dağıtım çalışır. Paylaşılmamış analizler dağıtılmaz. Otomatik atama yalnız `expert` rolüne yapılır; yöneticiler dağılımı görebilir ancak otomatik iş almaz. Uzman kendi belgesine atanmaz.

En az açık incelemesi olan uzman seçilir. Eşitlikte toplam mevcut görev sayısı ve kullanıcı kimliği kullanılır. Başlangıçta eşit yükte iki uzmana gelen 10 talep 5/5 paylaşılır; önceden farklı iş yükleri varsa önce düşük yük dengelenir. Tamamlanan görevler açık yükten çıkar. Mevcut atamalar yeni uzman eklenince taşınmaz; yeni ve bekleyen görevler dengelenir. Uzman bulunamazsa talep bekler. Rol değişikliklerinden sonra dağıtım yeniden çalışır. Hesap silinmesi gibi durumlarda cron kalan talepleri dağıtır.

Veritabanındaki ortak kilit eşzamanlı dağıtımları sıraya alır. İzin kaldırılınca erişim ve bekleyen bildirimler kaldırılır. Atamalar ve posta servisinin kabul ettiği bildirimler işlem günlüğünde görünür. Yönetici inceleme kuyruğunda atanan uzmanı görebilir; başka uzmana atanmış belge metnini bu liste üzerinden açamaz.

## E-posta davranışı

Atamada bildirim veritabanı kuyruğuna kaydedilir. İstek tamamlandıktan sonra ilk gönderim denenir. E-postada inceleme numarası ve giriş gerektiren bağlantı vardır; belge metni, başlığı ve sahibinin bilgileri bulunmaz. Tekrarlanan paylaşım isteği yeni bildirim üretmez.

Gönderim kapalıysa bildirim bekler. Servis kabul etmezse artan bekleme süreleriyle toplam en fazla 5 deneme yapılır; sonra `failed` durumuna geçer. Kullanıcı talebi e-posta hatası yüzünden geri alınmaz. Bir worker 5 dakika süreli gönderim kilidi alır. Süreç e-posta kabulünden hemen sonra durursa sonraki denemede aynı bildirim tekrar gelebilir; harici posta servisiyle tam bir kez teslim garantisi yoktur. `sent`, PHP posta servisinin gönderimi kabul ettiğini belirtir; alıcının gelen kutusuna teslim kanıtı değildir.

## Canlıya aktarırken

Bu güncelleme **3. şema adımını** gerektirir. Önce veritabanını yedekleyin. Güncel `app/`, `index.php`, `bin/review-dispatch.php` ve gerekirse yeniden yüklenen `upgrade.php` ile mevcut yönetici hesabından veritabanı güncellemesini uygulayın. Başarıdan sonra `upgrade.php` kaldırılabilir. `.env` ve gerçek `storage/` klasörünü yerel dosyalarla değiştirmeyin.

Mevcut e-posta altyapısı PHP `mail()` kullanır. Sunucuda bunun çalışması ve aşağıdaki ayarların yapılması gerekir:

```dotenv
MAIL_ENABLED=1
MAIL_FROM=SUNUCUDA_TANIMLI_GONDERICI_ADRESI
APP_URL=https://verilex.tabsoft.com.tr
```

`MAIL_FROM` için hostingde tanımlı ve gönderime izin verilen gerçek bir e-posta adresi kullanın. Örnek yer tutucuyu aynen yapıştırmayın. Posta alan adı doğrulamasını hostingin e-posta teslim edilebilirliği ekranında kontrol edin. SMTP kullanıcı adı/parolası bu sürümde kullanılmaz; sunucu `mail()` göndermeyi desteklemiyorsa ayrıca SMTP taşıyıcısı gerekir. Yerelde gerçek gönderim yapılmadı.

cPanel Cron Jobs üzerinden dakikada bir aşağıdaki komutu çalıştırın; PHP yolu hostingin PHP 8.2+ CLI yoluyla değiştirilmelidir:

```cron
* * * * * /PHP_8_3_CLI_YOLU /home/tabsoft1/public_html/verilex/bin/review-dispatch.php >> /home/tabsoft1/verilex-dispatch.log 2>&1
```

CLI PHP ve web PHP aynı sürüm/uzantılara sahip olmalıdır. Özel `kvkk-private` kurulumunda betiğin yolunu gerçek kaynak dizinine göre uyarlayın. Cron yeni talepleri dağıtır ve bekleyen bildirimleri gönderir. Cron kurulumu ve gerçek alıcıyla teslim testi canlı ortamda ayrıca yapılmalıdır.

## Doğrulama

`php tests/review_dispatch.php`: 23 kontrol; 5/5 paylaşım, 4 paralel dağıtıcı, 10/10 yük dengesi, yinelenmeyen kuyruk, izin iptali, başka uzmanın erişememesi, kendi belgesine atanmama, kapalı/başarısız posta ve yeniden deneme. Testler yalnız geçici veritabanına ve sahte posta kutusuna yazar.
