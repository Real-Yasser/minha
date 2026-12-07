<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_sees_dashboard_but_not_admin(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get('/dashboard')->assertOk();
        $this->get('/admin')->assertForbidden();
    }

    public function test_admin_is_redirected_to_admin_dashboard(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $this->get('/dashboard')->assertRedirect('/admin');
        $this->get('/admin')->assertOk()->assertSee(__('Admin dashboard'));
    }

    public function test_role_is_not_mass_assignable(): void
    {
        $user = new User(['name' => 'X', 'email' => 'x@example.com', 'password' => 'Secret123', 'role' => 'admin']);
        $user->save();

        $this->assertSame('student', $user->fresh()->role);
    }

    public function test_locale_choice_is_saved_for_logged_in_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/lang/en');

        $this->assertSame('en', $user->fresh()->locale);
    }
}
