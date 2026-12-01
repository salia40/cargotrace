<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class ExternalApiService
{
    /**
     * Ambil cuaca terkini, prakiraan 3 hari, dan zona waktu lokasi (Open-Meteo API).
     */
    public function getLocationWeather(float $latitude, float $longitude): array
    {
        $cacheKey = "weather_{$latitude}_{$longitude}";

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($latitude, $longitude) {
            try {
                $response = Http::timeout(5)
                    ->retry(1, 200)
                    ->get('https://api.open-meteo.com/v1/forecast', [
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'current' => 'temperature_2m,relative_humidity_2m,wind_speed_10m,precipitation,weather_code',
                        'daily' => 'weather_code,temperature_2m_max,temperature_2m_min',
                        'timezone' => 'auto',
                        'forecast_days' => 4,
                    ]);

                if ($response->failed() || empty($response->json('current'))) {
                    return ['available' => false, 'message' => 'Data cuaca tidak tersedia.'];
                }

                $data = $response->json();
                $current = $data['current'];
                $daily = $data['daily'] ?? [];

                $forecast = [];
                if (!empty($daily['time'])) {
                    for ($i = 1; $i < min(4, count($daily['time'])); $i++) {
                        $forecast[] = [
                            'date' => $daily['time'][$i],
                            'max' => round($daily['temperature_2m_max'][$i] ?? 0),
                            'min' => round($daily['temperature_2m_min'][$i] ?? 0),
                            'code' => $daily['weather_code'][$i] ?? 0,
                        ];
                    }
                }

                return [
                    'available' => true,
                    'timezone' => $data['timezone'] ?? 'UTC',
                    'utc_offset_seconds' => $data['utc_offset_seconds'] ?? 0,
                    'temperature_c' => round($current['temperature_2m'] ?? 0),
                    'humidity' => $current['relative_humidity_2m'] ?? 0,
                    'windspeed_kmh' => round($current['wind_speed_10m'] ?? 0),
                    'precipitation' => $current['precipitation'] ?? 0,
                    'weather_code' => $current['weather_code'] ?? 0,
                    'forecast' => $forecast,
                    'note' => 'Weather is contextual information only; it is not evidence of a predicted delay.',
                ];
            } catch (Throwable $e) {
                Log::warning('Weather API error: ' . $e->getMessage());
                return ['available' => false, 'message' => 'Koneksi API cuaca terputus.'];
            }
        });
    }

    /**
     * Kurs mata uang terhadap IDR (open.er-api.com, tanpa API key).
     * Sukses di-cache 1 jam, kegagalan hanya 5 menit supaya cepat pulih.
     */
    public function getExchangeRates(): array
    {
        $cached = Cache::get('cargotrace_idr_rates_v2');
        if ($cached) {
            return $cached;
        }

        try {
            $response = Http::timeout(6)->get('https://open.er-api.com/v6/latest/IDR');

            if ($response->successful() && $response->json('result') === 'success' && ! empty($response->json('rates'))) {
                $toIdr = [];
                foreach ($response->json('rates') as $code => $val) {
                    if ($val > 0) {
                        $toIdr[$code] = round(1 / $val, 2);
                    }
                }

                $updated = $response->json('time_last_update_utc');
                $result = [
                    'available' => true,
                    'offline' => false,
                    'source' => 'open.er-api.com',
                    'updated_at' => $updated
                        ? Carbon::parse($updated)->timezone(config('app.timezone'))->format('d M Y, H:i')
                        : now()->format('d M Y, H:i'),
                    'rates_to_idr' => $toIdr,
                ];

                Cache::put('cargotrace_idr_rates_v2', $result, now()->addHour());

                return $result;
            }
        } catch (Throwable $e) {
            Log::warning('Currency API error: '.$e->getMessage());
        }

        $fallback = [
            'available' => true,
            'offline' => true,
            'source' => 'data contoh (offline)',
            'updated_at' => 'offline - data contoh',
            'rates_to_idr' => [
                'IDR' => 1, 'USD' => 16250.00, 'SGD' => 12100.00, 'EUR' => 17650.00,
                'JPY' => 108.50, 'CNY' => 2245.00, 'GBP' => 20600.00, 'AUD' => 10550.00, 'AED' => 4425.00,
            ],
        ];
        Cache::put('cargotrace_idr_rates_v2', $fallback, now()->addMinutes(5));

        return $fallback;
    }

    /**
     * Berita nyata (dengan gambar) dari RSS media resmi, tanpa API key.
     * Urutan: RSS per kategori -> gambar og:image dari halaman artikel (jika RSS tidak punya gambar)
     * -> Google News RSS (tanpa gambar) -> contoh berita offline.
     */
    public function getLogisticsNews(): array
    {
        $cached = Cache::get('cargotrace_news_v3');
        if ($cached) {
            return $cached;
        }

        $items = [];
        $seen = [];
        $memo = $this->cachedFeeds(); // semua feed diambil paralel (maks ~6 detik), di-cache 15 menit

        foreach ($this->newsFeeds() as $category => $feeds) {
            $items = array_merge($items, $this->collectCategory($category, $feeds, 3, $seen, $memo));
        }

        $items = $this->fillMissingImages($items);

        // Kategori yang kosong: coba Google News RSS (teks saja)
        $google = [
            'Logistik' => ['q' => 'logistik pelabuhan pengiriman kargo', 'hl' => 'id', 'gl' => 'ID', 'ceid' => 'ID:id'],
            'Transportasi' => ['q' => 'container shipping freight rates', 'hl' => 'en-US', 'gl' => 'US', 'ceid' => 'US:en'],
            'Ekonomi' => ['q' => 'ekspor impor perdagangan', 'hl' => 'id', 'gl' => 'ID', 'ceid' => 'ID:id'],
            'Dunia' => ['q' => 'global supply chain trade', 'hl' => 'en-US', 'gl' => 'US', 'ceid' => 'US:en'],
        ];
        $have = array_count_values(array_column($items, 'category'));
        // Jika tidak ada satu pun server yang merespons (internet mati), jangan buang waktu mencoba lagi.
        $anyResponse = false;
        foreach ($memo as $m) {
            if (str_starts_with((string) $m['status'], 'HTTP')) {
                $anyResponse = true;
                break;
            }
        }
        foreach ($google as $category => $params) {
            if (! $anyResponse) {
                break;
            }
            if (($have[$category] ?? 0) > 0) {
                continue;
            }
            foreach ($this->fetchNewsRss($params, $category, 3) as $item) {
                if (! isset($seen[$item['title']])) {
                    $seen[$item['title']] = true;
                    $items[] = $item;
                }
            }
        }

        if ($items) {
            Cache::put('cargotrace_news_v3', $items, now()->addMinutes(30));

            return $items;
        }

        $fallback = $this->fallbackNews();
        Cache::put('cargotrace_news_v3', $fallback, now()->addMinutes(5));

        return $fallback;
    }

    /** Dipakai perintah `php artisan cargotrace:news-check` untuk melihat status tiap sumber berita. */
    public function diagnoseFeeds(): array
    {
        $memo = $this->fetchAllFeeds();
        $rows = [];
        foreach ($this->newsFeeds() as $category => $feeds) {
            foreach ($feeds as $feed) {
                $res = $memo[$feed['url']];
                $rows[] = [
                    'category' => $category,
                    'url' => $feed['url'],
                    'status' => $res['status'],
                    'items' => count($res['items']),
                    'images' => count(array_filter($res['items'], fn ($i) => ! empty($i['image']))),
                ];
            }
        }

        return $rows;
    }

    /** Ambil semua feed sekaligus (paralel) agar dashboard tidak macet saat internet lambat/mati. */
    private function fetchAllFeeds(): array
    {
        $urls = [];
        foreach ($this->newsFeeds() as $feeds) {
            foreach ($feeds as $feed) {
                $urls[$feed['url']] = true;
            }
        }
        $urls = array_keys($urls);
        $memo = [];

        try {
            $responses = Http::pool(function (Pool $pool) use ($urls) {
                foreach ($urls as $i => $url) {
                    $pool->as((string) $i)
                        ->connectTimeout(3)
                        ->timeout(6)
                        ->withHeaders([
                            'User-Agent' => 'Mozilla/5.0 (CargoTrace)',
                            'Accept' => 'application/rss+xml, application/xml, text/xml, */*',
                        ])->get($url);
                }
            });

            foreach ($urls as $i => $url) {
                $r = $responses[(string) $i] ?? null;

                if ($r instanceof Response) {
                    if ($r->failed()) {
                        $memo[$url] = ['ok' => false, 'status' => 'HTTP '.$r->status(), 'items' => []];
                        continue;
                    }
                    $items = function_exists('simplexml_load_string') ? $this->parseFeed($r->body()) : [];
                    $memo[$url] = [
                        'ok' => count($items) > 0,
                        'status' => function_exists('simplexml_load_string') ? 'HTTP '.$r->status() : 'ekstensi PHP simplexml tidak aktif',
                        'items' => $items,
                    ];
                } else {
                    $msg = $r instanceof Throwable ? $r->getMessage() : 'tidak ada respons';
                    Log::warning("News feed gagal ({$url}): ".$msg);
                    $memo[$url] = ['ok' => false, 'status' => mb_substr($msg, 0, 120), 'items' => []];
                }
            }
        } catch (Throwable $e) {
            Log::warning('News feed pool error: '.$e->getMessage());
            foreach ($urls as $url) {
                $memo[$url] = ['ok' => false, 'status' => mb_substr($e->getMessage(), 0, 120), 'items' => []];
            }
        }

        return $memo;
    }

    /** Hasil semua feed, di-cache supaya pencarian dan dashboard tidak mengambil ulang. */
    private function cachedFeeds(): array
    {
        $cached = Cache::get('cargotrace_feeds_v1');
        if ($cached) {
            return $cached;
        }

        $memo = $this->fetchAllFeeds();
        $anyItems = false;
        foreach ($memo as $m) {
            if (! empty($m['items'])) {
                $anyItems = true;
                break;
            }
        }
        Cache::put('cargotrace_feeds_v1', $memo, $anyItems ? now()->addMinutes(15) : now()->addMinutes(2));

        return $memo;
    }

    /**
     * Cari berita berdasarkan kata kunci.
     * 1) Cocokkan dengan semua artikel dari feed media (bergambar).
     * 2) Jika masih sedikit, lengkapi dengan hasil pencarian Google News RSS (tanpa gambar).
     */
    public function searchNews(string $query): array
    {
        $query = trim(mb_substr($query, 0, 80));
        if (mb_strlen($query) < 2) {
            return [];
        }

        $cacheKey = 'cargotrace_news_q_'.md5(mb_strtolower($query));
        if ($cached = Cache::get($cacheKey)) {
            return $cached;
        }

        $needle = mb_strtolower($query);
        $memo = $this->cachedFeeds();
        $local = [];

        foreach ($this->newsFeeds() as $category => $feeds) {
            foreach ($feeds as $feed) {
                foreach ($memo[$feed['url']]['items'] ?? [] as $item) {
                    if (isset($local[$item['title']])) {
                        continue;
                    }
                    if (str_contains(mb_strtolower($item['title'].' '.$item['summary']), $needle)) {
                        $local[$item['title']] = [
                            'ts' => $item['time']?->getTimestamp() ?? 0,
                            'category' => $category,
                            'title' => $item['title'],
                            'summary' => $item['summary'],
                            'source' => $feed['source'],
                            'time' => $item['time'] ? $item['time']->timezone(config('app.timezone'))->format('d M Y, H:i') : '',
                            'url' => $item['url'],
                            'image' => $item['image'],
                            'offline' => false,
                        ];
                    }
                }
            }
        }

        usort($local, fn ($a, $b) => $b['ts'] <=> $a['ts']);
        $local = $this->fillMissingImages(array_slice($local, 0, 8));

        $results = $local;

        if (count($results) < 8) {
            $seen = array_column($results, 'title', 'title');
            foreach ([
                ['q' => $query, 'hl' => 'id', 'gl' => 'ID', 'ceid' => 'ID:id'],
                ['q' => $query, 'hl' => 'en-US', 'gl' => 'US', 'ceid' => 'US:en'],
            ] as $params) {
                foreach ($this->fetchNewsRss($params, 'Pencarian', 8) as $item) {
                    if (! isset($seen[$item['title']]) && count($results) < 12) {
                        $seen[$item['title']] = true;
                        $results[] = $item;
                    }
                }
            }
        }

        $results = array_values(array_filter($results, fn ($i) => str_starts_with((string) ($i['url'] ?? ''), 'http')));
        foreach ($results as &$r) {
            unset($r['ts']);
        }
        unset($r);

        if ($results) {
            Cache::put($cacheKey, $results, now()->addMinutes(10));
        }

        return $results;
    }

    private function newsFeeds(): array
    {
        $logistics = ['logistik', 'pelabuhan', 'kargo', 'kontainer', 'ekspor', 'impor', 'pengiriman', 'kapal',
            'bea cukai', 'tol laut', 'distribusi', 'pelayaran', 'ekspedisi', 'perdagangan'];

        return [
            'Logistik' => [
                ['url' => 'https://www.antaranews.com/rss/ekonomi.xml', 'source' => 'ANTARA News', 'keywords' => $logistics],
                ['url' => 'https://www.freightwaves.com/news/feed', 'source' => 'FreightWaves', 'keywords' => []],
            ],
            'Transportasi' => [
                ['url' => 'https://gcaptain.com/feed/', 'source' => 'gCaptain', 'keywords' => []],
                ['url' => 'https://splash247.com/feed/', 'source' => 'Splash247', 'keywords' => []],
            ],
            'Ekonomi' => [
                ['url' => 'https://www.cnbcindonesia.com/news/rss', 'source' => 'CNBC Indonesia', 'keywords' => []],
                ['url' => 'https://www.antaranews.com/rss/ekonomi.xml', 'source' => 'ANTARA News', 'keywords' => []],
            ],
            'Dunia' => [
                ['url' => 'https://feeds.bbci.co.uk/news/business/rss.xml', 'source' => 'BBC News', 'keywords' => []],
                ['url' => 'https://www.theguardian.com/business/rss', 'source' => 'The Guardian', 'keywords' => []],
            ],
        ];
    }

    private function collectCategory(string $category, array $feeds, int $limit, array &$seen, array &$memo): array
    {
        $candidates = [];

        foreach ($feeds as $feed) {
            $memo[$feed['url']] ??= $this->fetchFeed($feed['url']);
            $items = $memo[$feed['url']]['items'];
            if (! $items) {
                continue;
            }

            usort($items, fn ($a, $b) => ($b['time']?->getTimestamp() ?? 0) <=> ($a['time']?->getTimestamp() ?? 0));

            $keywords = $feed['keywords'] ?? [];
            $matched = $rest = [];
            foreach ($items as $item) {
                if (! $keywords || $this->matchesKeywords($item['title'].' '.$item['summary'], $keywords)) {
                    $matched[] = $item;
                } else {
                    $rest[] = $item;
                }
            }

            foreach (array_merge($matched, $rest) as $item) {
                $item['source'] = $feed['source'];
                $candidates[] = $item;
            }
        }

        $picked = [];
        foreach ($candidates as $item) {
            if (isset($seen[$item['title']])) {
                continue;
            }
            $seen[$item['title']] = true;
            $picked[] = [
                'category' => $category,
                'title' => $item['title'],
                'summary' => $item['summary'],
                'source' => $item['source'],
                'time' => $item['time'] ? $item['time']->timezone(config('app.timezone'))->format('d M Y, H:i') : '',
                'url' => $item['url'],
                'image' => $item['image'],
                'offline' => false,
            ];
            if (count($picked) >= $limit) {
                break;
            }
        }

        return $picked;
    }

    private function matchesKeywords(string $text, array $keywords): bool
    {
        $text = mb_strtolower($text);
        foreach ($keywords as $kw) {
            if (str_contains($text, $kw)) {
                return true;
            }
        }

        return false;
    }

    /** Ambil dan baca satu feed RSS. */
    public function fetchFeed(string $url): array
    {
        try {
            if (! function_exists('simplexml_load_string')) {
                return ['ok' => false, 'status' => 'ekstensi PHP simplexml tidak aktif', 'items' => []];
            }

            $response = Http::timeout(8)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (CargoTrace)',
                    'Accept' => 'application/rss+xml, application/xml, text/xml, */*',
                ])->get($url);

            if ($response->failed()) {
                Log::warning("News feed gagal ({$url}): HTTP ".$response->status());

                return ['ok' => false, 'status' => 'HTTP '.$response->status(), 'items' => []];
            }

            $items = $this->parseFeed($response->body());

            return ['ok' => count($items) > 0, 'status' => 'HTTP '.$response->status(), 'items' => $items];
        } catch (Throwable $e) {
            Log::warning("News feed error ({$url}): ".$e->getMessage());

            return ['ok' => false, 'status' => $e->getMessage(), 'items' => []];
        }
    }

    private function parseFeed(string $body): array
    {
        libxml_use_internal_errors(true);
        $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA);
        if (! $xml || ! isset($xml->channel->item)) {
            return [];
        }

        $out = [];
        foreach ($xml->channel->item as $item) {
            $title = trim(html_entity_decode(strip_tags((string) $item->title), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            $link = trim((string) $item->link);
            if ($title === '' || $link === '') {
                continue;
            }

            $descRaw = (string) $item->description;
            $encoded = (string) $item->children('http://purl.org/rss/1.0/modules/content/')->encoded;
            $media = $item->children('http://search.yahoo.com/mrss/');

            $image = null;
            foreach (['thumbnail', 'content'] as $tag) {
                if ($image) {
                    break;
                }
                foreach ($media->{$tag} as $m) {
                    $u = (string) $m->attributes()->url;
                    $type = (string) $m->attributes()->type;
                    $medium = (string) $m->attributes()->medium;
                    if ($u && ($tag === 'thumbnail' || $medium === 'image' || str_starts_with($type, 'image') || preg_match('/\.(jpe?g|png|webp)/i', $u))) {
                        $image = $u;
                        break;
                    }
                }
            }
            if (! $image && isset($item->enclosure)) {
                $u = (string) $item->enclosure['url'];
                $type = (string) $item->enclosure['type'];
                if ($u && (str_starts_with($type, 'image') || preg_match('/\.(jpe?g|png|webp)/i', $u))) {
                    $image = $u;
                }
            }
            if (! $image && preg_match('/<img[^>]+src=["\']([^"\']+)["\']/i', $descRaw.' '.$encoded, $m)) {
                $image = html_entity_decode($m[1]);
            }

            $summary = trim(preg_replace('/\s+/', ' ', html_entity_decode(strip_tags($descRaw), ENT_QUOTES | ENT_HTML5, 'UTF-8')));
            if (mb_strlen($summary) > 150) {
                $summary = rtrim(mb_substr($summary, 0, 150)).'…';
            }

            $time = null;
            try {
                $time = Carbon::parse((string) $item->pubDate);
            } catch (Throwable $e) {
            }

            $out[] = [
                'title' => $title,
                'url' => $link,
                'image' => $this->cleanImageUrl($image),
                'summary' => $summary,
                'time' => $time,
            ];
        }

        return $out;
    }

    private function cleanImageUrl(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        $url = trim($url);
        if (str_starts_with($url, '//')) {
            $url = 'https:'.$url;
        }

        return str_starts_with($url, 'http') ? $url : null;
    }

    /** Untuk berita tanpa gambar di RSS: ambil og:image dari halaman artikel (paralel, di-cache bersama berita). */
    private function fillMissingImages(array $items): array
    {
        $missing = [];
        foreach ($items as $i => $item) {
            if (empty($item['image']) && ! empty($item['url'])) {
                $missing[$i] = $item['url'];
            }
        }
        if (! $missing) {
            return $items;
        }

        try {
            $responses = Http::pool(function (Pool $pool) use ($missing) {
                foreach ($missing as $i => $url) {
                    $pool->as((string) $i)->timeout(5)->withHeaders(['User-Agent' => 'Mozilla/5.0 (CargoTrace)'])->get($url);
                }
            });

            foreach ($missing as $i => $url) {
                $r = $responses[(string) $i] ?? null;
                if (! $r instanceof Response || ! $r->ok()) {
                    continue;
                }
                $html = substr($r->body(), 0, 200000);
                if (preg_match('/<meta[^>]+property=["\']og:image["\'][^>]+content=["\']([^"\']+)["\']/i', $html, $m)
                    || preg_match('/<meta[^>]+content=["\']([^"\']+)["\'][^>]+property=["\']og:image["\']/i', $html, $m)) {
                    $items[$i]['image'] = $this->cleanImageUrl(html_entity_decode($m[1]));
                }
            }
        } catch (Throwable $e) {
            Log::warning('News og:image error: '.$e->getMessage());
        }

        return $items;
    }

    /** Cadangan terakhir: Google News RSS (tanpa gambar). */
    private function fetchNewsRss(array $params, string $category, int $limit): array
    {
        try {
            $response = Http::timeout(6)
                ->withHeaders(['User-Agent' => 'Mozilla/5.0 (CargoTrace)'])
                ->get('https://news.google.com/rss/search', $params);

            if ($response->failed()) {
                return [];
            }

            $xml = @simplexml_load_string($response->body());
            if (! $xml || ! isset($xml->channel->item)) {
                return [];
            }

            $out = [];
            foreach ($xml->channel->item as $item) {
                $title = trim((string) $item->title);
                $source = trim((string) $item->source);

                if (($pos = strrpos($title, ' - ')) !== false) {
                    $source = $source ?: trim(substr($title, $pos + 3));
                    $title = trim(substr($title, 0, $pos));
                }

                $out[] = [
                    'category' => $category,
                    'title' => $title,
                    'summary' => '',
                    'source' => $source ?: 'Google News',
                    'time' => Carbon::parse((string) $item->pubDate)->timezone(config('app.timezone'))->format('d M Y, H:i'),
                    'url' => (string) $item->link,
                    'image' => null,
                    'offline' => false,
                ];

                if (count($out) >= $limit) {
                    break;
                }
            }

            return $out;
        } catch (Throwable $e) {
            Log::warning("Google News RSS error ({$category}): ".$e->getMessage());

            return [];
        }
    }

    private function fallbackNews(): array
    {
        $rows = [
            ['Logistik', 'Digitalisasi pelabuhan dorong efisiensi bongkar muat kontainer'],
            ['Transportasi', 'Jadwal pelayaran Asia-Eropa disesuaikan akibat cuaca musiman'],
            ['Ekonomi', 'Volume pengiriman kargo komoditas unggulan tumbuh positif'],
            ['Dunia', 'Standar kepabeanan baru diterapkan pada koridor perdagangan internasional'],
        ];

        return array_map(fn ($r) => [
            'category' => $r[0], 'title' => $r[1], 'summary' => 'Tidak dapat terhubung ke sumber berita. Periksa koneksi internet.',
            'source' => 'Berita contoh (offline)', 'time' => now()->format('d M Y'), 'url' => null, 'image' => null, 'offline' => true,
        ], $rows);
    }
}
