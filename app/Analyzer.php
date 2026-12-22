<?php
declare(strict_types=1);
final class Analyzer
{
    public const VERSION = 'baseline-tr-3.0';
    public static function criteria(): array
    {
        return [
            'identity' => ['title'=>'Veri sorumlusunun kimliği','basis'=>'KVKK m.10/1-a','kind'=>'Çekirdek','weight'=>18,
                'groups'=>['veri\s+sorumlu|sorumlu\s+sıfatıyla','(?:anonim\s+şirket|limited\s+şirket|\ba\.?ş\.?(?=\s|$|[,;)])|\bltd\.?(?=\s|$|[,;)])|üniversitesi|belediyesi|derneği)'],
                'advice'=>'Veri sorumlusunun açık unvanını ve varsa temsilcisinin kimliğini belirtin.'],
            'purpose' => ['title'=>'Kişisel veri işleme amaçları','basis'=>'KVKK m.10/1-b','kind'=>'Çekirdek','weight'=>18,
                'groups'=>['ama[çc]|maksat|işlenmekte|işlenir|işleme','sipariş|teslimat|fatura|istihdam|sözleşme|eğitim|müşteri\s+(?:ilişki|hizmet)|üyelik|bordro|ödeme|muhasebe|randevu|sağlık\s+hizmet|burs|işe\s+alım|satış|pazarlama|talep\s+ve\s+şik[aâ]yet|kredi\s+başvuru|hesap\s+aç|bankacılık|muayene|tedavi|öğrenci\s+kayıt|sınav|teknik\s+destek|hesap\s+güvenli|ziyaretçi\s+güvenli'],
                'advice'=>'İşlenen veri kategorilerini somut ve belirli işleme amaçlarıyla ilişkilendirin.'],
            'transfer' => ['title'=>'Aktarım ve alıcı grupları','basis'=>'KVKK m.10/1-c','kind'=>'Çekirdek','weight'=>18,
                'groups'=>['aktar|paylaş','kargo|tedarikçi|iş\s+orta|yetkili\s+(?:kamu|kurum)|hizmet\s+sağlayıcı|aktarılma[zm]|paylaşılma[zm]','amac|ama[çc]|için|üzere'],
                'advice'=>'Aktarım yapılan alıcı gruplarını ve aktarım amaçlarını açıklayın; aktarım yoksa açıkça belirtin.'],
            'collection' => ['title'=>'Kişisel veri toplama yöntemi','basis'=>'KVKK m.10/1-ç','kind'=>'Çekirdek','weight'=>13,
                'groups'=>['toplan|topla[nm]|elde\s+edil|temin\s+edil','\bform|internet\s+site|web\s+site|elektronik|fizik[iî]|otomatik|çağrı\s+merkezi|mobil\s+uygulama|e-posta|çerez|kamera|anket|mülakat'],
                'advice'=>'Verilerin hangi kanallardan ve hangi yöntemlerle toplandığını belirtin.'],
            'legal' => ['title'=>'İşlemenin hukuki sebebi','basis'=>'KVKK m.10/1-ç','kind'=>'Çekirdek','weight'=>15,
                'groups'=>['hukuki\s+(?:sebe[pb]|dayanak)|kanun.{0,30}(?:5|6)\b|(?:5|6)\.?\s*(?:inci\s+|ıncı\s+)?madde','sözleşme|hukuki\s+yükümlülük|meşru\s+menfaat|açık\s+rıza|kanunlarda\s+(?:açıkça\s+)?öngörül'],
                'advice'=>'Her işleme amacı için uygun hukuki sebebi somutlaştırın; yalnızca kanuna genel atıf yapmakla yetinmeyin.'],
            'rights' => ['title'=>'İlgili kişinin hakları','basis'=>'KVKK m.10/1-d ve m.11','kind'=>'Çekirdek','weight'=>18,
                'groups'=>['11\.?\s*(?:inci\s+)?madde|madde\s*11|haklar|hak(?:kınız|kına)','işlenip\s+işlenmedi|bilgi\s+talep','düzeltil|silin|itiraz|zarar'],
                'advice'=>'Kanunun 11. maddesindeki hakları erişilebilir ve anlaşılır biçimde açıklayın.'],
            'contact' => ['title'=>'Başvuru kanalı','basis'=>'Tamamlayıcı kontrol','kind'=>'Destekleyici','weight'=>0,
                'groups'=>['başvur|talep.{0,20}ilet','[\w.+-]+@[\w.-]+\.[a-z]{2,}|kep\s+adres|posta\s+adres'],
                'advice'=>'İlgili kişi başvuruları için somut ve erişilebilir bir iletişim kanalı sunun.'],
            'retention' => ['title'=>'Saklama ve imha bilgisi','basis'=>'Tamamlayıcı kontrol','kind'=>'Destekleyici','weight'=>0,
                'groups'=>['sakla|muhafaza|saklan','süre|yıl|sona\s+er|imha|sili[nm]|anonim'],
                'advice'=>'Saklama süresini veya belirleme ölçütlerini ve süre sonunda uygulanacak işlemi açıklayın.'],
        ];
    }
    public static function run(string $text): array
    {
        $sentences = self::sentences($text);
        $results = []; $score = 0.0;
        foreach (self::criteria() as $key => $criterion) {
            $bestHits = 0; $evidence = []; $issues = []; $negatedEvidence = []; $transferDenied = false; $transferAffirmed = false;
            $groupCount = count($criterion['groups']);
            foreach (self::contexts($text,$sentences,$key) as $index => $sentence) {
                $normalized = self::normalize($sentence);
                if (!self::matches($criterion['groups'][0], $normalized)) continue;
                $context = $sentence;
                // Continue a stated subject only through an explicit reference, not through arbitrary document-wide words.
                $next = ''; // Section contexts are explicit; do not borrow unrelated following sentences.
                if (self::matches('^(?:bu (?:veri|bilgi|amaç|işlem|kapsam)|söz konusu|bunlar)', self::normalize($next))) {
                    $context .= ' ' . $next;
                }
                $normalized = self::normalize($context);
                if (self::matches('belirtilme(?:miş|mekte)|açıklanma(?:mış|makta)|yer verilme(?:miş|mekte)|tanınma(?:mış|makta)|hak.{0,20}(?:yoktur|bulunmamaktadır)', $normalized) || self::negativeClaim($key, $normalized)) {
                    $negatedEvidence[] = $sentence;
                    $issues[] = 'Metin bu bilginin açıklanmadığını veya bir hakkın tanınmadığını belirtiyor; olumlu kanıt sayılmadı.';
                    continue;
                }
                $hits = 0;
                foreach ($criterion['groups'] as $pattern) if (self::matches($pattern, $normalized)) $hits++;
                if($key==='identity' && self::namedPerson($context)) $hits=$groupCount;
                if ($key === 'transfer' && self::matches('(?:aktarıl(?:maz|mamaktadır|mayacaktır|mıyor)|paylaşıl(?:maz|mamaktadır|mayacaktır|mıyor)|aktarım.{0,12}yapılma(?:z|maktadır|yacaktır))', $normalized)) {
                    $hits = $groupCount; $transferDenied = true;
                    $issues[] = 'Aktarım yapılmadığına ilişkin açık beyan bulundu; fiilî durum uzman tarafından doğrulanmalıdır.';
                }
                if ($key === 'transfer' && !self::matches('(?:aktarıl(?:maz|mamaktadır|mayacaktır|mıyor)|paylaşıl(?:maz|mamaktadır|mayacaktır|mıyor)|aktarım.{0,12}yapılma(?:z|maktadır|yacaktır))', $normalized)) $transferAffirmed = true;
                if ($key === 'purpose' && self::matches('hizmet.{0,20}geliştir|deneyim.{0,20}iyileştir|her türlü|çeşitli amaç', $normalized) && $hits < $groupCount) {
                    $issues[] = 'Genel amaç ifadeleri somut işleme amacının yerine sayılmadı.';
                }
                if ($key === 'retention' && !self::matches('\d+\s*(?:yıl|ay|gün)|yasal|mevzuat|kanun|amac.{0,30}(?:gerek|süre)|amaç.{0,30}(?:gerek|süre)', $normalized)) {
                    $hits = min($hits, 1);
                    $issues[] = 'Somut süre veya saklama süresini belirleyen bir ölçüt açıkça bulunamadı.';
                }
                if ($key === 'legal' && $hits === $groupCount && !self::matches('sözleşme.{0,30}(?:kurul|ifa)|hukuki yükümlülük|meşru menfaat|kanunlarda.{0,20}öngörül|açık rıza', $normalized)) {
                    $hits = min($hits, $groupCount - 1);
                    $issues[] = 'Hukuki sebep adı var; dayanağın somut koşulu bu bağlamda açık değil.';
                }
                if(self::matches('belirtilmeli|açıklanmalı|sunulmalı|tanınmalı|işlenmeli|aktarılmalı|aktarılmamalı|toplanmalı', $normalized)) {
                    $hits=min($hits,$groupCount-1);$issues[]='Gereklilik veya öneri bildiren ifade, gerçekleşen uygulamanın tam açıklaması sayılmadı.';
                }
                $bestHits = max($bestHits, $hits);
                $evidence[] = ['text'=>$context,'hits'=>$hits];
            }
            if (($negatedEvidence && $bestHits) || ($transferDenied && $transferAffirmed)) {
                $bestHits = min($bestHits, $groupCount - 1);
                $issues[] = 'Aynı konu hakkında olumlu ve olumsuz beyanlar bulundu. Kapsamları farklı olabilir; uzman incelemesi gerekir.';
                foreach ($negatedEvidence as $sentence) $evidence[] = ['text'=>$sentence,'hits'=>0];
            }
            usort($evidence, fn(array $a, array $b): int => $b['hits'] <=> $a['hits']);
            $ratio = $bestHits / $groupCount;
            $score += $criterion['weight'] * $ratio;
            if (!$evidence && $negatedEvidence) $evidence = array_map(fn($sentence)=>['text'=>$sentence,'hits'=>0],$negatedEvidence);
            $status = $ratio >= 1 ? 'found' : ($bestHits ? 'partial' : 'missing');
            $results[$key] = [
                'title'=>$criterion['title'],'basis'=>$criterion['basis'],'kind'=>$criterion['kind'],
                'weight'=>$criterion['weight'],'status'=>$status,'matched_groups'=>$bestHits,'total_groups'=>$groupCount,
                'evidence'=>array_values(array_unique(array_column(array_slice($evidence,0,4),'text'))),
                'checks'=>$key==='rights'?self::rightsChecks(implode(' ',array_column($evidence,'text'))):[],
                'issues'=>array_values(array_unique($issues)),'advice'=>$criterion['advice'],
            ];
        }
        preg_match_all('/[\p{L}\p{N}]+(?:[’\x{0027}][\p{L}]+)?/u', $text, $words);
        $count = count($words[0]);
        $average = round($count/max(1,count($sentences)),1);
        $warnings = [];
        if ($average > 25) $warnings[] = 'Ortalama cümle uzunluğu 25 kelimeyi aşıyor. Uzun cümleleri bölerek anlaşılabilirliği artırın.';
        if (self::matches('gerektiğinde|gerekli görüldüğünde|her türlü|ilgili üçüncü kişi|çeşitli amaç',self::normalize($text))) {
            $warnings[] = 'Belirsiz kapsam bildiren ifadeler bulundu. Amaçları, koşulları ve alıcı gruplarını somutlaştırın.';
        }
        if (self::matches('aydınlatma.{0,80}(?:kabul etmiş|rıza vermiş)|(?:okuyarak|okumanızla).{0,60}rıza',self::normalize($text))) {
            $warnings[] = 'Aydınlatmanın okunmasıyla rıza verildiğini ima eden bir ifade bulundu. Aydınlatma ve açık rıza süreçlerini uzmanla ayrı değerlendirin.';
        }
        if ($results['rights']['status']==='partial') $warnings[] = 'Haklara ilişkin genel atıf yeterli ayrıntı içermeyebilir. İlgili kişi haklarını metinde açıklayın.';
        $rights=$results['rights']['checks'];
        if($results['rights']['status']!=='missing' && count(array_filter($rights,fn($c)=>$c['found']))<count($rights)) $warnings[]='İlgili kişi haklarının bazı başlıkları bu yöntemle ayrı ayrı doğrulanamadı. Kriter ayrıntısındaki kontrol listesini inceleyin.';
        return ['version'=>self::VERSION,'score'=>(int)round($score),'criteria'=>$results,'warnings'=>$warnings,
            'metrics'=>['words'=>$count,'sentences'=>count($sentences),'average_sentence'=>$average,
                'long_sentences'=>count(array_filter($sentences,fn($s)=>preg_match_all('/[\p{L}\p{N}]+/u',$s)>25)),
                'reading_minutes'=>max(1,(int)ceil($count/200))],
            'method'=>'Cümle bağlamında konu işareti, somut açıklama, olumsuz beyan ve belirsizlik kontrolleri. Belge genelindeki ilgisiz kelimeler birleştirilmez.',
            'notice'=>'Kural tabanlı kapsam taramasıdır. Örüntü eşleşmesi hukuki yeterlilik veya KVKK uyumluluğu kanıtı değildir. Uzman incelemesi gerekir.'];
    }
    private static function contexts(string $text,array $sentences,string $key): array
    {
        $headings=[
            'identity'=>'veri sorumlusu(?:nun kimliği)?|veri sorumlusu ve temsilcisi',
            'purpose'=>'(?:kişisel )?veri(?:lerin)? işleme amaçları|işleme amaçları|kişisel verilerin işlenme amaçları',
            'transfer'=>'(?:kişisel )?veri(?:lerin)? aktarımı|aktarım ve alıcı grupları|alıcı grupları|verilerin aktarılması',
            'collection'=>'(?:kişisel )?veri(?:lerin)? toplama yöntemi|toplama yöntemleri|verilerin toplanma yöntemleri',
            'legal'=>'hukuki sebepler|hukuki sebep|işlemenin hukuki sebebi|hukuki dayanak',
            'rights'=>'ilgili kişinin hakları|ilgili kişi hakları|haklarınız|haklar',
            'contact'=>'başvuru kanalları|başvuru yöntemi|başvuru ve iletişim',
            'retention'=>'saklama ve imha|saklama süresi|saklama süreleri',
        ];
        $lines=preg_split('/\R/u',$text)?:[];$out=$sentences;
        foreach($lines as $i=>$line) {
            $heading=preg_replace('/^\s*(?:\d+[.)-]?\s*|[-•]\s*)/u','',trim($line));
            $heading=rtrim(self::normalize($heading)," :\t");
            if(!self::matches('^(?:'.$headings[$key].')$',$heading)) continue;
            $parts=[];$length=0;
            for($j=$i+1;$j<count($lines) && $j<=$i+10;$j++) {
                $next=trim($lines[$j]);
                if($next===''){if($parts)break;continue;}
                $candidate=rtrim(self::normalize(preg_replace('/^\s*(?:\d+[.)-]?\s*|[-•]\s*)/u','',$next))," :\t");
                if(self::matches('^(?:'.implode('|',$headings).')$',$candidate) || (mb_strlen($next)<100 && str_ends_with($next,':'))) break;
                if(($length+=mb_strlen($next))>1800)break;
                $parts[]=$next;
            }
            if($parts) $out[]=trim($line).' '.implode(' ',$parts);
        }
        return array_values(array_unique($out));
    }
    private static function namedPerson(string $text): bool
    {
        if(!preg_match('/[Vv][Ee][Rr][İiIı]\s+[Ss][Oo][Rr][Uu][Mm][Ll][Uu][Ss][Uu]\s*:?\s+([\p{Lu}][\p{L}’\x{0027}-]{1,}(?:\s+[\p{Lu}][\p{L}’\x{0027}-]{1,}){1,3})(?=\s+olarak|\s+sıfatıyla|[.,;]|$)/u',$text,$match)) return false;
        return !self::matches('başvuru|kimlik|kişisel|haklar|iletişim|belirtil|bilgileri|yapmalıdır',self::normalize($match[1]));
    }
    private static function rightsChecks(string $text): array
    {
        $text=self::normalize($text);$checks=[];
        foreach([
            'Verilerin işlenip işlenmediğini öğrenme'=>'işlenip\\s+işlenmedi|işlenme.{0,20}öğren',
            'İşlenmişse bilgi talep etme'=>'bilgi\\s+talep',
            'İşleme amacını ve amacına uygun kullanımı öğrenme'=>'amacına\\s+uygun|işleme\\s+amacını',
            'Aktarılan üçüncü kişileri bilme'=>'aktarıldığı.{0,35}(?:kişi|öğren)|üçüncü\\s+kişileri',
            'Eksik veya yanlış verilerin düzeltilmesini isteme'=>'düzeltil',
            'Koşulları oluştuğunda silme veya yok etme isteme'=>'silin|yok\\s+edil',
            'Düzeltme ve silmenin alıcılara bildirilmesini isteme'=>'bildiril',
            'Otomatik analizle aleyhe sonuca itiraz etme'=>'otomatik.{0,100}(?:aleyh|itiraz)|aleyh.{0,60}itiraz',
            'Kanuna aykırı işleme nedeniyle zararın giderilmesini isteme'=>'zarar.{0,50}(?:gider|tazmin)',
        ] as $title=>$pattern) $checks[]=['title'=>$title,'found'=>self::matches($pattern,$text)];
        return $checks;
    }
    private static function negativeClaim(string $key, string $text): bool
    {
        // A denial is not evidence of a positive declaration. No-transfer statements are
        // deliberately handled separately, because they can be valid scope statements.
        $patterns = [
            'identity' => 'değil(?:dir)?\b|kimli.{0,20}(?:yok|bulunma)',
            'purpose' => 'işlenme(?:z|mektedir|yecek)|işlenmiyor|ama[çc].{0,35}(?:yoktur|belirsiz|bulunma)',
            'collection' => 'toplanma(?:z|maktadır)|toplanmıyor|elde\s+edilme(?:z|mektedir)|temin\s+edilme(?:z|mektedir)',
            'legal' => 'dayanma(?:z|maktadır)|hukuki.{0,35}(?:yoktur|bulunma)|değildir',
            'rights' => 'hakk.{0,35}(?:yoktur|bulunma)|edemez|yapamaz',
            'contact' => 'başvur.{0,25}(?:yapılamaz|edilemez)|iletilemez',
            'retention' => 'saklanma(?:z|maktadır)|muhafaza\s+edilme(?:z|mektedir)',
        ];
        return isset($patterns[$key]) && self::matches($patterns[$key], $text);
    }
    private static function matches(string $pattern, string $text): bool
    {
        return (bool)preg_match('~'.$pattern.'~u',$text);
    }
    private static function sentences(string $text): array
    {
        $protected = preg_replace_callback('/\b(?:A\.Ş\.|Ltd\.|Şti\.|Dr\.|Prof\.|Doç\.|m\.)/iu', fn($match)=>str_replace('.',"\u{E000}",$match[0]),trim($text));
        $protected = preg_replace('/(\d+)\.(?=\s*(?:madde|inci|ıncı|uncu|üncü))/iu', '$1'."\u{E000}", $protected);
        $parts = preg_split('/(?<=[.!?])\s+(?=[\p{L}“"(])|(?<=;)\s+|\R+/u',$protected,-1,PREG_SPLIT_NO_EMPTY) ?: [];
        return array_map(fn($part)=>str_replace("\u{E000}",'.',$part),$parts);
    }
    private static function normalize(string $text): string
    {
        return mb_strtolower(str_replace(['İ','I'],['i','ı'],$text),'UTF-8');
    }
}
