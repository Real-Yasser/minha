<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PasswordResetByAdminTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }

    public function test_admin_sets_password_and_student_can_log_in_with_it(): void
    {
        $s = User::factory()->create(['email' => 's@x.test']);
        $this->actingAs($this->admin())->post(route('admin.users.password', $s), ['password' => 'NewPass1234'])
            ->assertSessionHas('status')->assertSessionMissing('generated_password');
        $this->assertTrue(Hash::check('NewPass1234', $s->fresh()->password));
        auth()->logout();
        $this->post('/login', ['email' => 's@x.test', 'password' => 'NewPass1234'])->assertRedirect();
        $this->assertAuthenticatedAs($s);
    }

    public function test_blank_password_generates_one_shown_once(): void
    {
        $s = User::factory()->create();
        $r = $this->actingAs($this->admin())->post(route('admin.users.password', $s), []);
        $p = session('generated_password');
        $this->assertSame(12, strlen($p));
        $this->assertTrue(Hash::check($p, $s->fresh()->password));
    }

    public function test_weak_password_rejected_and_old_one_still_works(): void
    {
        $s = User::factory()->create(['password' => 'OldPass1234']);
        $this->actingAs($this->admin())->post(route('admin.users.password', $s), ['password' => 'short'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('OldPass1234', $s->fresh()->password));
    }

    public function test_student_sessions_are_revoked(): void
    {
        $s = User::factory()->create();
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $s->id, 'payload' => '', 'last_activity' => time()]);
        $this->actingAs($this->admin())->post(route('admin.users.password', $s), ['password' => 'NewPass1234']);
        $this->assertDatabaseMissing('sessions', ['id' => 'abc']);
    }

    public function test_cannot_reset_another_admin_and_students_cannot_use_it(): void
    {
        $a2 = $this->admin();
        $this->actingAs($this->admin())->post(route('admin.users.password', $a2), ['password' => 'NewPass1234'])->assertForbidden();
        $st = User::factory()->create();
        $other = User::factory()->create();
        $this->actingAs($st)->post(route('admin.users.password', $other), ['password' => 'NewPass1234'])->assertForbidden();
        $this->actingAs($st)->get(route('admin.users.index'))->assertForbidden();
    }

    public function test_list_search_escapes_wildcards(): void
    {
        User::factory()->create(['name' => 'Aya', 'email' => 'aya@x.test']);
        User::factory()->create(['name' => 'Omar', 'email' => 'omar@x.test']);
        $this->actingAs($this->admin())->get(route('admin.users.index', ['q' => 'aya']))->assertSee('aya@x.test')->assertDontSee('omar@x.test');
        $this->get(route('admin.users.index', ['q' => '%']))->assertOk()->assertDontSee('aya@x.test');
    }

    public function test_self_change_needs_current_password(): void
    {
        $u = User::factory()->create(['password' => 'OldPass1234']);
        $this->actingAs($u)->put(route('password.update'), ['current_password' => 'wrong', 'password' => 'NewPass1234', 'password_confirmation' => 'NewPass1234'])->assertSessionHasErrors('current_password');
        $this->put(route('password.update'), ['current_password' => 'OldPass1234', 'password' => 'NewPass1234', 'password_confirmation' => 'NewPass1234'])->assertSessionHas('status');
        $this->assertTrue(Hash::check('NewPass1234', $u->fresh()->password));
    }
}
