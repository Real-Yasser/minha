<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use App\Support\Countries;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_country_labels(): void
    {
        app()->setLocale('ar');
        $this->assertSame('ألمانيا', Countries::label('Germany'));
        $this->assertSame('Unlisted', Countries::label('Unlisted'));
        app()->setLocale('en');
        $this->assertSame('Germany', Countries::label('Germany'));
    }

    public function test_every_translation_key_used_in_views_exists_in_arabic(): void
    {
        $ar = json_decode(file_get_contents(base_path('lang/ar.json')), true);
        $missing = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $f) {
            if (! str_ends_with($f->getFilename(), '.blade.php')) {
                continue;
            }
            $src = file_get_contents($f->getPathname());
            preg_match_all("/__\\('((?:[^'\\\\]|\\\\.)*)'/", $src, $m);
            foreach ($m[1] as $k) {
                $k = stripslashes($k);
                if (str_ends_with($k, '.')) {
                    continue; // dynamic prefix such as level.<x>, covered by the keys below
                }
                if (! array_key_exists($k, $ar)) {
                    $missing[$k] = $f->getFilename();
                }
            }
        }
        foreach (['level.bachelor', 'level.master', 'level.phd', 'level.other', 'status.pending', 'status.approved', 'status.rejected', 'appstatus.planned', 'appstatus.preparing', 'appstatus.submitted', 'appstatus.accepted', 'appstatus.rejected'] as $k) {
            $this->assertArrayHasKey($k, $ar);
        }
        // keys that are dynamic prefixes and built at runtime are covered by their own tests
        $this->assertSame([], $missing, 'Missing Arabic translations: '.json_encode($missing, JSON_UNESCAPED_UNICODE));
    }

    public function test_every_country_has_arabic_name_and_directory_shows_it(): void
    {
        foreach (config('countries') as $en => $ar) {
            $this->assertNotSame('', trim($ar));
        }
        $s = Scholarship::factory()->make(['country' => 'Germany']);
        $s->status = 'approved';
        $s->save();
        $this->get('/scholarships')->assertSee('ألمانيا');
        $this->get('/lang/en');
        $this->get('/scholarships')->assertSee('Germany');
    }

    public function test_admin_country_and_nationality_validation_and_unknown_defaults(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $base = ['title_en' => 'A', 'title_ar' => 'ا', 'level' => 'master', 'source_url' => 'https://example.org/a'];
        $this->post('/admin/scholarships', $base + ['country' => 'Atlantis'])->assertSessionHasErrors('country');
        $this->post('/admin/scholarships', $base + ['country' => 'Italy', 'eligible_nationalities' => ['Atlantis']])->assertSessionHasErrors('eligible_nationalities.0');
        $this->post('/admin/scholarships', $base + ['country' => 'Italy', 'max_age' => '5'])->assertSessionHasErrors('max_age');
        $this->post('/admin/scholarships', $base + ['country' => 'Italy'])->assertRedirect();
        $s = Scholarship::firstOrFail();
        $this->assertNull($s->eligible_nationalities);      // empty selection = unknown
        $this->assertNull($s->min_average_percent);
        $this->assertNull($s->requires_english_proof);

        $this->put("/admin/scholarships/{$s->id}", $base + ['country' => 'Italy', 'eligible_nationalities' => ['Palestine'], 'min_average_percent' => '75', 'max_age' => '30', 'requires_english_proof' => '1', 'accepts_moi' => '0']);
        $s->refresh();
        $this->assertSame(['Palestine'], $s->eligible_nationalities);
        $this->assertSame(30, $s->max_age);
        $this->assertTrue($s->requires_english_proof);
        $this->assertFalse($s->accepts_moi);
    }
}
