# VeriLex iyileştirme doğrulaması — 17 Kasım 2026

## Uygulanan değişiklikler

- Cümle başlangıcındaki büyük/küçük harfin skoru değiştirmesi ve açık olumsuz beyanların olumlu sayılması düzeltildi. Kanun madde numaraları ile şirket kısaltmaları korundu. Çelişkiler inceleme uyarısı ve kısmi bulgu üretir.
- Parola yenileme ve e-posta doğrulama: amaçla sınırlı, süreli, tek kullanımlık, yalnızca hash'i saklanan bağlantılar. Bağlantıyı GET ile açmak hesapta değişiklik yapmaz; CSRF korumalı POST gerekir.
- Profil/parola güncelleme, diğer oturumları kapatma, parola doğrulamalı JSON veri indirme ve açık onaylı hesap silme. Son yönetici hesabı silinemez.
- Metinler varsayılan olarak özel. Kullanıcı talebi ve uzman ataması gerekir. İzin geri alındığında metin erişimi ve yeni değerlendirme yazma kapanır.
- İnceleme kuyruğu durum filtresi, sayfalama, atomik üstlenme ve sekiz kriter sonrası tamamlanma. Uzman karar değişiklikleri korunur; raporda son 50 değişiklik görünür.
- Yönetici rol değişiklikleri, uzman erişimi ve hesap güvenliği işlemleri için belge/parola içermeyen işlem kayıtları.
- Kayıtlı kullanıcılara hesap bazlı istek sınırı; anonim giriş/kayıt/kurtarma uçlarına ek ağ sınırı. Tarayıcı çerezi sıfırlanarak misafir kotasının aşılması teknik sınır olarak devam eder.
- Raporlarda öncelikli düzenleme listesi; karşılaştırmada paragraf değişiklikleri ve yöntem farklılığı uyarısı.
- Mobilde daha kısa tanıtım ve üç sütun istatistik. Metin taslağı için ayrılma uyarısı; hassas metin localStorage'a yazılmaz.
- Sürümlü eklemeli şema, yönetici doğrulamalı yükseltme ekranı, özel loglarda güvenli tanı kodları, salt okunur CLI ortam kontrolü.
- E-posta/işletmeci yapılandırması, bakım temizliği ve GitHub Actions kontrol iş akışı.

## Çalıştırılan kontroller

| Grup | Kontrol | Ortam |
| --- | ---: | --- |
| Uygulama ve DB | 44 | İzole SQLite ve MariaDB |
| Hesap/yetki güvenliği | 39 | İzole SQLite ve MariaDB |
| Analiz regresyonu | 33 | 27 sentetik vaka; DB bağımsız |
| Temel HTTP | 58 | İzole SQLite ve MariaDB |
| Hesap HTTP | 35 | İzole SQLite ve MariaDB; yerel test e-posta kutusu |
| Eski şemadan web yükseltme | 12 | Eski şemalı ayrı SQLite; mevcut hesap ve belgeler |

PHP sözdizimi ve JavaScript sözdizimi kontrol edildi. Esas test çalışmaları PHP 8.5.6 ile yapıldı; yerel XAMPP PHP 8.0 üzerinde analiz ve güvenlik testleri de geçti. Canlı ortamın asgari sürümü 8.2 olarak korundu. CI PHP 8.2/8.3/8.4 ve MySQL 8 için hazırlandı; GitHub'da bu yeni iş akışı henüz çalıştırılmadı.

Tarayıcıda 1440×900 masaüstü hesap/rapor, 390×844 mobil analiz/hesap ve 320×568 giriş/kayıt ekranları incelendi. 320×568 giriş/kayıtta yatay ve dikey taşma görülmedi. Gerçek cihaz ekran klavyesi veya büyütülmüş yazıyla her durumun sığacağı iddia edilmez; erişilebilirlik için gerektiğinde iç kaydırma korunur.

Testler kurgusal veri ve geçici veritabanı kullandı. Gerçek SMTP/PHP mail teslimi, cPanel dosya kuralları, canlı web sunucusu, yedek geri yükleme ve bağımsız uzman etiketli analiz doğruluğu bu sonuçlarla doğrulanmış sayılmaz.
