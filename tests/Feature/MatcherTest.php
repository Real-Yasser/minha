<?php

namespace Tests\Feature;

use App\Models\Scholarship;
use App\Models\User;
use App\Models\UserProfile;
use App\Services\EligibilityMatcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MatcherTest extends TestCase
{
    use RefreshDatabase;

    private function s(array $a = []): Scholarship
    {
        $s = Scholarship::factory()->make(array_merge(['level' => 'master', 'deadline' => today()->addDays(30)], $a));
        $s->status = 'approved';
        $s->save();

        return $s;
    }

    private function p(array $a = []): UserProfile
    {
        return new UserProfile($a);
    }

    private function statuses(array $result): array
    {
        return array_column($result['reasons'], 'status');
    }

    public function test_everything_unknown_is_check_never_likely(): void
    {
        $r = EligibilityMatcher::evaluate($this->s(), null);
        $this->assertSame('check', $r['verdict']);
        $this->assertNotContains('fail', $this->statuses($r));
    }

    public function test_all_rules_met_is_likely(): void
    {
        $s = $this->s(['eligible_nationalities' => ['Palestine'], 'min_average_percent' => 75, 'max_age' => 30, 'requires_english_proof' => false]);
        $p = $this->p(['nationality' => 'Palestine', 'target_level' => 'master', 'average_percent' => 80, 'birth_date' => today()->subYears(25)]);
        $r = EligibilityMatcher::evaluate($s, $p);
        $this->assertSame('likely', $r['verdict']);
        $this->assertSame(['ok'], array_unique($this->statuses($r)));
    }

    public function test_level_mismatch_is_not_eligible(): void
    {
        $r = EligibilityMatcher::evaluate($this->s(['level' => 'phd']), $this->p(['target_level' => 'master']));
        $this->assertSame('not_eligible', $r['verdict']);
    }

    public function test_nationality_rules(): void
    {
        $s = $this->s(['eligible_nationalities' => ['Palestine', 'Jordan']]);
        $this->assertSame('not_eligible', EligibilityMatcher::evaluate($s, $this->p(['nationality' => 'Egypt']))['verdict']);
        $this->assertContains('ok', $this->statuses(EligibilityMatcher::evaluate($s, $this->p(['nationality' => 'Jordan']))));
        // user did not say: unknown, not a fail
        $this->assertNotContains('fail', $this->statuses(EligibilityMatcher::evaluate($s, $this->p(['target_level' => 'master']))));
    }

    public function test_average_boundary_and_unknowns(): void
    {
        $s = $this->s(['min_average_percent' => 75]);
        $this->assertNotContains('fail', $this->statuses(EligibilityMatcher::evaluate($s, $this->p(['average_percent' => 75]))));
        $this->assertContains('fail', $this->statuses(EligibilityMatcher::evaluate($s, $this->p(['average_percent' => 74.99]))));
        $this->assertNotContains('fail', $this->statuses(EligibilityMatcher::evaluate($s, $this->p([])))); // no average given
    }

    public function test_age_boundary(): void
    {
        $s = $this->s(['max_age' => 30]);
        $this->assertNotContains('fail', $this->statuses(EligibilityMatcher::evaluate($s, $this->p(['birth_date' => today()->subYears(30)]))));
        $this->assertContains('fail', $this->statuses(EligibilityMatcher::evaluate($s, $this->p(['birth_date' => today()->subYears(31)]))));
    }

    public function test_english_rules(): void
    {
        $needs = $this->s(['requires_english_proof' => true, 'accepts_moi' => false]);
        $r = EligibilityMatcher::evaluate($needs, $this->p(['has_english_test' => false, 'has_moi' => true]));
        $this->assertContains('gap', $this->statuses($r));                     // MOI not accepted: gap, not a hard fail
        $this->assertNotSame('not_eligible', $r['verdict']);

        $moi = $this->s(['requires_english_proof' => true, 'accepts_moi' => true]);
        $this->assertNotContains('gap', $this->statuses(EligibilityMatcher::evaluate($moi, $this->p(['has_english_test' => false, 'has_moi' => true]))));
        $this->assertNotContains('gap', $this->statuses(EligibilityMatcher::evaluate($needs, $this->p(['has_english_test' => true]))));
        $this->assertNotContains('gap', $this->statuses(EligibilityMatcher::evaluate($needs, $this->p([])))); // unanswered = unknown
    }

    public function test_closed_wins_and_hard_fail_beats_unknown(): void
    {
        $this->assertSame('closed', EligibilityMatcher::evaluate($this->s(['deadline' => today()->subDay()]), $this->p(['target_level' => 'master']))['verdict']);
        $this->assertSame('check', EligibilityMatcher::evaluate($this->s(['deadline' => today()]), $this->p([]))['verdict']);
        $r = EligibilityMatcher::evaluate($this->s(['level' => 'phd']), $this->p(['target_level' => 'master']));
        $this->assertSame('not_eligible', $r['verdict']);
    }

    public function test_profile_page_saves_and_keeps_unanswered_as_null(): void
    {
        $u = User::factory()->create();
        $this->actingAs($u);
        $this->get('/profile')->assertOk();
        $this->put('/profile', ['nationality' => 'Palestine', 'target_level' => 'master', 'average_percent' => '82.5', 'has_english_test' => '', 'has_moi' => '1', 'birth_date' => '2001-02-11'])
            ->assertRedirect('/matches');
        $p = $u->fresh()->profile;
        $this->assertSame('Palestine', $p->nationality);
        $this->assertNull($p->has_english_test);
        $this->assertTrue($p->has_moi);

        $this->put('/profile', ['has_moi' => '0'])->assertRedirect();
        $p = $u->fresh()->profile;
        $this->assertFalse($p->has_moi);
        $this->assertNull($p->nationality);
        $this->assertSame(1, \App\Models\UserProfile::count());
    }

    public function test_profile_validation(): void
    {
        $this->actingAs(User::factory()->create());
        $this->put('/profile', ['nationality' => 'Atlantis'])->assertSessionHasErrors('nationality');
        $this->put('/profile', ['average_percent' => '140'])->assertSessionHasErrors('average_percent');
        $this->put('/profile', ['birth_date' => '2999-01-01'])->assertSessionHasErrors('birth_date');
        $this->put('/profile', ['target_level' => 'x'])->assertSessionHasErrors('target_level');
        $this->put('/profile', ['has_moi' => 'maybe'])->assertSessionHasErrors('has_moi');
    }

    public function test_matches_page_groups_and_requires_login(): void
    {
        $this->get('/matches')->assertRedirect('/login');
        $this->s(['title_en' => 'Good One', 'level' => 'master', 'eligible_nationalities' => ['Palestine'], 'min_average_percent' => 70, 'max_age' => 35, 'requires_english_proof' => false]);
        $this->s(['title_en' => 'Wrong Level', 'level' => 'phd']);
        $this->s(['title_en' => 'Old One', 'deadline' => today()->subDays(3)]);
        $u = User::factory()->create();
        $this->actingAs($u);
        $this->put('/profile', ['nationality' => 'Palestine', 'target_level' => 'master', 'average_percent' => '80', 'birth_date' => today()->subYears(24)->format('Y-m-d')]);
        $this->get('/lang/en');
        $html = $this->get('/matches')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/Likely eligible.*Good One.*Check details.*Not eligible.*Wrong Level.*Closed.*Old One/s', $html);
    }

    public function test_matches_page_does_not_leak_other_users_profiles(): void
    {
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->actingAs($a)->put('/profile', ['nationality' => 'Egypt', 'target_level' => 'phd']);
        $this->actingAs($b)->get('/profile')->assertOk()->assertDontSee('selected value="Egypt"', false);
        $this->assertNull($b->fresh()->profile);
    }
}
