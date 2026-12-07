<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Application;
use App\Models\ChecklistItem;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\DeadlineReminders;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TrackerTest extends TestCase
{
    use RefreshDatabase;

    private function scholarship(array $a = [], string $status = 'approved'): Scholarship
    {
        $s = Scholarship::factory()->make($a);
        $s->status = $status;
        $s->save();

        return $s;
    }

    private function track(User $u, Scholarship $s, string $status = 'planned'): Application
    {
        $a = new Application(['status' => $status]);
        $a->user_id = $u->id;
        $a->scholarship_id = $s->id;
        $a->save();

        return $a;
    }

    public function test_guest_is_redirected_from_tracker_routes(): void
    {
        $s = $this->scholarship();
        $this->get('/applications')->assertRedirect('/login');
        $this->post('/applications', ['scholarship_id' => $s->id])->assertRedirect('/login');
        $this->get('/notifications')->assertRedirect('/login');
    }

    public function test_tracking_creates_application_with_default_checklist_in_user_language(): void
    {
        $u = User::factory()->create();
        $s = $this->scholarship();

        $this->actingAs($u)->get('/lang/en');
        $this->post('/applications', ['scholarship_id' => $s->id])->assertRedirect();
        $a = $u->applications()->firstOrFail();
        $this->assertSame('planned', $a->status);
        $this->assertSame(7, $a->checklistItems()->count());
        $this->assertSame('Passport copy', $a->checklistItems()->first()->label);

        $u2 = User::factory()->create();
        $this->actingAs($u2)->get('/lang/ar');
        $this->post('/applications', ['scholarship_id' => $s->id]);
        $this->assertSame('نسخة جواز السفر', $u2->applications()->first()->checklistItems()->first()->label);
    }

    public function test_tracking_twice_does_not_duplicate(): void
    {
        $u = User::factory()->create();
        $s = $this->scholarship();
        $this->actingAs($u);
        $this->post('/applications', ['scholarship_id' => $s->id]);
        $this->post('/applications', ['scholarship_id' => $s->id]);
        $this->assertSame(1, $u->applications()->count());
        $this->assertSame(7, ChecklistItem::count());
    }

    public function test_cannot_track_pending_or_missing_scholarship(): void
    {
        $u = User::factory()->create();
        $pending = $this->scholarship([], 'pending');
        $this->actingAs($u)->post('/applications', ['scholarship_id' => $pending->id])->assertNotFound();
        $this->post('/applications', ['scholarship_id' => 9999])->assertNotFound();
        $this->post('/applications', [])->assertSessionHasErrors('scholarship_id');
        $this->assertSame(0, Application::count());
    }

    public function test_users_cannot_touch_each_others_applications(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $a = $this->track($owner, $this->scholarship());
        $item = new ChecklistItem(['label' => 'X']);
        $item->application_id = $a->id;
        $item->save();

        $this->actingAs($other);
        $this->get("/applications/{$a->id}")->assertForbidden();
        $this->put("/applications/{$a->id}", ['status' => 'accepted'])->assertForbidden();
        $this->delete("/applications/{$a->id}")->assertForbidden();
        $this->post("/applications/{$a->id}/items", ['label' => 'hack'])->assertForbidden();
        $this->patch("/applications/{$a->id}/items/{$item->id}")->assertForbidden();
        $this->delete("/applications/{$a->id}/items/{$item->id}")->assertForbidden();

        $this->assertSame('planned', $a->fresh()->status);
        $this->assertFalse($item->fresh()->done);
    }

    public function test_item_must_belong_to_the_application(): void
    {
        $u = User::factory()->create();
        $a1 = $this->track($u, $this->scholarship());
        $a2 = $this->track($u, $this->scholarship());
        $foreign = new ChecklistItem(['label' => 'F']);
        $foreign->application_id = $a2->id;
        $foreign->save();

        $this->actingAs($u)->patch("/applications/{$a1->id}/items/{$foreign->id}")->assertNotFound();
        $this->assertFalse($foreign->fresh()->done);
    }

    public function test_status_notes_and_checklist_edits(): void
    {
        $u = User::factory()->create();
        $a = $this->track($u, $this->scholarship());
        $this->actingAs($u);

        $this->put("/applications/{$a->id}", ['status' => 'preparing', 'notes' => 'Ask referee'])->assertRedirect();
        $this->assertSame('preparing', $a->fresh()->status);
        $this->put("/applications/{$a->id}", ['status' => 'bogus'])->assertSessionHasErrors('status');
        $this->assertSame('preparing', $a->fresh()->status);

        $this->post("/applications/{$a->id}/items", ['label' => 'Portfolio'])->assertRedirect();
        $item = $a->checklistItems()->where('label', 'Portfolio')->firstOrFail();
        $this->patch("/applications/{$a->id}/items/{$item->id}");
        $this->assertTrue($item->fresh()->done);
        $this->patch("/applications/{$a->id}/items/{$item->id}");
        $this->assertFalse($item->fresh()->done);
        $this->post("/applications/{$a->id}/items", ['label' => ''])->assertSessionHasErrors('label');
        $this->delete("/applications/{$a->id}/items/{$item->id}");
        $this->assertNull(ChecklistItem::find($item->id));

        $this->delete("/applications/{$a->id}")->assertRedirect('/applications');
        $this->assertNull(Application::find($a->id));
    }

    public function test_board_and_detail_render_in_both_languages_with_countdown(): void
    {
        $u = User::factory()->create();
        $a = $this->track($u, $this->scholarship(['deadline' => today()->addDays(5)]));
        $this->track($u, $this->scholarship(['deadline' => null]), 'submitted');
        $this->actingAs($u);

        $this->get('/lang/en');
        $this->get('/applications')->assertOk()->assertSee('5 days left')->assertSee('Submitted');
        $this->get("/applications/{$a->id}")->assertOk()->assertSee('5 days left');
        $this->get('/lang/ar');
        $this->get('/applications')->assertOk()->assertSee('باقي 5 يوم')->assertSee('تم التقديم');
        $this->get("/applications/{$a->id}")->assertOk();
    }

    public function test_reminders_created_once_per_threshold_and_skip_submitted_or_past(): void
    {
        $u = User::factory()->create();
        $this->track($u, $this->scholarship(['deadline' => today()->addDays(6)]));            // threshold 7
        $this->track($u, $this->scholarship(['deadline' => today()->addDays(90)]));           // too far
        $this->track($u, $this->scholarship(['deadline' => today()->subDay()]));              // past
        $this->track($u, $this->scholarship(['deadline' => today()->addDays(2)]), 'submitted'); // done
        $this->track($u, $this->scholarship(['deadline' => null]));                           // unknown deadline

        $this->assertSame(1, DeadlineReminders::sync($u));
        $this->assertSame(0, DeadlineReminders::sync($u)); // idempotent
        $this->assertSame(1, AppNotification::count());
        $n = AppNotification::first();
        $this->assertStringContainsString('6 days', $n->message_en);
        $this->assertStringContainsString('6 يوم', $n->message_ar);
    }

    public function test_reminder_today_and_tomorrow_wording(): void
    {
        $u = User::factory()->create();
        $this->track($u, $this->scholarship(['deadline' => today()]));
        $this->track($u, $this->scholarship(['deadline' => today()->addDay()]));
        DeadlineReminders::sync($u);
        $texts = AppNotification::pluck('message_en')->implode('|');
        $this->assertStringContainsString('today', $texts);
        $this->assertStringContainsString('in 1 day:', $texts);
    }

    public function test_notifications_page_is_private_and_mark_read_only_affects_own(): void
    {
        $u = User::factory()->create();
        $other = User::factory()->create();
        $this->track($u, $this->scholarship(['title_en' => 'Mine Award', 'deadline' => today()->addDays(3)]));
        $this->track($other, $this->scholarship(['title_en' => 'Theirs Award', 'deadline' => today()->addDays(3)]));
        DeadlineReminders::sync($other);

        $this->actingAs($u)->get('/lang/en');
        $this->get('/notifications')->assertOk()->assertSee('Mine Award')->assertDontSee('Theirs Award');
        $this->post('/notifications/read');
        $this->assertSame(0, AppNotification::where('user_id', $u->id)->whereNull('read_at')->count());
        $this->assertSame(1, AppNotification::where('user_id', $other->id)->whereNull('read_at')->count());
    }

    public function test_notes_are_escaped_on_the_page(): void
    {
        $u = User::factory()->create();
        $a = $this->track($u, $this->scholarship());
        $a->update(['notes' => '<script>alert(1)</script>']);
        $this->actingAs($u)->get("/applications/{$a->id}")->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_track_button_visibility(): void
    {
        $s = $this->scholarship();
        $this->get('/lang/en');
        $this->get("/scholarships/{$s->id}")->assertSee('Log in to track this scholarship')->assertDontSee('Track this scholarship</button>', false);
        $this->actingAs(User::factory()->create());
        $this->get("/scholarships/{$s->id}")->assertSee('Track this scholarship');
        $this->actingAs(User::factory()->admin()->create());
        $this->get("/scholarships/{$s->id}")->assertDontSee('Track this scholarship');
    }

    public function test_deleting_scholarship_removes_related_applications(): void
    {
        $u = User::factory()->create();
        $s = $this->scholarship();
        $this->track($u, $s);
        $s->delete();
        $this->assertSame(0, Application::count());
    }
}
