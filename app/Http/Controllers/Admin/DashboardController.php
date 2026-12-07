<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\Scholarship;
use App\Models\User;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $byStatus = Application::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $appStatus = collect(Application::STATUSES)->mapWithKeys(fn ($s) => [$s => (int) ($byStatus[$s] ?? 0)]);

        $byCountry = Scholarship::approved()->selectRaw('country, count(*) as n')->whereNotNull('country')
            ->groupBy('country')->orderByDesc('n')->limit(8)->pluck('n', 'country');

        $listing = collect([Scholarship::STATUS_APPROVED, Scholarship::STATUS_PENDING, Scholarship::STATUS_REJECTED])
            ->mapWithKeys(fn ($s) => [$s => Scholarship::where('status', $s)->count()]);

        $popular = Scholarship::approved()->withCount('applications')->orderByDesc('applications_count')->limit(5)->get()
            ->filter(fn ($s) => $s->applications_count > 0);

        $unknownFunding = Scholarship::approved()->where(fn ($q) => $q->whereNull('covers_tuition')->orWhereNull('covers_stipend')
            ->orWhereNull('covers_housing')->orWhereNull('covers_flights'))->count();

        return view('admin.dashboard', [
            'users' => User::count(),
            'scholarships' => Scholarship::approved()->count(),
            'pending' => $listing[Scholarship::STATUS_PENDING],
            'applications' => Application::count(),
            'appStatus' => $appStatus,
            'byCountry' => $byCountry,
            'listing' => $listing,
            'popular' => $popular,
            'unknownFunding' => $unknownFunding,
        ]);
    }
}
