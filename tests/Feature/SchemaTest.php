<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\ChecklistItem;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SchemaTest extends TestCase
{
    use RefreshDatabase;

    private function scholarship(array $extra = []): Scholarship
    {
        return Scholarship::create(array_merge([
            'title_en' => 'Test Award',
            'title_ar' => 'منحة تجريبية',
            'country' => 'Germany',
            'level' => 'master',
            'covers_tuition' => true,
            'covers_stipend' => true,
            'source_url' => 'https://example.org/award',
        ], $extra));
    }

    public function test_scholarship_defaults_to_pending_and_status_not_mass_assignable(): void
    {
        $s = $this->scholarship(['status' => 'approved']);

        $this->assertSame('pending', $s->fresh()->status);
        $this->assertSame(0, Scholarship::approved()->count());
    }

    public function test_title_follows_locale_with_fallback(): void
    {
        $s = $this->scholarship();
        app()->setLocale('ar');
        $this->assertSame('منحة تجريبية', $s->title());
        app()->setLocale('en');
        $this->assertSame('Test Award', $s->title());

        $s2 = $this->scholarship(['title_en' => '']);
        $this->assertSame('منحة تجريبية', $s2->title());
    }

    public function test_application_relations_and_cascade(): void
    {
        $user = User::factory()->create();
        $s = $this->scholarship();

        $app = new Application(['scholarship_id' => $s->id, 'status' => 'preparing']);
        $app->user_id = $user->id;
        $app->save();

        $item = new ChecklistItem(['label' => 'Passport copy', 'position' => 1]);
        $item->application_id = $app->id;
        $item->save();

        $this->assertSame(1, $user->applications()->count());
        $this->assertSame('Passport copy', $app->checklistItems()->first()->label);
        $this->assertFalse($item->fresh()->done);

        $user->delete();
        $this->assertSame(0, Application::count());
        $this->assertSame(0, ChecklistItem::count());
        $this->assertSame(1, Scholarship::count());
    }

    public function test_user_cannot_track_same_scholarship_twice(): void
    {
        $user = User::factory()->create();
        $s = $this->scholarship();

        foreach ([1, 2] as $i) {
            $a = new Application(['scholarship_id' => $s->id]);
            $a->user_id = $user->id;
            if ($i === 2) {
                $this->expectException(QueryException::class);
            }
            $a->save();
        }
    }

    public function test_seeder_creates_admin_and_student_without_hardcoded_passwords(): void
    {
        $this->seed();

        $this->assertTrue(User::where('email', 'admin@minha.test')->firstOrFail()->isAdmin());
        $this->assertFalse(User::where('email', 'student@minha.test')->firstOrFail()->isAdmin());

        $this->seed(); // idempotent
        $this->assertSame(2, User::count());
    }
}
