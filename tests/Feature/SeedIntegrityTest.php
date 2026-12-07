<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use Database\Seeders\ScholarshipSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeedIntegrityTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_seed_entry_has_official_source_date_and_valid_country(): void
    {
        $entries = (new ScholarshipSeeder)->entries();
        $this->assertGreaterThanOrEqual(7, count($entries));
        $urls = [];
        foreach ($entries as $e) {
            $this->assertStringStartsWith('https://', $e['source_url']);
            $this->assertNotEmpty($e['last_verified_at']);
            $this->assertNotContains($e['source_url'], $urls);
            $urls[] = $e['source_url'];
            if ($e['country'] !== null) {
                $this->assertArrayHasKey($e['country'], config('countries'));
            }
            $this->assertNotEmpty($e['description_ar']);
        }
    }

    public function test_pages_render_for_a_listing_without_a_single_country(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $s = Scholarship::where('source_url', 'like', '%erasmus-mundus%')->firstOrFail();
        $this->assertNull($s->country);
        $this->get(route('scholarships.show', $s))->assertOk()->assertSee('عدة دول');
        $this->get('/scholarships')->assertOk();
        $this->get('/')->assertOk();
    }

    public function test_unknown_funding_stays_null_in_seed(): void
    {
        $this->seed(ScholarshipSeeder::class);
        $d = Scholarship::where('source_url', 'like', '%daad_programmbroschuere%')->firstOrFail();
        foreach (['covers_tuition', 'covers_stipend', 'covers_housing', 'covers_flights'] as $f) {
            $this->assertNull($d->$f);
        }
    }
}
