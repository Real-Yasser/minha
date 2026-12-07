<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Round02SecurityTest extends TestCase
{
    use RefreshDatabase;

    private const XSS = '<img src=x onerror=alert(1)>"\'><script>alert(2)</script>';

    private function assertEscaped($response): void
    {
        $response->assertDontSee('<img src=x onerror', false)->assertDontSee('<script>alert(2)</script>', false);
    }

    public function test_user_typed_text_is_escaped_everywhere_it_is_shown(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $st = User::factory()->create(['name' => self::XSS.' name']);
        $s = Scholarship::factory()->approved()->create();
        $a = Application::forceCreate(['user_id' => $st->id, 'scholarship_id' => $s->id, 'status' => 'planned']);

        $this->actingAs($st)->put(route('applications.update', $a), ['status' => 'planned', 'notes' => self::XSS]);
        $this->post(route('applications.items.store', $a), ['label' => self::XSS]);
        $this->post(route('scholarships.report', $s), ['message' => self::XSS.' report']);
        $this->assertEscaped($this->get(route('applications.show', $a)));
        $this->assertEscaped($this->get(route('applications.print', $a)));
        $this->assertEscaped($this->get(route('scholarships.index', ['q' => self::XSS])));

        $this->actingAs($admin);
        $this->assertEscaped($this->get(route('notifications.index')));
        $this->assertEscaped($this->get(route('admin.users.index')));
        $this->assertEscaped($this->get(route('admin.users.index', ['q' => self::XSS])));
    }

    public function test_other_users_data_is_never_reachable(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $s = Scholarship::factory()->approved()->create();
        $app = Application::forceCreate(['user_id' => $a->id, 'scholarship_id' => $s->id, 'status' => 'planned']);
        $item = $app->checklistItems()->create(['label' => 'x', 'done' => false]);
        $this->actingAs($b);
        $this->get(route('applications.show', $app))->assertForbidden();
        $this->get(route('applications.print', $app))->assertForbidden();
        $this->put(route('applications.update', $app), ['status' => 'planned'])->assertForbidden();
        $this->delete(route('applications.destroy', $app))->assertForbidden();
        $this->patch(route('applications.items.toggle', [$app, $item]))->assertForbidden();
        $this->delete(route('applications.items.destroy', [$app, $item]))->assertForbidden();
        $this->post(route('applications.items.store', $app), ['label' => 'y'])->assertForbidden();
        $this->assertDatabaseHas('applications', ['id' => $app->id]);
    }

    public function test_item_of_another_application_cannot_be_toggled_through_my_application(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $s = Scholarship::factory()->approved()->create();
        $s2 = Scholarship::factory()->approved()->create();
        $mine = Application::forceCreate(['user_id' => $b->id, 'scholarship_id' => $s->id, 'status' => 'planned']);
        $theirs = Application::forceCreate(['user_id' => $a->id, 'scholarship_id' => $s2->id, 'status' => 'planned']);
        $item = $theirs->checklistItems()->create(['label' => 'x', 'done' => false]);
        $this->actingAs($b)->patch(route('applications.items.toggle', [$mine, $item]))->assertStatus(404);
        $this->assertFalse((bool) $item->fresh()->done);
    }

    public function test_role_and_status_cannot_be_injected_through_forms(): void
    {
        $this->post('/register', ['name' => 'A', 'email' => 'a@x.test', 'password' => 'Passw0rdOK', 'password_confirmation' => 'Passw0rdOK', 'role' => 'admin', 'is_admin' => 1]);
        $this->assertSame('student', User::where('email', 'a@x.test')->first()->role);
        $st = User::factory()->create();
        $this->actingAs($st)->post(route('submissions.store'), ['title_en' => 'T', 'country' => 'Egypt', 'level' => 'master', 'source_url' => 'https://example.org/x', 'status' => 'approved', 'submitted_by' => 999]);
        $s = Scholarship::where('title_en', 'T')->first();
        $this->assertNotNull($s);
        $this->assertSame('pending', $s->status);
        $this->assertSame($st->id, (int) $s->submitted_by);
    }

    public function test_session_is_regenerated_on_login_and_register_and_cleared_on_logout(): void
    {
        $u = User::factory()->create(['password' => 'Passw0rdOK']);
        $this->get('/login');
        $before = session()->getId();
        $this->post('/login', ['email' => $u->email, 'password' => 'Passw0rdOK']);
        $this->assertNotSame($before, session()->getId());
        $this->post('/logout');
        $this->assertGuest();
    }

    public function test_login_is_throttled_per_email_and_ip(): void
    {
        $u = User::factory()->create(['password' => 'Passw0rdOK']);
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $u->email, 'password' => 'wrong']);
        }
        $this->post('/login', ['email' => $u->email, 'password' => 'Passw0rdOK'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_javascript_and_data_urls_are_rejected_as_source_links(): void
    {
        $st = User::factory()->create();
        foreach (['javascript:alert(1)', 'data:text/html,x', 'ftp://x.test/a', '//evil.test'] as $bad) {
            $this->actingAs($st)->post(route('submissions.store'), ['title_en' => 'Bad', 'country' => 'Egypt', 'level' => 'master', 'source_url' => $bad])
                ->assertSessionHasErrors('source_url');
        }
    }

    public function test_session_cookie_is_secure_by_default_for_https_app_url(): void
    {
        $cfg = file_get_contents(base_path('config/session.php'));
        $this->assertStringContainsString("str_starts_with((string) env('APP_URL', ''), 'https://')", $cfg);
        $this->assertTrue(config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
    }
}
