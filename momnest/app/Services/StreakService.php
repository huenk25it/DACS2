<?php

namespace App\Services;

use App\Models\PregnancyProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class StreakService
{
    public function summary(PregnancyProfile $profile): array
    {
        $days = collect();
        foreach (['meal_items', 'water_logs', 'mood_logs', 'symptom_logs'] as $table) {
            $days = $days->merge(DB::table($table)
                ->where('pregnancy_profile_id', $profile->id)
                ->selectRaw('DISTINCT CAST(recorded_at AS date) AS day')
                ->pluck('day')->map(fn ($day) => substr((string) $day, 0, 10)));
        }
        $days = $days->unique()->sort()->values();
        $previous = null;
        $run = $longest = 0;
        foreach ($days as $day) {
            $date = CarbonImmutable::parse($day);
            $run = $previous?->addDay()->isSameDay($date) ? $run + 1 : 1;
            $longest = max($longest, $run);
            $previous = $date;
        }

        return ['current' => $previous && ($previous->isToday() || $previous->isYesterday()) ? $run : 0,
            'longest' => $longest, 'total' => $days->count()];
    }
}
