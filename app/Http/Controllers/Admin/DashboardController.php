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
        return view('admin.dashboard', [
            'users' => User::count(),
            'scholarships' => Scholarship::approved()->count(),
            'pending' => Scholarship::where('status', Scholarship::STATUS_PENDING)->count(),
            'applications' => Application::count(),
        ]);
    }
}
