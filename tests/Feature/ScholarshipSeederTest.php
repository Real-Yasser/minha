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
