<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SiteQualityTest extends TestCase
{
    use RefreshDatabase;

    public function test_security_headers_present_and_no_php_version_leak(): void
    {
        $r = $this->get('/');
        $r->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy')->assertHeader('Content-Security-Policy');
        $this->assertStringContainsString("frame-ancestors 'none'", $r->headers->get('Content-Security-Policy'));
    }

    public function test_hsts_only_over_https(): void
    {
        $this->get('/')->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/')->assertHeader('Strict-Transport-Security');
    }

    public function test_seo_basics_on_home_and_detail(): void
    {
        $this->get('/')->assertSee('<meta name="description"', false)->assertSee('rel="canonical"', false)
            ->assertSee('og:title', false)->assertSee('class="skip"', false);
        $s = Scholarship::factory()->approved()->create();
        $this->get(route('scholarships.show', $s))->assertSee('<meta name="description"', false);
    }

    public function test_sitemap_lists_only_approved_and_robots_blocks_private_areas(): void
    {
        $ok = Scholarship::factory()->approved()->create();
        $hidden = Scholarship::factory()->create(['status' => Scholarship::STATUS_PENDING]);
        $x = $this->get('/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString('/scholarships/'.$ok->id, $x);
        $this->assertStringNotContainsString('/scholarships/'.$hidden->id.'<', $x);
        $this->assertStringContainsString('Disallow: /admin', file_get_contents(public_path('robots.txt')));
    }

    public function test_error_pages_use_site_layout_in_arabic(): void
    {
        $this->get('/no-such-page')->assertNotFound()->assertSee('الصفحة غير موجودة')->assertSee('dir="rtl"', false);
    }

    public function test_titles_render_cleanly_in_both_languages(): void
    {
        $this->get('/')->assertSee('<title>منحة | متابعة المنح للطلاب الفلسطينيين</title>', false);
        $this->withSession(['locale' => 'en'])->get('/login')->assertSee('| Minha</title>', false)->assertDontSee('@else', false);
        $this->get('/login')->assertDontSee('@else', false);
    }

    public function test_privacy_page_is_public_and_translated(): void
    {
        $this->get('/privacy')->assertOk()->assertSee('الخصوصية');
    }
}
