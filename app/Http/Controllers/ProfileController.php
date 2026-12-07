<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use App\Models\UserProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    public function edit(Request $request)
    {
        return view('profile.edit', ['profile' => $request->user()->profile ?? new UserProfile]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nationality' => ['nullable', Rule::in(array_keys(config('countries')))],
            'target_level' => ['nullable', Rule::in(Scholarship::LEVELS)],
            'birth_date' => ['nullable', 'date', 'before:today', 'after:1900-01-01'],
            'average_percent' => ['nullable', 'numeric', 'between:0,100'],
            'has_english_test' => ['nullable', Rule::in(['', '0', '1'])],
            'has_moi' => ['nullable', Rule::in(['', '0', '1'])],
        ]);

        // '' means "not answered" (null), never silently "no"
        foreach (['has_english_test', 'has_moi'] as $f) {
            $data[$f] = ($data[$f] ?? '') === '' ? null : $data[$f] === '1';
        }
        foreach (['nationality', 'target_level', 'birth_date', 'average_percent'] as $f) {
            if (($data[$f] ?? '') === '') {
                $data[$f] = null;
            }
        }

        $profile = UserProfile::where('user_id', $request->user()->id)->first() ?? new UserProfile;
        $profile->fill($data);
        $profile->user_id = $request->user()->id;
        $profile->save();

        return redirect()->route('matches.index')->with('status', __('Saved.'));
    }
}
