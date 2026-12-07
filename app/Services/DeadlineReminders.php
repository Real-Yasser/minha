<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\User;

/**
 * The free host has no cron, so reminders are created when the user visits.
 * For each open application with a future deadline, one notification is made
 * for the smallest threshold (30, 14, 7, 3, 1, 0 days) that has been reached.
 * A unique key per application and threshold prevents duplicates.
 */
class DeadlineReminders
{
    public const THRESHOLDS = [0, 1, 3, 7, 14, 30];

    public static function sync(User $user): int
    {
        $created = 0;
        $applications = $user->applications()
            ->whereIn('status', ['planned', 'preparing'])
            ->with('scholarship')
            ->get();

        foreach ($applications as $application) {
            $deadline = $application->scholarship?->deadline;
            if (! $deadline || $deadline->lt(today())) {
                continue;
            }
            $days = (int) today()->diffInDays($deadline, false);
            $threshold = collect(self::THRESHOLDS)->first(fn ($t) => $days <= $t);
            if ($threshold === null) {
                continue;
            }

            $s = $application->scholarship;
            $when = fn (string $lang) => $days === 0
                ? ($lang === 'ar' ? 'اليوم' : 'today')
                : ($lang === 'ar' ? "بعد {$days} يوم" : "in {$days} day".($days === 1 ? '' : 's'));

            $n = new AppNotification([
                'message_en' => "Deadline {$when('en')}: {$s->title_en} ({$deadline->format('Y-m-d')})",
                'message_ar' => "الموعد النهائي {$when('ar')}: {$s->title_ar} ({$deadline->format('Y-m-d')})",
            ]);
            $n->user_id = $user->id;
            $n->key = "app{$application->id}:d{$threshold}";

            if (! AppNotification::where('user_id', $user->id)->where('key', $n->key)->exists()) {
                $n->save();
                $created++;
            }
        }

        return $created;
    }
}
