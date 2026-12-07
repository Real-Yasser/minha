<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    private function validRegistration(array $override = []): array
    {
        return array_merge([
            'name' => 'Test Student',
            'email' => 'student@example.com',
            'password' => 'Secret123',
            'password_confirmation' => 'Secret123',
        ], $override);
    }

    public function test_home_page_loads_in_arabic_rtl_by_default(): void
    {
        $this->get('/')->assertOk()->assertSee('dir="rtl"', false)->assertSee('lang="ar"', false);
    }

    public function test_language_can_be_switched_to_english_ltr(): void
    {
        $this->get('/lang/en')->assertRedirect();
        $this->get('/')->assertSee('dir="ltr"', false)->assertSee('lang="en"', false);
    }

    public function test_unsupported_locale_returns_404(): void
    {
        $this->get('/lang/xx')->assertNotFound();
    }

    public function test_registration_creates_student_and_logs_in(): void
    {
        $this->post('/register', $this->validRegistration())->assertRedirect('/dashboard');

        $user = User::where('email', 'student@example.com')->firstOrFail();
        $this->assertSame('student', $user->role);
        $this->assertNotSame('Secret123', $user->password);
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_cannot_set_role_admin(): void
    {
        $this->post('/register', $this->validRegistration(['role' => 'admin']));

        $this->assertSame('student', User::where('email', 'student@example.com')->firstOrFail()->role);
    }

    public function test_registration_rejects_weak_password_and_duplicates(): void
    {
        $this->post('/register', $this->validRegistration(['password' => 'short', 'password_confirmation' => 'short']))
            ->assertSessionHasErrors('password');

        User::factory()->create(['email' => 'student@example.com']);
        $this->post('/register', $this->validRegistration())->assertSessionHasErrors('email');
    }

    public function test_login_logout_flow(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);

        $this->post('/login', ['email' => $user->email, 'password' => 'Secret123'])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_wrong_password_is_rejected_and_throttled(): void
    {
        $user = User::factory()->create(['password' => 'Secret123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $user->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        // sixth attempt is blocked even with the right password
        $this->post('/login', ['email' => $user->email, 'password' => 'Secret123'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_logged_in_users_cannot_open_login_or_register(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/login')->assertRedirect('/dashboard');
        $this->get('/register')->assertRedirect('/dashboard');
    }
}
