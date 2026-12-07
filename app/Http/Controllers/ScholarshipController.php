<?php

namespace App\Http\Controllers;

use App\Models\Scholarship;
use Illuminate\Http\Request;

class ScholarshipController extends Controller
{
    public const COVERS = ['tuition', 'stipend', 'housing', 'flights'];

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'country' => ['nullable', 'string', 'max:80'],
            'level' => ['nullable', 'in:'.implode(',', Scholarship::LEVELS)],
            'covers' => ['nullable', 'array'],
            'covers.*' => ['in:'.implode(',', self::COVERS)],
            'open' => ['nullable', 'boolean'],
        ]);

        $query = Scholarship::approved();

        if (! empty($filters['q'])) {
            $term = '%'.addcslashes($filters['q'], '%_\\').'%';
            $query->where(function ($q) use ($term) {
                $q->where('title_en', 'like', $term)
                    ->orWhere('title_ar', 'like', $term)
                    ->orWhere('provider_en', 'like', $term)
                    ->orWhere('provider_ar', 'like', $term)
                    ->orWhere('field', 'like', $term);
            });
        }
        if (! empty($filters['country'])) {
            $query->where('country', $filters['country']);
        }
        if (! empty($filters['level'])) {
            $query->where('level', $filters['level']);
        }
        foreach ($filters['covers'] ?? [] as $cover) {
            $query->where('covers_'.$cover, true);
        }
        if ($request->boolean('open')) {
            $query->whereNotNull('deadline')->whereDate('deadline', '>=', today());
        }

        // upcoming deadlines first, no deadline last
        $scholarships = $query
            ->orderByRaw('deadline IS NULL')
            ->orderBy('deadline')
            ->orderBy('id')
            ->paginate(12)
            ->withQueryString();

        $countries = Scholarship::approved()->distinct()->orderBy('country')->pluck('country');

        return view('scholarships.index', compact('scholarships', 'countries'));
    }

    public function show(Scholarship $scholarship)
    {
        abort_unless($scholarship->status === Scholarship::STATUS_APPROVED, 404);

        $scholarship->load('deadlines.dependsOn');

        return view('scholarships.show', compact('scholarship'));
    }
}
