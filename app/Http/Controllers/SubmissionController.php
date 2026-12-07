<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SubmissionController extends Controller
{
    public const MAX_PENDING = 10;

    public function index(Request $request)
    {
        return view('submissions.index', [
            'scholarships' => Scholarship::where('submitted_by', $request->user()->id)->latest('id')->get(),
        ]);
    }

    public function create()
    {
        return view('submissions.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'title_en' => ['required_without:title_ar', 'nullable', 'string', 'max:255'],
            'title_ar' => ['required_without:title_en', 'nullable', 'string', 'max:255'],
            'provider_en' => ['nullable', 'string', 'max:255'],
            'country' => ['required', Rule::in(array_keys(config('countries')))],
            'level' => ['required', Rule::in(Scholarship::LEVELS)],
            'field' => ['nullable', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:3000'],
            'deadline' => ['nullable', 'date'],
            'source_url' => ['required', 'url:http,https', 'max:500'],
        ]);

        // Same official page already listed (any status): do not create a duplicate.
        $norm = rtrim(strtolower($data['source_url']), '/');
        if (Scholarship::pluck('source_url')->contains(fn ($u) => rtrim(strtolower((string) $u), '/') === $norm)) {
            return back()->withInput()->withErrors(['source_url' => __('This official page is already in the list or waiting for review.')]);
        }

        $pending = Scholarship::where('submitted_by', $request->user()->id)->where('status', Scholarship::STATUS_PENDING)->count();
        if ($pending >= self::MAX_PENDING) {
            return back()->withInput()->withErrors(['source_url' => __('You have too many submissions waiting for review.')]);
        }

        $s = new Scholarship($data);
        $s->title_en = $data['title_en'] ?? '';
        $s->title_ar = $data['title_ar'] ?? '';
        $s->status = Scholarship::STATUS_PENDING; // never from input
        $s->submitted_by = $request->user()->id;
        // funding parts and rules stay unknown (null) until an admin verifies them
        $s->save();

        return redirect()->route('submissions.index')->with('status', __('Thank you. An admin will review your submission.'));
    }
}
