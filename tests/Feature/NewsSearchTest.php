<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NewsSearchTest extends TestCase
{
    use RefreshDatabase;

    private function fakeFeed(): void
    {
        $rss = '<?xml version="1.0"?><rss version="2.0" xmlns:media="http://search.yahoo.com/mrss/"><channel><title>Fake</title>'
            .'<item><title>Pelabuhan Tanjung Priok catat rekor bongkar muat</title><link>https://example.com/a</link>'
            .'<description>Arus kontainer meningkat</description><pubDate>Mon, 30 Nov 2026 10:00:00 +0000</pubDate>'
            .'<media:thumbnail url="https://example.com/a.jpg"/></item>'
            .'<item><title>Harga minyak dunia naik</title><link>https://example.com/b</link>'
            .'<description>Pasar energi</description><pubDate>Mon, 30 Nov 2026 09:00:00 +0000</pubDate></item>'
            .'</channel></rss>';

        $empty = '<?xml version="1.0"?><rss version="2.0"><channel><title>Google</title></channel></rss>';

        // Google News (fallback search) returns nothing here, so only the media feeds are tested.
        Http::fake([
            'news.google.com/*' => Http::response($empty, 200),
            '*' => Http::response($rss, 200),
        ]);
        Cache::flush();
    }

    public function test_guest_cannot_search_news(): void
    {
        $this->getJson('/news/search?q=pelabuhan')->assertUnauthorized();
    }

    public function test_query_is_validated(): void
    {
        $this->actingAs(User::factory()->create())
            ->getJson('/news/search?q=a')
            ->assertStatus(422)->assertJsonValidationErrors(['q']);
    }

    public function test_search_returns_matching_articles_with_images(): void
    {
        $this->fakeFeed();

        $response = $this->actingAs(User::factory()->create())
            ->getJson('/news/search?q=pelabuhan')
            ->assertOk()
            ->assertJsonStructure(['query', 'count', 'items' => [['title', 'url', 'source', 'image']]]);

        $titles = collect($response->json('items'))->pluck('title');
        $this->assertTrue($titles->contains('Pelabuhan Tanjung Priok catat rekor bongkar muat'));
        $this->assertFalse($titles->contains('Harga minyak dunia naik'));
        $this->assertSame('https://example.com/a.jpg', $response->json('items.0.image'));
    }

    public function test_dashboard_has_news_search_box(): void
    {
        $this->fakeFeed();

        $this->actingAs(User::factory()->operator()->create())->get('/dashboard')
            ->assertOk()->assertSee('Cari berita');
    }
}
