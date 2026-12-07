<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SubmissionTest extends TestCase
{
    use RefreshDatabase;

    private function valid(array $o = []): array
    {
        return array_merge(['title_en' => 'Student Found Award', 'country' => 'Germany', 'level' => 'master', 'source_url' => 'https://example.org/x'], $o);
    }

    public function test_guest_cannot_submit(): void
    {
        $this->get('/submit')->assertRedirect('/login');
        $this->post('/submit', $this->valid())->assertRedirect('/login');
    }

    public function test_submission_is_pending_hidden_and_attributed(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post('/submit', $this->valid(['status' => 'approved', 'submitted_by' => 999, 'covers_tuition' => '1', 'eligible_nationalities' => ['Egypt']]))
            ->assertRedirect('/submissions');
        $s = Scholarship::firstOrFail();
        $this->assertSame('pending', $s->status);
        $this->assertSame($u->id, $s->submitted_by);
        $this->assertNull($s->covers_tuition);               // students cannot assert funding facts
        $this->assertNull($s->eligible_nationalities);
        $this->get('/lang/en');
        $this->get('/scholarships')->assertDontSee('Student Found Award');
        $this->get("/scholarships/{$s->id}")->assertNotFound();
        $this->get('/submissions')->assertOk()->assertSee('Student Found Award')->assertSee('Pending');
    }

    public function test_submission_validation(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/submit', $this->valid(['source_url' => 'javascript:alert(1)']))->assertSessionHasErrors('source_url');
        $this->post('/submit', $this->valid(['source_url' => '']))->assertSessionHasErrors('source_url');
        $this->post('/submit', $this->valid(['title_en' => '', 'title_ar' => '']))->assertSessionHasErrors();
        $this->post('/submit', $this->valid(['country' => 'Atlantis']))->assertSessionHasErrors('country');
        $this->post('/submit', $this->valid(['level' => 'x']))->assertSessionHasErrors('level');
        $this->assertSame(0, Scholarship::count());
    }

    public function test_arabic_only_title_is_accepted(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/submit', $this->valid(['title_en' => '', 'title_ar' => 'منحة عربية']))->assertRedirect('/submissions');
        $this->assertSame('منحة عربية', Scholarship::first()->title());
    }

    public function test_pending_limit(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u);
        for ($i = 0; $i < 10; $i++) {
            $x = Scholarship::factory()->make();
            $x->status = 'pending';
            $x->submitted_by = $u->id;
            $x->save();
        }
        $this->post('/submit', $this->valid(['title_en' => 'One too many']))->assertSessionHasErrors('source_url');
        $this->assertSame(10, Scholarship::count());
        $other = User::factory()->create();
        $this->actingAs($other)->post('/submit', $this->valid(['title_en' => 'Other user ok']))->assertRedirect('/submissions');
    }

    public function test_my_submissions_shows_only_own(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->actingAs($a)->post('/submit', $this->valid(['title_en' => 'Alpha Mine']));
        $this->actingAs($b)->post('/submit', $this->valid(['title_en' => 'Beta Theirs']));
        $this->actingAs($a)->get('/submissions')->assertSee('Alpha Mine')->assertDontSee('Beta Theirs');
    }

    public function test_admin_approval_notifies_submitter_once_per_change_and_publishes(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post('/submit', $this->valid());
        $s = Scholarship::firstOrFail();

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->patch("/admin/scholarships/{$s->id}/status", ['status' => 'approved']);
        $this->patch("/admin/scholarships/{$s->id}/status", ['status' => 'approved']); // no change, no second note
        $this->assertSame(1, AppNotification::where('user_id', $u->id)->count());
        $this->assertStringContainsString('approved', AppNotification::first()->message_en);

        $this->get('/lang/en');
        $this->get("/scholarships/{$s->id}")->assertOk();

        $this->patch("/admin/scholarships/{$s->id}/status", ['status' => 'rejected']);
        $this->assertSame(2, AppNotification::where('user_id', $u->id)->count());
        $this->get("/scholarships/{$s->id}")->assertNotFound();
    }

    public function test_admin_entry_does_not_notify_self(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/scholarships', ['title_en' => 'A', 'title_ar' => 'ا', 'country' => 'Italy', 'level' => 'master', 'source_url' => 'https://example.org/a']);
        $s = Scholarship::firstOrFail();
        $this->patch("/admin/scholarships/{$s->id}/status", ['status' => 'rejected']);
        $this->assertSame(0, AppNotification::count());
    }

    public function test_student_cannot_moderate(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->post('/submit', $this->valid());
        $s = Scholarship::firstOrFail();
        $this->patch("/admin/scholarships/{$s->id}/status", ['status' => 'approved'])->assertForbidden();
        $this->assertSame('pending', $s->fresh()->status);
    }
}
