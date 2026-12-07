<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportAndStaleTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_reaches_every_admin_once_per_student_and_listing(): void
    {
        $a1 = User::factory()->create(['role' => 'admin']);
        $a2 = User::factory()->create(['role' => 'admin']);
        $st = User::factory()->create();
        $s = Scholarship::factory()->approved()->create();
        $this->actingAs($st)->post(route('scholarships.report', $s), ['message' => 'Deadline moved to June'])->assertSessionHas('status');
        $this->post(route('scholarships.report', $s), ['message' => 'Actually July'])->assertSessionHas('status');
        $this->assertSame(1, AppNotification::where('user_id', $a1->id)->count());
        $this->assertSame(1, AppNotification::where('user_id', $a2->id)->count());
        $this->assertStringContainsString('Actually July', AppNotification::where('user_id', $a1->id)->first()->message_en);
    }

    public function test_report_validation_guest_and_hidden_listing(): void
    {
        $s = Scholarship::factory()->approved()->create();
        $this->post(route('scholarships.report', $s), ['message' => 'hello world'])->assertRedirect('/login');
        $st = User::factory()->create();
        $this->actingAs($st)->post(route('scholarships.report', $s), ['message' => 'x'])->assertSessionHasErrors('message');
        $p = Scholarship::factory()->create(['status' => Scholarship::STATUS_PENDING]);
        $this->post(route('scholarships.report', $p), ['message' => 'hello world'])->assertNotFound();
    }

    public function test_report_text_is_escaped_on_notifications_page(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $st = User::factory()->create();
        $s = Scholarship::factory()->approved()->create();
        $this->actingAs($st)->post(route('scholarships.report', $s), ['message' => '<script>alert(1)</script>']);
        $this->actingAs($admin)->get(route('notifications.index'))->assertDontSee('<script>alert(1)</script>', false)->assertSee('&lt;script&gt;', false);
    }

    public function test_stale_badge_after_180_days(): void
    {
        $old = Scholarship::factory()->approved()->create(['last_verified_at' => now()->subDays(200)]);
        $fresh = Scholarship::factory()->approved()->create(['last_verified_at' => now()->subDays(10)]);
        $this->get(route('scholarships.show', $old))->assertSee('أكثر من 6 شهور');
        $this->get(route('scholarships.show', $fresh))->assertDontSee('أكثر من 6 شهور');
    }

    public function test_all_countries_have_arabic_names(): void
    {
        $c = config('countries');
        $this->assertGreaterThan(200, count($c));
        foreach (['Palestine' => 'فلسطين', 'Yemen' => 'اليمن', 'Syria' => 'سوريا', 'Türkiye' => 'تركيا', 'Lebanon' => 'لبنان'] as $en => $ar) {
            $this->assertSame($ar, $c[$en]);
        }
        foreach ($c as $en => $ar) {
            $this->assertNotSame($en, $ar);
            $this->assertMatchesRegularExpression('/\p{Arabic}/u', $ar);
        }
    }
}
