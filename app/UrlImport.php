<?php
declare(strict_types=1);

final class UrlImport
{
    private const MAX_BYTES = 2097152; // 2 MB HTML limit
    private const MAX_REDIRECTS = 3;

    /**
     * Fetches a web page (and follows a discovered KVKK/aydınlatma link on homepages)
     * and returns extracted text in the same shape as DocumentImport::read().
     */
    public static function fetch(string $rawUrl): array
    {
        if (!function_exists('curl_init')) {
            throw new DomainException('Bu sunucuda URL okuma (cURL) etkin değil. Metni kopyalayıp yapıştırabilirsiniz.');
        }

        $url = self::validateUrl($rawUrl);
        $response = self::httpGet($url);

        if ($response['content_type'] === 'text/plain') {
            return self::plainResult($response['body'], $response['url'], [
                'Web adresinden düz metin alındı. Analizden önce içeriği kontrol edin.',
            ]);
        }

        $extracted = self::fromHtml($response['body'], $response['url'], false);
        if (!empty($extracted['discovered_url'])) {
            $discoveredUrl = self::validateUrl($extracted['discovered_url']);
            $subResponse = self::httpGet($discoveredUrl);
            if ($subResponse['content_type'] === 'text/plain') {
                return self::plainResult($subResponse['body'], $subResponse['url'], [
                    'Girilen sayfadan KVKK bağlantısı otomatik bulundu: ' . $subResponse['url'],
                ]);
            }
            return self::fromHtml($subResponse['body'], $subResponse['url'], true);
        }

        return $extracted;
    }

    /**
     * Validates an HTTP(S) URL and blocks private, loopback, and reserved IP targets (SSRF protection).
     */
    public static function validateUrl(string $rawUrl, bool $resolveDns = true): string
    {
        $url = trim($rawUrl);
        if ($url === '' || strlen($url) > 2048) {
            throw new DomainException('Geçerli bir web adresi (URL) girin.');
        }
        if (!preg_match('~^[a-z][a-z0-9+.-]*://~i', $url)) {
            $url = 'https://' . $url;
        }
        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            throw new DomainException('Geçerli bir web adresi (URL) girin.');
        }
        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            throw new DomainException('Yalnızca http:// veya https:// web adresleri desteklenir.');
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            throw new DomainException('Kullanıcı bilgisi içeren web adresleri desteklenmez.');
        }

        $host = strtolower(rtrim($parts['host'], '.'));
        if ($host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local') || str_ends_with($host, '.internal')) {
            throw new DomainException('Yerel veya iç ağ adreslerine erişilemez.');
        }

        $ipCandidate = trim($host, '[]');
        if (filter_var($ipCandidate, FILTER_VALIDATE_IP) !== false) {
            if (!self::isPublicIp($ipCandidate)) {
                throw new DomainException('Yerel veya özel IP adreslerine erişilemez.');
            }
        } elseif ($resolveDns) {
            $ips = self::resolveHostIps($host);
            if (!$ips) {
                throw new DomainException('Web adresi çözümlenemedi. Alan adını kontrol edin.');
            }
            foreach ($ips as $ip) {
                if (!self::isPublicIp($ip)) {
                    throw new DomainException('Güvenlik nedeniyle iç ağa yönlenen adreslere erişilemez.');
                }
            }
        }

        return $url;
    }

    /**
     * Extracts readable KVKK text from HTML, and optionally suggests a discovered KVKK link.
     */
    public static function fromHtml(string $html, string $url, bool $isDiscovered = false): array
    {
        $html = self::ensureUtf8($html);
        $dom = self::loadDom($html);

        $title = '';
        $titleNodes = $dom->getElementsByTagName('title');
        if ($titleNodes->length > 0) {
            $title = trim(preg_replace('/\s+/u', ' ', $titleNodes->item(0)->textContent));
        }

        $discovered = null;
        if (!$isDiscovered) {
            $discovered = self::findKvkkLink($dom, $url);
        }

        $text = self::extractReadableText($dom);
        $lower = mb_strtolower($text, 'UTF-8');
        $hasKvkkSignals = str_contains($lower, 'aydınlatma')
            || str_contains($lower, 'kişisel veri')
            || str_contains($lower, 'kvkk')
            || str_contains($lower, '6698');

        if ($discovered !== null && (!$hasKvkkSignals || mb_strlen($text, 'UTF-8') < 450)) {
            return ['discovered_url' => $discovered];
        }

        $warnings = [];
        if ($isDiscovered) {
            $warnings[] = 'Girilen adresten KVKK/aydınlatma bağlantısı otomatik bulundu: ' . $url;
        } else {
            $warnings[] = 'Metin web sayfasından çekildi (' . $url . '). Menü veya ek metinler için analizden önce kontrol edin.';
        }

        if (mb_strlen($text, 'UTF-8') < 60) {
            throw new DomainException('Sayfadan yeterli metin çıkarılamadı. Site içeriği JavaScript ile yükleniyor olabilir; metni kopyalayıp yapıştırabilirsiniz.');
        }

        if (mb_strlen($text, 'UTF-8') > DocumentImport::MAX_TEXT) {
            $text = trim(mb_substr($text, 0, DocumentImport::MAX_TEXT - 500, 'UTF-8'));
            $warnings[] = 'Sayfa metni 100.000 karakter sınırına sığacak şekilde kısaltıldı.';
        }

        if ($title === '') {
            $host = parse_url($url, PHP_URL_HOST) ?: 'Web sayfası';
            $title = $host . ' aydınlatma metni';
        }

        return [
            'title' => mb_substr($title, 0, 150, 'UTF-8'),
            'content' => $text,
            'characters' => mb_strlen($text, 'UTF-8'),
            'warnings' => $warnings,
        ];
    }

    /**
     * Finds the strongest KVKK / aydınlatma metni link in a parsed HTML document.
     */
    public static function findKvkkLink(DOMDocument $dom, string $baseUrl): ?string
    {
        $baseHost = strtolower((string)(parse_url($baseUrl, PHP_URL_HOST) ?? ''));
        $bestUrl = null;
        $bestScore = 0;

        foreach ($dom->getElementsByTagName('a') as $anchor) {
            $href = trim($anchor->getAttribute('href'));
            if ($href === '' || str_starts_with($href, '#') || preg_match('~^(?:javascript|mailto|tel):~i', $href)) {
                continue;
            }
            $resolved = self::resolveUrl($baseUrl, $href);
            if ($resolved === null || rtrim($resolved, '/') === rtrim($baseUrl, '/')) {
                continue;
            }
            if (preg_match('~\.(?:pdf|docx?|xlsx?|png|jpe?g|zip)(?:$|\?)~i', $resolved)) {
                continue;
            }

            $linkText = mb_strtolower(trim(preg_replace('/\s+/u', ' ', $anchor->textContent)), 'UTF-8');
            $hrefLower = mb_strtolower($resolved, 'UTF-8');
            $haystack = $linkText . ' ' . $hrefLower;

            $score = 0;
            if (str_contains($haystack, 'aydınlatma') || str_contains($haystack, 'aydinlatma')) {
                $score += 10;
            }
            if (str_contains($haystack, 'kvkk')) {
                $score += 9;
            }
            if (str_contains($haystack, 'kişisel veri') || str_contains($haystack, 'kisisel-veri') || str_contains($haystack, 'kisisel_veri')) {
                $score += 7;
            }
            if (str_contains($haystack, 'gizlilik') || str_contains($haystack, 'privacy')) {
                $score += 3;
            }
            if ($score === 0) {
                continue;
            }

            $linkHost = strtolower((string)(parse_url($resolved, PHP_URL_HOST) ?? ''));
            if ($linkHost === $baseHost) {
                $score += 2;
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestUrl = $resolved;
            }
        }

        return $bestScore >= 5 ? $bestUrl : null;
    }

    private static function httpGet(string $url): array
    {
        $current = $url;
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $ch = curl_init($current);
            $body = '';
            $tooLarge = false;

            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_CONNECTTIMEOUT => 6,
                CURLOPT_TIMEOUT => 12,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTP | CURLPROTO_HTTPS,
                CURLOPT_ENCODING => '',
                CURLOPT_USERAGENT => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) VeriLex-KVKK/1.0',
                CURLOPT_HTTPHEADER => [
                    'Accept: text/html,application/xhtml+xml,text/plain;q=0.9,*/*;q=0.8',
                    'Accept-Language: tr-TR,tr;q=0.9,en;q=0.8',
                ],
                CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$body, &$tooLarge): int {
                    if (strlen($body) + strlen($chunk) > self::MAX_BYTES) {
                        $tooLarge = true;
                        return 0;
                    }
                    $body .= $chunk;
                    return strlen($chunk);
                },
            ]);

            $ok = curl_exec($ch);
            $errno = curl_errno($ch);
            $status = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
            $contentType = strtolower((string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE));
            $redirect = (string)curl_getinfo($ch, CURLINFO_REDIRECT_URL);
            curl_close($ch);

            if ($tooLarge) {
                throw new DomainException('Sayfa boyutu 2 MB sınırını aşıyor.');
            }
            if (!$ok && $errno !== 0) {
                throw new DomainException('Web sayfasına bağlanılamadı. Adresi ve bağlantınızı kontrol edin.');
            }

            if ($status >= 300 && $status < 400 && $redirect !== '') {
                $next = self::resolveUrl($current, $redirect);
                if ($next === null) {
                    throw new DomainException('Geçersiz yönlendirme adresi.');
                }
                $current = self::validateUrl($next);
                continue;
            }

            if ($status === 403 || $status === 429) {
                throw new DomainException('Bu site otomatik erişime izin vermiyor (HTTP ' . $status . '). Metni kopyalayıp yapıştırabilirsiniz.');
            }
            if ($status >= 400 || $status === 0) {
                throw new DomainException('Web sayfası açılamadı (HTTP ' . $status . '). Bağlantıyı kontrol edin.');
            }

            $mime = trim(explode(';', $contentType)[0]);
            if ($mime === 'application/pdf') {
                throw new DomainException('Bu bağlantı doğrudan bir PDF dosyasına gidiyor. Dosyayı indirip "Belge yükle" bölümünden açabilirsiniz.');
            }
            if ($mime !== '' && !in_array($mime, ['text/html', 'application/xhtml+xml', 'text/plain'], true)) {
                throw new DomainException('Bu bağlantı okunabilir bir web sayfası döndürmüyor (' . $mime . ').');
            }

            return ['url' => $current, 'body' => $body, 'content_type' => $mime ?: 'text/html'];
        }

        throw new DomainException('Web sayfası çok fazla yönlendirme içeriyor.');
    }

    private static function isPublicIp(string $ip): bool
    {
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }

    private static function resolveHostIps(string $host): array
    {
        $ips = [];
        $records = @dns_get_record($host, DNS_A | DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (!empty($record['ip'])) {
                    $ips[] = $record['ip'];
                }
                if (!empty($record['ipv6'])) {
                    $ips[] = $record['ipv6'];
                }
            }
        }
        if (!$ips) {
            $v4 = @gethostbynamel($host);
            if (is_array($v4)) {
                $ips = $v4;
            }
        }
        return array_values(array_unique($ips));
    }

    private static function ensureUtf8(string $html): string
    {
        if (preg_match('/<meta[^>]+charset=["\']?\s*([a-z0-9_-]+)/i', $html, $m)) {
            $charset = strtoupper($m[1]);
            if ($charset !== 'UTF-8' && $charset !== 'UTF8') {
                $converted = @mb_convert_encoding($html, 'UTF-8', $charset);
                if (is_string($converted) && $converted !== '') {
                    return $converted;
                }
            }
        }
        if (!mb_check_encoding($html, 'UTF-8')) {
            $converted = @mb_convert_encoding($html, 'UTF-8', 'Windows-1254,ISO-8859-9,ISO-8859-1');
            if (is_string($converted) && $converted !== '') {
                return $converted;
            }
        }
        return $html;
    }

    private static function loadDom(string $html): DOMDocument
    {
        $previous = libxml_use_internal_errors(true);
        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $dom->resolveExternals = false;
            $dom->substituteEntities = false;
            $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
            return $dom;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }

    private static function extractReadableText(DOMDocument $dom): string
    {
        $xpath = new DOMXPath($dom);
        foreach ($xpath->query('//script|//style|//noscript|//svg|//iframe|//nav|//header|//footer|//aside|//form|//button') as $node) {
            $node->parentNode?->removeChild($node);
        }

        $root = null;
        foreach (['//main', '//article'] as $candidateQuery) {
            $candidates = $xpath->query($candidateQuery);
            if ($candidates && $candidates->length > 0) {
                $candidateText = trim(preg_replace('/\s+/u', ' ', $candidates->item(0)->textContent));
                if (mb_strlen($candidateText, 'UTF-8') >= 250) {
                    $root = $candidates->item(0);
                    break;
                }
            }
        }
        if ($root === null) {
            $bodies = $dom->getElementsByTagName('body');
            $root = $bodies->length > 0 ? $bodies->item(0) : $dom->documentElement;
        }
        if ($root === null) {
            return '';
        }

        $buffer = '';
        self::collectText($root, $buffer);
        $lines = array_map(static fn(string $line): string => trim(preg_replace('/[ \t]+/u', ' ', $line)), explode("\n", $buffer));
        $lines = array_values(array_filter($lines, static fn(string $line): bool => $line !== ''));
        return trim(implode("\n", $lines));
    }

    private static function collectText(DOMNode $node, string &$buffer): void
    {
        if ($node->nodeType === XML_TEXT_NODE) {
            $buffer .= $node->nodeValue;
            return;
        }
        if ($node->nodeType !== XML_ELEMENT_NODE) {
            return;
        }
        $tag = strtolower($node->nodeName);
        $block = in_array($tag, ['p', 'div', 'section', 'article', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'tr', 'blockquote'], true);
        if ($tag === 'br') {
            $buffer .= "\n";
            return;
        }
        if ($block) {
            $buffer .= "\n";
        }
        foreach ($node->childNodes as $child) {
            self::collectText($child, $buffer);
        }
        if ($block) {
            $buffer .= "\n";
        }
    }

    private static function plainResult(string $text, string $url, array $warnings): array
    {
        $text = trim(str_replace(["\r\n", "\r"], "\n", self::ensureUtf8($text)));
        if (mb_strlen($text, 'UTF-8') < 60) {
            throw new DomainException('Sayfadan yeterli metin çıkarılamadı.');
        }
        if (mb_strlen($text, 'UTF-8') > DocumentImport::MAX_TEXT) {
            $text = trim(mb_substr($text, 0, DocumentImport::MAX_TEXT - 500, 'UTF-8'));
            $warnings[] = 'Sayfa metni 100.000 karakter sınırına sığacak şekilde kısaltıldı.';
        }
        $host = parse_url($url, PHP_URL_HOST) ?: 'Web sayfası';
        return [
            'title' => mb_substr($host . ' aydınlatma metni', 0, 150, 'UTF-8'),
            'content' => $text,
            'characters' => mb_strlen($text, 'UTF-8'),
            'warnings' => $warnings,
        ];
    }

    private static function resolveUrl(string $baseUrl, string $relative): ?string
    {
        if (preg_match('~^https?://~i', $relative)) {
            return $relative;
        }
        $base = parse_url($baseUrl);
        if (!$base || empty($base['scheme']) || empty($base['host'])) {
            return null;
        }
        $scheme = $base['scheme'];
        $host = $base['host'] . (isset($base['port']) ? ':' . $base['port'] : '');
        if (str_starts_with($relative, '//')) {
            return $scheme . ':' . $relative;
        }
        if (str_starts_with($relative, '/')) {
            return $scheme . '://' . $host . $relative;
        }
        $path = $base['path'] ?? '/';
        $dir = str_ends_with($path, '/') ? $path : dirname($path) . '/';
        $dir = str_replace('\\', '/', $dir);
        return $scheme . '://' . $host . ($dir === '//' ? '/' : $dir) . ltrim($relative, './');
    }
}
