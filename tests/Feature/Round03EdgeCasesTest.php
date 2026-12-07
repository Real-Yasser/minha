<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Round03EdgeCasesTest extends TestCase
{
    use RefreshDatabase;

    public function test_arabic_indic_digits_work_in_number_and_date_fields(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u)->put(route('profile.update'), ['average_percent' => '٨٥٫٥', 'birth_date' => '٢٠٠١-٠٢-١١', 'nationality' => 'Palestine'])
            ->assertSessionHasNoErrors();
        $p = $u->profile()->first();
        $this->assertEquals(85.5, (float) $p->average_percent);
        $this->assertSame('2001-02-11', $p->birth_date->format('Y-m-d'));
    }

    public function test_passwords_with_arabic_digits_are_not_altered(): void
    {
        $this->post('/register', ['name' => 'A', 'email' => 'a@x.test', 'password' => 'Pass١٢٣٤word', 'password_confirmation' => 'Pass١٢٣٤word']);
        $this->post('/logout');
        $this->post('/login', ['email' => 'a@x.test', 'password' => 'Pass١٢٣٤word']);
        $this->assertAuthenticated();
    }

    public function test_free_text_keeps_arabic_digits(): void
    {
        $st = User::factory()->create();
        $s = Scholarship::factory()->approved()->create();
        $a = Application::forceCreate(['user_id' => $st->id, 'scholarship_id' => $s->id, 'status' => 'planned']);
        $this->actingAs($st)->put(route('applications.update', $a), ['status' => 'planned', 'notes' => 'رقم الطلب ١٢٣']);
        $this->assertSame('رقم الطلب ١٢٣', $a->fresh()->notes);
    }

    public function test_duplicate_source_url_submission_is_blocked(): void
    {
        $st = User::factory()->create();
        Scholarship::factory()->approved()->create(['source_url' => 'https://Example.org/apply/']);
        $this->actingAs($st)->post(route('submissions.store'), ['title_en' => 'Dup', 'country' => 'Egypt', 'level' => 'master', 'source_url' => 'https://example.org/apply'])
            ->assertSessionHasErrors('source_url');
        $this->assertDatabaseMissing('scholarships', ['title_en' => 'Dup']);
    }

    public function test_hostile_input_never_causes_a_server_error(): void
    {
        $st = User::factory()->create();
        $weird = ["\0", str_repeat('ا', 5000), '😀😀😀', "line\r\nbreak", '%', '_', '\\', '[]', "' OR 1=1 --"];
        foreach ($weird as $w) {
            foreach (['/scholarships', '/matches', '/submissions'] as $path) {
                $rr = $this->actingAs($st)->get($path.'?q='.urlencode($w).'&country='.urlencode($w).'&level='.urlencode($w).'&page='.urlencode($w)); $this->assertContains($rr->getStatusCode(), [200, 302]);
            }
            $r = $this->actingAs($st)->post(route('submissions.store'), ['title_en' => $w, 'country' => $w, 'level' => $w, 'source_url' => $w]);
            $this->assertContains($r->getStatusCode(), [302, 422]);
            $r = $this->put(route('profile.update'), ['nationality' => $w, 'average_percent' => $w, 'birth_date' => $w]);
            $this->assertContains($r->getStatusCode(), [302, 422]);
        }
        $this->assertContains($this->get('/scholarships?q[]=x&country[a]=b')->getStatusCode(), [200, 302, 404]);
    }

    public function test_emoji_and_long_arabic_text_round_trips(): void
    {
        $st = User::factory()->create(['name' => 'يوسف 😀']);
        $s = Scholarship::factory()->approved()->create();
        $a = Application::forceCreate(['user_id' => $st->id, 'scholarship_id' => $s->id, 'status' => 'planned']);
        $note = str_repeat('ملاحظة ', 300).'😀';
        $this->actingAs($st)->put(route('applications.update', $a), ['status' => 'planned', 'notes' => $note])->assertSessionHasNoErrors();
        $this->assertSame($note, $a->fresh()->notes);
    }

    public function test_app_timezone_is_gaza_for_dates(): void
    {
        $this->assertSame('Asia/Gaza', config('app.timezone'));
    }
}
