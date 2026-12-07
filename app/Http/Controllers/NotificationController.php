<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Services\DeadlineReminders;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        DeadlineReminders::sync($request->user());

        return view('notifications.index', [
            'notifications' => AppNotification::where('user_id', $request->user()->id)->latest('id')->paginate(20),
        ]);
    }

    public function readAll(Request $request): RedirectResponse
    {
        AppNotification::where('user_id', $request->user()->id)->whereNull('read_at')->update(['read_at' => now()]);

        return back();
    }
}
