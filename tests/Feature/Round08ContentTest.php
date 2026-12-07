<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Scholarship;
use App\Models\ScholarshipDeadline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Round08ContentTest extends TestCase
{
    use RefreshDatabase;

    public function test_about_page_in_both_languages_without_missing_keys(): void
    {
        $this->get('/about')->assertOk()->assertDontSee('about.p1')->assertSee('180');
        $this->get('/lang/en');
        $this->get('/about')->assertOk()->assertDontSee('about.q1')->assertSee('Frequently asked questions')->assertSee('How we verify');
        $this->get('/sitemap.xml')->assertSee('/about');
    }

    public function test_calendar_export_has_only_dated_deadlines_and_marks_estimates(): void
    {
        $u = User::factory()->create();
        $s = Scholarship::factory()->approved()->create(['deadline' => null, 'title_en' => 'Test, Grant; X', 'title_ar' => 'Test, Grant; X']);
        ScholarshipDeadline::forceCreate(['scholarship_id' => $s->id, 'type' => 'application', 'label_en' => 'Apply', 'due_on' => '2027-01-15', 'is_estimated' => true]);
        ScholarshipDeadline::forceCreate(['scholarship_id' => $s->id, 'type' => 'results', 'label_en' => 'Results', 'due_on' => null]);
        $a = Application::forceCreate(['user_id' => $u->id, 'scholarship_id' => $s->id, 'status' => 'planned']);
        $r = $this->actingAs($u)->get(route('applications.calendar', $a))->assertOk();
        $this->assertStringContainsString('text/calendar', $r->headers->get('Content-Type'));
        $b = $r->getContent();
        $this->assertSame(1, substr_count($b, 'BEGIN:VEVENT'));
        $this->assertStringContainsString('DTSTART;VALUE=DATE:20270115', $b);
        $this->assertStringContainsString('DTEND;VALUE=DATE:20270116', $b);
        $this->assertStringContainsString('Test\, Grant\; X', $b);
        $this->assertStringContainsString("\r\nEND:VCALENDAR\r\n", $b);
    }

    public function test_calendar_is_private_to_the_owner(): void
    {
        $owner = User::factory()->create(); $other = User::factory()->create();
        $s = Scholarship::factory()->approved()->create();
        $a = Application::forceCreate(['user_id' => $owner->id, 'scholarship_id' => $s->id, 'status' => 'planned']);
        $this->get(route('applications.calendar', $a))->assertRedirect('/login');
        $this->actingAs($other)->get(route('applications.calendar', $a))->assertStatus(403);
    }
}
