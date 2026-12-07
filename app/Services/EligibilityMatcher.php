<?php

namespace App\Services;

use App\Models\Scholarship;
use App\Models\UserProfile;

/**
 * Rule-based matcher. No AI, no guessing:
 *  - a hard rule the student clearly fails      -> not_eligible
 *  - a rule we cannot judge (unknown on either side) -> "unknown", never treated as a pass or a fail
 *  - verdict: not_eligible if any hard fail; else check if anything is unknown or a language gap;
 *    else likely. "likely" still means: read the official source.
 */
class EligibilityMatcher
{
    public const LIKELY = 'likely';
    public const CHECK = 'check';
    public const NOT_ELIGIBLE = 'not_eligible';
    public const CLOSED = 'closed';

    /** @return array{verdict:string, reasons:array<int,array{status:string,text:string}>} */
    public static function evaluate(Scholarship $s, ?UserProfile $p): array
    {
        $r = [];
        $add = function (string $status, string $text) use (&$r) {
            $r[] = ['status' => $status, 'text' => $text];
        };

        // level
        if ($p?->target_level === null) {
            $add('unknown', __('Set your target level in your profile.'));
        } elseif ($p->target_level === $s->level) {
            $add('ok', __('Level matches: :l.', ['l' => __('level.'.$s->level)]));
        } else {
            $add('fail', __('This is a :a scholarship, you are looking for :b.', ['a' => __('level.'.$s->level), 'b' => __('level.'.$p->target_level)]));
        }

        // nationality (structured list)
        $nat = $s->eligible_nationalities;
        if (empty($nat)) {
            $add('unknown', __('Eligible nationalities are not recorded. Read the official source.'));
        } elseif ($p?->nationality === null) {
            $add('unknown', __('Set your nationality in your profile.'));
        } elseif (in_array($p->nationality, $nat, true)) {
            $add('ok', __('Your nationality is on the eligible list.'));
        } else {
            $add('fail', __('Your nationality is not on the eligible list.'));
        }

        // minimum average
        if ($s->min_average_percent === null) {
            $add('unknown', __('Minimum average is not recorded.'));
        } elseif ($p?->average_percent === null) {
            $add('unknown', __('Add your average to your profile (minimum is :m%).', ['m' => rtrim(rtrim((string) $s->min_average_percent, '0'), '.')]));
        } elseif ((float) $p->average_percent >= (float) $s->min_average_percent) {
            $add('ok', __('Your average meets the minimum (:m%).', ['m' => rtrim(rtrim((string) $s->min_average_percent, '0'), '.')]));
        } else {
            $add('fail', __('Your average is below the minimum (:m%).', ['m' => rtrim(rtrim((string) $s->min_average_percent, '0'), '.')]));
        }

        // age
        if ($s->max_age === null) {
            $add('unknown', __('Age limit is not recorded.'));
        } elseif ($p?->birth_date === null) {
            $add('unknown', __('Add your birth date to your profile (age limit :a).', ['a' => $s->max_age]));
        } elseif ($p->age() <= $s->max_age) {
            $add('ok', __('You are within the age limit (:a).', ['a' => $s->max_age]));
        } else {
            $add('fail', __('You are over the age limit (:a).', ['a' => $s->max_age]));
        }

        // english proof: soft, it can be fixed
        if ($s->requires_english_proof === null) {
            $add('unknown', __('English proof rules are not recorded.'));
        } elseif ($s->requires_english_proof === false) {
            $add('ok', __('No English proof is required.'));
        } elseif ($p?->has_english_test) {
            $add('ok', __('You have an English test.'));
        } elseif ($s->accepts_moi === true && $p?->has_moi) {
            $add('ok', __('Your medium-of-instruction letter is accepted.'));
        } elseif ($p?->has_english_test === null && $p?->has_moi === null) {
            $add('unknown', __('Tell us about your English proof in your profile.'));
        } else {
            $add('gap', __('You still need an English proof for this scholarship.'));
        }

        $statuses = array_column($r, 'status');
        if ($s->deadline && $s->deadline->lt(today())) {
            $verdict = self::CLOSED;
        } elseif (in_array('fail', $statuses, true)) {
            $verdict = self::NOT_ELIGIBLE;
        } elseif (in_array('unknown', $statuses, true) || in_array('gap', $statuses, true)) {
            $verdict = self::CHECK;
        } else {
            $verdict = self::LIKELY;
        }

        return ['verdict' => $verdict, 'reasons' => $r];
    }
}
