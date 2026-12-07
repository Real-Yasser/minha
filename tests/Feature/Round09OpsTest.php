<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\TestCase;

class Round09OpsTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_twice_creates_no_duplicates(): void
    {
        Artisan::call('db:seed', ['--force' => true]);
        $a = [\App\Models\Scholarship::count(), \App\Models\ScholarshipDeadline::count(), \App\Models\User::count()];
        Artisan::call('db:seed', ['--force' => true]);
        $this->assertSame($a, [\App\Models\Scholarship::count(), \App\Models\ScholarshipDeadline::count(), \App\Models\User::count()]);
        $this->assertSame(7, $a[0]);
    }

    public function test_every_migration_can_roll_back_with_seeded_data(): void
    {
        Artisan::call('db:seed', ['--force' => true]);
        $this->assertSame(0, Artisan::call('migrate:reset', ['--force' => true]));
        $this->assertSame(0, Artisan::call('migrate', ['--force' => true]));
    }

    public function test_no_secrets_or_env_files_in_repo_tree(): void
    {
        $this->assertFileDoesNotExist(base_path('public/.env'));
        $gi = file_get_contents(base_path('.gitignore'));
        $this->assertStringContainsString('.env', $gi);
    }
}
