<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Round01A11yTest extends TestCase
{
    use RefreshDatabase;

    public function test_lt_marks_english_on_arabic_pages_and_escapes(): void
    {
        app()->setLocale('ar');
        $this->assertStringContainsString('lang="en"', (string) lt('Open to all nationalities'));
        $this->assertStringNotContainsString('lang="en"', (string) lt('مفتوحة للجميع'));
        $this->assertStringContainsString('&lt;b&gt;', (string) lt('<b>x</b> text words'));
        app()->setLocale('en');
        $this->assertStringNotContainsString('lang="en"', (string) lt('Open to all'));
    }

    public function test_nav_has_label_and_current_page_marker(): void
    {
        $this->get('/scholarships')->assertSee('aria-label="القائمة الرئيسية"', false)->assertSee('aria-current="page"', false);
    }

    public function test_auth_forms_have_autocomplete_hints(): void
    {
        $this->get('/login')->assertSee('autocomplete="username"', false)->assertSee('autocomplete="current-password"', false);
        $this->get('/register')->assertSee('autocomplete="new-password"', false)->assertSee('autocomplete="email"', false);
    }

    public function test_errors_and_flash_are_announced(): void
    {
        $this->post('/login', [])->assertSessionHasErrors();
        $this->from('/login')->followingRedirects()->post('/login', [])->assertSee('role="alert"', false);
        $u = User::factory()->create();
        $this->actingAs($u)->from(route('profile.edit'))->followingRedirects()
            ->put(route('profile.update'), ['average_percent' => 50])->assertSee('role="status"', false);
    }

    public function test_english_rules_text_on_arabic_detail_is_marked(): void
    {
        $s = Scholarship::factory()->approved()->create(['nationality_rules' => 'Open to Palestinian students only']);
        $this->get(route('scholarships.show', $s))->assertSee('<span lang="en" dir="ltr">Open to Palestinian students only</span>', false);
    }
}
