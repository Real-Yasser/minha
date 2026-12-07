<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Round07UxFlowsTest extends TestCase
{
    use RefreshDatabase;

    public function test_empty_states_guide_a_brand_new_student(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->get('/applications')->assertSee(__('You are not tracking any scholarship yet.'));
        $this->get('/notifications')->assertSee(__('No notifications.'));
        $this->get('/scholarships')->assertOk();
        $this->get('/submissions')->assertOk();
        $this->get('/matches')->assertOk();
        $this->get('/dashboard')->assertOk();
    }

    public function test_failed_forms_keep_what_the_user_typed(): void
    {
        $this->post('/login', ['email' => 'keep@me.test', 'password' => 'wrong'])->assertSessionHasErrors();
        $this->followingRedirects()->get('/login')->assertSee('value="keep@me.test"', false);

        $u = User::factory()->create();
        $this->actingAs($u)->from('/submit')->post(route('submissions.store'), ['title_en' => 'Keep this title', 'country' => 'Egypt', 'level' => 'master', 'source_url' => 'not a url'])->assertSessionHasErrors('source_url');
        $this->followingRedirects()->get('/submit')->assertSee('Keep this title');
    }

    public function test_inputs_use_helpful_types_and_confirm_dialogs_are_js_safe(): void
    {
        $this->get('/register')->assertSee('type="email"', false)->assertSee('type="password"', false);
        $this->actingAs(User::factory()->create())->get('/submit')->assertSee('type="url"', false);
        $this->actingAs(User::factory()->create())->get('/profile')->assertSee('inputmode="decimal"', false);
        $this->assertStringNotContainsString("confirm('{{", file_get_contents(resource_path('views/applications/show.blade.php')));
    }
}
