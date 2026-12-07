<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminScholarshipTest extends TestCase
{
    use RefreshDatabase;

    private function valid(array $o = []): array
    {
        return array_merge([
            'title_en' => 'New Award', 'title_ar' => 'منحة جديدة', 'country' => 'Italy', 'level' => 'master',
            'source_url' => 'https://example.org/new', 'covers_tuition' => '1', 'covers_stipend' => '0', 'deadline' => '2027-02-01',
            'last_verified_at' => '2026-12-01',
        ], $o);
    }

    public function test_guest_and_student_cannot_use_admin_scholarship_routes(): void
    {
        $s = Scholarship::factory()->create();
        $this->get('/admin/scholarships')->assertRedirect('/login');
        $this->post('/admin/scholarships', $this->valid())->assertRedirect('/login');

        $this->actingAs(User::factory()->create());
        $this->get('/admin/scholarships')->assertForbidden();
        $this->post('/admin/scholarships', $this->valid())->assertForbidden();
        $this->put("/admin/scholarships/{$s->id}", $this->valid())->assertForbidden();
        $this->delete("/admin/scholarships/{$s->id}")->assertForbidden();
        $this->patch("/admin/scholarships/{$s->id}/status", ['status' => 'approved'])->assertForbidden();
        $this->assertDatabaseCount('scholarships', 1);
    }

    public function test_admin_can_create_approved_entry(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/scholarships', $this->valid())->assertRedirect('/admin/scholarships');

        $s = Scholarship::firstOrFail();
        $this->assertSame('approved', $s->status);
        $this->assertSame($admin->id, $s->submitted_by);
        $this->assertTrue($s->covers_tuition);
        $this->assertFalse($s->covers_stipend);        // explicit "No"
        $this->assertNull($s->covers_housing);         // not given = unknown, not "No"
        $this->assertNull($s->covers_flights);
    }

    public function test_status_cannot_be_injected_through_create_or_update(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->post('/admin/scholarships', $this->valid(['status' => 'rejected', 'submitted_by' => 999]));
        $s = Scholarship::firstOrFail();
        $this->assertSame('approved', $s->status);
        $this->assertSame($admin->id, $s->submitted_by);

        $this->put("/admin/scholarships/{$s->id}", $this->valid(['status' => 'rejected']));
        $this->assertSame('approved', $s->fresh()->status);
    }

    public function test_validation_rules(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/admin/scholarships', $this->valid(['source_url' => 'javascript:alert(1)']))->assertSessionHasErrors('source_url');
        $this->post('/admin/scholarships', $this->valid(['source_url' => 'not a url']))->assertSessionHasErrors('source_url');
        $this->post('/admin/scholarships', $this->valid(['title_en' => '']))->assertSessionHasErrors('title_en');
        $this->post('/admin/scholarships', $this->valid(['level' => 'kindergarten']))->assertSessionHasErrors('level');
        $this->post('/admin/scholarships', $this->valid(['last_verified_at' => '2999-01-01']))->assertSessionHasErrors('last_verified_at');
        $this->assertDatabaseCount('scholarships', 0);
    }

    public function test_update_and_unchecking_coverage(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $s = Scholarship::factory()->create(['covers_tuition' => true, 'covers_stipend' => true]);

        $this->put("/admin/scholarships/{$s->id}", $this->valid(['title_en' => 'Renamed', 'covers_stipend' => '1', 'covers_tuition' => '0']))->assertRedirect('/admin/scholarships');
        $s->refresh();
        $this->assertSame('Renamed', $s->title_en);
        $this->assertFalse($s->covers_tuition);
        $this->assertTrue($s->covers_stipend);
    }

    public function test_invalid_coverage_value_rejected(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->post('/admin/scholarships', $this->valid(['covers_housing' => 'maybe']))->assertSessionHasErrors('covers_housing');
    }

    public function test_unknown_can_be_restored_on_edit(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $s = Scholarship::factory()->create(['covers_housing' => false]);
        $this->put("/admin/scholarships/{$s->id}", $this->valid(['covers_housing' => '']));
        $this->assertNull($s->fresh()->covers_housing);
    }

    public function test_moderation_and_delete(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $s = Scholarship::factory()->create(); // pending by default

        $this->patch("/admin/scholarships/{$s->id}/status", ['status' => 'approved'])->assertRedirect();
        $this->assertSame('approved', $s->fresh()->status);
        $this->patch("/admin/scholarships/{$s->id}/status", ['status' => 'hacked'])->assertSessionHasErrors('status');
        $this->get('/admin/scholarships?status=approved')->assertOk();
        $this->delete("/admin/scholarships/{$s->id}")->assertRedirect('/admin/scholarships');
        $this->assertDatabaseCount('scholarships', 0);
    }

    public function test_admin_pages_render_in_both_languages(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $s = Scholarship::factory()->create();
        foreach (['ar', 'en'] as $loc) {
            $this->get("/lang/$loc");
            $this->get('/admin/scholarships')->assertOk();
            $this->get('/admin/scholarships/create')->assertOk();
            $this->get("/admin/scholarships/{$s->id}/edit")->assertOk();
        }
    }
}
