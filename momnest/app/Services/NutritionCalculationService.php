<?php

namespace App\Services;

use App\Models\PregnancyProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class NutritionCalculationService
{
    public function totals(PregnancyProfile $profile, string $from, string $until): Collection
    {
        return DB::table('meal_item_nutrients as n')
            ->join('meal_items as m', 'm.id', '=', 'n.meal_item_id')
            ->where('m.pregnancy_profile_id', $profile->id)
            ->where('m.recorded_at', '>=', $from)->where('m.recorded_at', '<', $until)
            ->groupBy('n.nutrient_code')
            ->selectRaw('n.nutrient_code, SUM(n.amount) as amount')
            ->pluck('amount', 'nutrient_code');
    }

    public function goals(PregnancyProfile $profile): Collection
    {
        $goals = DB::table('nutrition_goals')->where('pregnancy_profile_id', $profile->id)->pluck('amount', 'nutrient_code');
        $trimester = app(PregnancyCalculationService::class)->calculate($profile)['trimester'];
        $estimate = $this->energyEstimate($profile, $trimester);

        return $goals->has('calories') || $estimate === null ? $goals : $goals->put('calories', $estimate);
    }

    public function energyEstimate(PregnancyProfile $profile, int $trimester): ?int
    {
        $age = $profile->birth_date->age;
        if ($profile->multiple || $profile->special_care || $age < 19 || $age > 50) {
            return null;
        }

        $activity = match ($profile->activity) {
            'moderate' => 1.12,
            'high' => 1.27,
            default => 1.0,
        };
        $baseline = 354 - 6.91 * $age + $activity * (9.36 * $profile->starting_kg + 7.26 * $profile->height_cm);
        $increment = match ($trimester) {
            2 => 340,
            3 => 450,
            default => 0,
        };

        return (int) round($baseline + $increment);
    }

    public static function portion(float $amount, float $grams, float $standardGrams): float
    {
        return round($amount * $grams / $standardGrams, 4);
    }
}
