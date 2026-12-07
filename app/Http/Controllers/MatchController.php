<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Services\EligibilityMatcher;
use Illuminate\Http\Request;

class MatchController extends Controller
{
    public function index(Request $request)
    {
        $profile = $request->user()->profile;
        $groups = ['likely' => [], 'check' => [], 'not_eligible' => [], 'closed' => []];

        foreach (Scholarship::approved()->orderByRaw('deadline IS NULL')->orderBy('deadline')->get() as $s) {
            $result = EligibilityMatcher::evaluate($s, $profile);
            $groups[$result['verdict']][] = ['scholarship' => $s, 'reasons' => $result['reasons']];
        }

        return view('matches.index', ['groups' => $groups, 'hasProfile' => $profile !== null]);
    }
}
