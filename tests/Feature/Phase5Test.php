<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5Test extends TestCase
{
    use RefreshDatabase;

    private function app_for(User $u): Application
    {
        $s = Scholarship::factory()->approved()->create(['source_url' => 'https://example.org/apply']);

        return Application::forceCreate(['user_id' => $u->id, 'scholarship_id' => $s->id, 'status' => 'planned']);
    }

    public function test_print_page_has_qr_and_checklist_for_owner(): void
    {
        $u = User::factory()->create();
        $a = $this->app_for($u);
        $a->checklistItems()->create(['label' => 'Passport', 'done' => true]);
        $r = $this->actingAs($u)->get(route('applications.print', $a));
        $r->assertOk()->assertSee('<svg', false)->assertSee('Passport')->assertSee('https://example.org/apply');
    }

    public function test_print_page_is_owner_only_and_needs_login(): void
    {
        $a = $this->app_for(User::factory()->create());
        $this->actingAs(User::factory()->create())->get(route('applications.print', $a))->assertForbidden();
        auth()->logout();
        $this->get(route('applications.print', $a))->assertRedirect('/login');
    }

    public function test_admin_dashboard_charts_render_and_students_are_blocked(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->app_for(User::factory()->create());
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('class="bars"', false);
        $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_dashboard_with_empty_database(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
    }
}
