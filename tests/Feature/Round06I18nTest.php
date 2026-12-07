<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Round06I18nTest extends TestCase
{
    use RefreshDatabase;

    public function test_language_switcher_declares_target_language(): void
    {
        $this->get('/')->assertSee('lang="en" hreflang="en"', false);
        $this->get('/lang/en');
        $this->get('/')->assertSee('lang="ar" hreflang="ar"', false)->assertSee('dir="ltr"', false);
    }

    public function test_english_pages_have_no_arabic_ui_text_except_switcher(): void
    {
        $this->get('/lang/en');
        foreach (['/', '/login', '/register', '/scholarships', '/privacy'] as $p) {
            $html = $this->get($p)->getContent();
            $html = preg_replace('#<a [^>]*hreflang="ar"[^>]*>.*?</a>#su', '', $html);
            $this->assertDoesNotMatchRegularExpression('/[\x{0600}-\x{06FF}]/u', strip_tags($html), "Arabic leak on $p in English mode");
        }
    }

    public function test_checkbox_touch_target_css(): void
    {
        $this->assertStringContainsString('input[type=checkbox]{width:22px', file_get_contents(public_path('css/minha.css')));
    }
}
