<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectoryTest extends TestCase
{
    use RefreshDatabase;

    private function make(array $attrs = []): Scholarship
    {
        $s = Scholarship::factory()->make($attrs);
        $s->status = $attrs['status'] ?? 'approved';
        $s->save();

        return $s;
    }

    public function test_directory_is_public_and_shows_only_approved(): void
    {
        $this->make(['title_en' => 'Visible Award']);
        $this->make(['title_en' => 'Hidden Pending', 'status' => 'pending']);
        $this->make(['title_en' => 'Hidden Rejected', 'status' => 'rejected']);

        $this->get('/lang/en');
        $this->get('/scholarships')->assertOk()->assertSee('Visible Award')->assertDontSee('Hidden Pending')->assertDontSee('Hidden Rejected');
    }

    public function test_pending_scholarship_detail_is_404(): void
    {
        $p = $this->make(['status' => 'pending']);
        $this->get("/scholarships/{$p->id}")->assertNotFound();
        $a = $this->make();
        $this->get("/scholarships/{$a->id}")->assertOk()->assertSee($a->source_url);
    }

    public function test_filters_country_level_coverage_and_search(): void
    {
        $this->get('/lang/en');
        $this->make(['title_en' => 'German Master Stipend', 'country' => 'Germany', 'level' => 'master', 'covers_stipend' => true]);
        $this->make(['title_en' => 'Turkish PhD Grant', 'country' => 'Turkiye', 'level' => 'phd', 'covers_stipend' => false]);

        $this->get('/scholarships?country=Turkiye')->assertSee('Turkish PhD Grant')->assertDontSee('German Master Stipend');
        $this->get('/scholarships?level=master')->assertSee('German Master Stipend')->assertDontSee('Turkish PhD Grant');
        $this->get('/scholarships?covers[]=stipend')->assertSee('German Master Stipend')->assertDontSee('Turkish PhD Grant');
        $this->get('/scholarships?q=turkish')->assertSee('Turkish PhD Grant')->assertDontSee('German Master Stipend');
    }

    public function test_open_only_hides_past_and_undated(): void
    {
        $this->get('/lang/en');
        $this->make(['title_en' => 'Future One', 'deadline' => today()->addDays(10)]);
        $this->make(['title_en' => 'Today One', 'deadline' => today()]);
        $this->make(['title_en' => 'Past One', 'deadline' => today()->subDay()]);
        $this->make(['title_en' => 'Undated One', 'deadline' => null]);

        $this->get('/scholarships?open=1')->assertSee('Future One')->assertSee('Today One')->assertDontSee('Past One')->assertDontSee('Undated One');
    }

    public function test_sorted_by_deadline_with_undated_last(): void
    {
        $this->get('/lang/en');
        $this->make(['title_en' => 'Zeta Undated', 'deadline' => null]);
        $this->make(['title_en' => 'Beta Later', 'deadline' => today()->addDays(30)]);
        $this->make(['title_en' => 'Alpha Sooner', 'deadline' => today()->addDays(5)]);

        $this->get('/scholarships')->assertSeeInOrder(['Alpha Sooner', 'Beta Later', 'Zeta Undated']);
    }

    public function test_invalid_filters_are_rejected_and_wildcards_are_escaped(): void
    {
        $this->get('/scholarships?level=bogus')->assertSessionHasErrors('level');
        $this->get('/scholarships?covers[]=bogus')->assertSessionHasErrors('covers.0');

        $this->get('/lang/en');
        $this->make(['title_en' => 'Plain Award']);
        $this->get('/scholarships?q=%25')->assertDontSee('Plain Award'); // "%" must not match everything
    }

    public function test_html_in_titles_is_escaped(): void
    {
        $this->get('/lang/en');
        $this->make(['title_en' => '<script>alert(1)</script>']);
        $this->get('/scholarships')->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_arabic_view_uses_arabic_title_and_labels(): void
    {
        $this->make(['title_ar' => 'منحة اختبار', 'title_en' => 'Test Award']);
        $this->get('/scholarships')->assertSee('منحة اختبار')->assertSee('الرسوم الدراسية');
    }
}
