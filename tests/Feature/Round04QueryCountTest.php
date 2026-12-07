<?php

namespace Tests\Feature;

use App\Models\Application;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Round04QueryCountTest extends TestCase
{
    use RefreshDatabase;

    private function queries(string $path, ?User $u = null): int
    {
        DB::flushQueryLog(); DB::enableQueryLog();
        ($u ? $this->actingAs($u) : $this)->get($path)->assertOk();
        $n = count(DB::getQueryLog()); DB::disableQueryLog();
        return $n;
    }

    public function test_list_pages_do_not_grow_with_row_count(): void
    {
        $u = User::factory()->create();
        Scholarship::factory()->approved()->count(3)->create();
        foreach (['/scholarships', '/matches', '/dashboard', '/applications'] as $p) { $small[$p] = $this->queries($p, $u); }
        $list = Scholarship::factory()->approved()->count(30)->create();
        foreach ($list->take(10) as $s) { Application::forceCreate(['user_id' => $u->id, 'scholarship_id' => $s->id, 'status' => 'planned']); }
        foreach ($small as $p => $n) {
            $this->assertLessThanOrEqual($n + 3, $c = $this->queries($p, $u), "N+1 on $p (was $n)"); $this->assertLessThanOrEqual(15, $c, "too many queries on $p");
        }
    }
}
