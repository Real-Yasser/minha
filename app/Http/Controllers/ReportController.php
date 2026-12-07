<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Scholarship;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    public function store(Request $request, Scholarship $scholarship): RedirectResponse
    {
        abort_unless($scholarship->status === Scholarship::STATUS_APPROVED, 404);
        $data = $request->validate(['message' => ['required', 'string', 'min:5', 'max:500']]);
        $who = $request->user();

        foreach (User::where('role', User::ROLE_ADMIN)->get() as $admin) {
            // One open report per student and scholarship: a new one replaces the old text.
            $n = AppNotification::where('user_id', $admin->id)->where('key', 'report:'.$scholarship->id.':'.$who->id)->first() ?? new AppNotification();
            $n->forceFill([
                'user_id' => $admin->id,
                'key' => 'report:'.$scholarship->id.':'.$who->id,
                'message_en' => "Report from {$who->name} on \"{$scholarship->title_en}\": {$data['message']}",
                'message_ar' => "بلاغ من {$who->name} عن \"{$scholarship->title()}\": {$data['message']}",
                'read_at' => null,
            ])->save();
        }

        return back()->with('status', __('Thanks. An admin will check this listing.'));
    }
}
