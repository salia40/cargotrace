<?php

namespace App\Console\Commands;

use App\Services\ExternalApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class NewsCheck extends Command
{
    protected $signature = 'cargotrace:news-check';

    protected $description = 'Cek status tiap sumber berita (RSS) dan muat ulang cache berita';

    public function handle(ExternalApiService $service): int
    {
        $this->info('Memeriksa sumber berita...');

        foreach ($service->diagnoseFeeds() as $row) {
            $this->line(sprintf('[%s] %s -> %s, %d berita, %d bergambar',
                $row['category'], $row['url'], $row['status'], $row['items'], $row['images']));
        }

        Cache::forget('cargotrace_news_v3');
        Cache::forget('cargotrace_feeds_v1');
        $news = $service->getLogisticsNews();

        $this->newLine();
        $this->info(count($news).' berita dimuat, '.count(array_filter($news, fn ($n) => ! empty($n['image']))).' di antaranya bergambar.');

        return self::SUCCESS;
    }
}
