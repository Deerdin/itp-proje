# VeriLex — bağımsız uzman etiketleme yönergesi

Bu çalışma **24 kurgusal metinde, sekiz bilgi başlığının metindeki açıklığını** değerlendiren bir pilottur. Metinler yapay zekâ desteğiyle geliştirme/test amacıyla hazırlanmıştır. Gerçek müşteri veya hasta verisi içermez. Sonuçlar gerçek dünya başarımı veya hukuki uygunluk belgesi olarak sunulamaz.

## Çalışma biçimi

1. Size verilen `degerlendirme.csv` dosyasının bir kopyasını oluşturun. UTF-8 kodlama ve noktalı virgül ayırıcıyı koruyun. Excel/LibreOffice ile açabilirsiniz.
2. Diğer uzmanın formuna ve model tahminlerine bakmadan çalışın. Size yalnızca kendi uzman klasörünüz verilmelidir.
3. `vaka_id`, `sektor`, `kriter`, `kriter_basligi` ve `metin` alanlarını değiştirmeyin. Bir vaka sekiz satırda, her kriter için bir kez yer alır.
4. Her satırda `etiket`, `gerekce`, `kanit`, `uzman_kodu` alanlarını doldurun. Aynı formda aynı takma uzman kodunu kullanın; örneğin E01. Ad, diploma veya kişisel iletişim bilgilerini forma eklemeyin. Uzmanlığın ve bağımsızlığın doğrulanmasını işletmeci ayrı kayıtta yapar.
5. Başka sistemlerden puan veya etiket üretmeyin. Emin olunmayan yorumu gerekçede belirtin. Örneğin metin kendi içinde çelişkiliyse bunu açıkça yazın.
6. Tamamlanan kopyayı işletmeciye iletin. Dolu formlar ve değerlendirme sonuçları proje deposuna/halka açık alana konulmamalıdır; `storage/expert-reviews` gibi özel bir dizinde tutulmalıdır.

## Etiketler

- `found`: İlgili bilgi metinde açık, somut ve kapsamı anlaşılır biçimde yer alıyor. Bu, anlatılan işlemenin gerçekten yapıldığını veya hukuken doğru olduğunu onaylamak değildir.
- `partial`: Konuya değinilmiş ancak bilgi genel, eksik, belirsiz, çelişkili veya bağlamı yetersiz. Kısmi etiketi, uzmanın değerlendirmeyi yarım bıraktığı anlamına gelmez.
- `missing`: Metinde bu bilgiye ilişkin kullanılabilir açıklama bulunmuyor. Bir bilginin açıklanmadığını söylemek açıklamanın kendisi sayılmaz.

Her etiket için **10–2.000 karakterlik gerekçe** yazın. `found` ve `partial` için `kanit` alanına metinden aynen kısa bir bölüm kopyalayın. Kanıt yazılım tarafından metinle karşılaştırılır. Yokluk gerekçesinde `kanit` boş bırakılabilir. Bir satırı boş bırakmak değerlendirmeyi eksik yapar; otomatik başarı puanı üretilmez.

## Kriterler

Aydınlatma kapsamında kimlik, amaç, aktarım, toplama yöntemi, hukuki sebep ve ilgili kişi hakları değerlendirilir. Çerçevenin kaynağı [KVKK aydınlatma yükümlülüğü açıklaması](https://www.kvkk.gov.tr/Icerik/2033/Aydinlatma-Yukumlulugu-) ve [ilgili Tebliğ](https://www.kvkk.gov.tr/Icerik/4132/aydinlatma-yukumlulugunun-yerine-getirilmesinde-uyulacak-usul-ve-esaslar-hakkinda-teblig)dir. Aşağıdaki kontrol soruları bu proje için hazırlanmış etiketleme çerçevesidir.

| Kriter kodu | İncelenecek bilgi |
| --- | --- |
| identity | Veri sorumlusunun hangi kişi/kuruluş olduğu açık mı? Gereken temsilci bilgisinin bağlamı anlaşılır mı? Genel “şirketimiz” ifadesi ile açık kimliği ayırın. |
| purpose | İşlenecek verilerin somut işleme amaçları anlaşılır mı? Genel hizmet geliştirme ifadelerini, açık faaliyet ve amaç ilişkisiyle karıştırmayın. |
| transfer | Alıcı grupları ve paylaşım amaçları açıklanıyor mu? Aktarım olmadığı beyanının kapsamını değerlendirin; yalnızca yurt dışı aktarımının reddi tüm aktarımların reddi değildir. |
| collection | Verilerin elde edildiği kanal ve yöntem anlaşılır mı? Yalnızca “kanuna uygun toplama” ifadesi ile açıklanmış bir yöntemi ayırın. |
| legal | İşleme için ileri sürülen hukuki neden ve faaliyete bağlantısı açıklanıyor mu? Genel mevzuat atfını somut gerekçeden ayırın. Dayanağın gerçek uygulamaya uygunluğuna ilişkin ek hukuki yorumu gerekçede ayrıca belirtin. |
| rights | İlgili kişinin hakları anlaşılır biçimde açıklanmış mı? Sadece madde numarası, kısmi hak listesi ve kapsamlı açıklamayı ayırın. |
| contact | Başvuru için kullanılabilir somut kanal var mı? Bu, uygulamanın tamamlayıcı kontrolüdür. |
| retention | Saklama süresi/belirleme ölçütü ve süre sonundaki işlem anlaşılır mı? Bu, uygulamanın tamamlayıcı kontrolüdür. |

Son iki başlık, altı çekirdek kriterin puanına eklenmez. Bir başlığın eksikliği tek başına genel hukuki uygunsuzluk sonucu olarak yorumlanmamalıdır. Kurgusal şirket adının gerçekte mevcut olup olmadığını araştırmayın; yalnızca verilen metni değerlendirin. Şüpheli hukuki beyanı dış gerçeklikle doğrulanmış kabul etmeyin.

## Uzmanlar arası uyuşmazlık

İki uzman bağımsız formlarını tamamladıktan sonra etiket uyuşması ve Cohen kappa hesaplanır. Farklı etiketler için gerekçeleri içeren bir hakem formu hazırlanır. Üçüncü bir uzman bu formu doldurur. Uyuşmazlıklar çözülmeden genel model başarı ölçümü açıklanmaz. Tek sınıfa yığılma nedeniyle kappa matematiksel olarak tanımsızsa sonuç `null` olur; otomatik 1 kabul edilmez.

Model tahminleri değerlendirmeden önce dondurulur. Başarı ölçümü bu sabit tahminlerle yapılır; model sonradan değişse bile eski sonucun kaynağı izlenebilir. Bu pilot, daha sonra kişisel verileri temizlenmiş gerçek metinlerle genişletilmelidir.
