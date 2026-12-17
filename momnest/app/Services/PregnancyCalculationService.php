<?php

namespace App\Services;

use App\Models\PregnancyProfile;
use Carbon\CarbonImmutable;

class PregnancyCalculationService
{
    public function calculate(PregnancyProfile $profile, ?CarbonImmutable $today = null): array
    {
        $today = ($today ?? CarbonImmutable::today())->startOfDay();
        $due = $profile->clinical_due_date ?? $profile->lmp->addDays(280);
        $anchor = $profile->clinical_due_date ? $due->subDays(280) : $profile->lmp;
        $days = max(0, (int) $anchor->diffInDays($today));
        $week = intdiv($days, 7);
        $bmi = (float) $profile->starting_kg / (((float) $profile->height_cm / 100) ** 2);

        return [
            'week' => $week, 'day' => $days % 7, 'trimester' => match (true) {
                $week < 14 => 1, $week < 28 => 2, default => 3,
            },
            'due' => $due, 'remaining' => (int) $today->diffInDays($due),
            'anchor' => $anchor,
            'progress' => min(100, round($days * 100 / 280, 1)),
            'bmi' => round($bmi, 2),
        ];
    }
}
