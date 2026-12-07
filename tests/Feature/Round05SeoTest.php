<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Round05SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_robots_txt_has_absolute_sitemap_and_does_not_block_noindex_pages(): void
    {
        $t = $this->get('/robots.txt')->assertOk()->getContent();
        $this->assertStringContainsString('Sitemap: http', $t);
        $this->assertStringNotContainsString('Disallow: /login', $t);
        $this->assertStringContainsString('Disallow: /admin', $t);
    }

    public function test_sitemap_has_lastmod_for_verified_listings(): void
    {
        Scholarship::factory()->approved()->create(['last_verified_at' => '2026-12-01']);
        $this->get('/sitemap.xml')->assertOk()->assertSee('<lastmod>2026-12-01</lastmod>', false);
    }

    public function test_auth_pages_and_logged_in_pages_are_noindex_but_public_ones_are_not(): void
    {
        $this->get('/login')->assertSee('noindex', false);
        $this->get('/register')->assertSee('noindex', false);
        $this->get('/scholarships')->assertDontSee('noindex', false);
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertSee('noindex', false);
    }

    public function test_listing_has_valid_jsonld_and_og_image(): void
    {
        $s = Scholarship::factory()->approved()->create(['title_en' => 'A </script> "quoted"', 'title_ar' => 'منحة']);
        $html = $this->get(route('scholarships.show', $s))->assertOk()->assertSee('og.png', false)->getContent();
        preg_match('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $j = json_decode($m[1] ?? '', true);
        $this->assertIsArray($j);
        $this->assertSame('https://schema.org', $j['@context']);
        $this->assertFileExists(public_path('og.png'));
    }
}
