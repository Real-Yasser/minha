<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScholarshipSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_entries_are_approved_sourced_and_idempotent(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $this->seed(ScholarshipSeeder::class);

        $this->assertSame(count((new ScholarshipSeeder)->entries()), Scholarship::count());
        foreach (Scholarship::all() as $s) {
            $this->assertSame('approved', $s->status);
            $this->assertStringStartsWith('https://', $s->source_url);
            $this->assertNotNull($s->last_verified_at);
            $this->assertNotEmpty($s->title_ar);
            $this->assertNotEmpty($s->title_en);
            $this->assertContains($s->level, Scholarship::LEVELS);
        }
    }

    public function test_seeded_directory_renders_both_languages(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $this->get('/scholarships')->assertOk()->assertSee('منحة غزة');
        $this->get('/lang/en');
        $first = Scholarship::first();
        $this->get('/scholarships')->assertOk()->assertSee('University of Sheffield');
        $this->get("/scholarships/{$first->id}")->assertOk()->assertSee($first->source_url);
    }

    public function test_unknown_is_kept_unknown_and_milestones_link_up(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $hu = Scholarship::where('source_url', 'https://stipendiumhungaricum.hu/')->firstOrFail();
        $this->assertNull($hu->covers_stipend);   // page does not say: unknown, not "no"
        $this->assertTrue($hu->covers_tuition);

        $sh = Scholarship::where('source_url', 'like', '%sheffield%')->firstOrFail();
        $apply = $sh->deadlines()->where('type', 'application')->firstOrFail();
        $this->assertSame('Europe/London', $apply->timezone);
        $this->assertSame('offer_required', $apply->dependsOn->type);
        $this->assertTrue($sh->deadlines()->where('type', 'application_opens')->first()->is_estimated);

        $this->seed(ScholarshipSeeder::class); // idempotent for milestones too
        $this->assertSame(5, $sh->deadlines()->count());
    }

    public function test_detail_page_shows_unknown_and_key_dates(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $hu = Scholarship::where('source_url', 'https://stipendiumhungaricum.hu/')->firstOrFail();
        $this->get('/lang/en');
        $this->get("/scholarships/{$hu->id}")->assertOk()->assertSee('Living stipend: Unknown')->assertSee('Key dates')->assertSee('Date unknown');
        $sh = Scholarship::where('source_url', 'like', '%sheffield%')->firstOrFail();
        $this->get("/scholarships/{$sh->id}")->assertSee('Europe/London')->assertSee('Estimated')->assertSee('Depends on');
    }

    public function test_pagination_shows_second_page(): void
    {
        $this->get('/lang/en');
        for ($i = 1; $i <= 14; $i++) {
            $s = Scholarship::factory()->make(['title_en' => sprintf('Paged Award %02d', $i), 'deadline' => today()->addDays($i)]);
            $s->status = 'approved';
            $s->save();
        }
        $this->get('/scholarships')->assertSee('Paged Award 01')->assertDontSee('Paged Award 14')->assertSee('page=2', false);
        $this->get('/scholarships?page=2')->assertSee('Paged Award 14')->assertDontSee('Paged Award 01');
    }
}
