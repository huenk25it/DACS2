<?php

namespace App\Services;

use App\Models\Food;
use App\Models\PregnancyProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class RecommendationService
{
    public function __construct(
        private FoodSafetyService $safety,
        private NutritionCalculationService $nutrition,
    ) {}

    public function suggest(PregnancyProfile $profile, int $trimester): Collection
    {
        if ($profile->special_care || $profile->multiple) {
            return collect();
        }
        $goals = $this->nutrition->goals($profile)->except(['water']);
        $today = $this->nutrition->totals($profile, today()->toDateTimeString(), today()->addDay()->toDateTimeString());
        $remaining = $goals->map(fn ($goal, $code) => max(0, $goal - $today->get($code, 0)));
        $lowDays = [];
        for ($day = 1; $day <= 7; $day++) {
            $date = today()->subDays($day);
            $totals = $this->nutrition->totals($profile, $date->toDateTimeString(), $date->copy()->addDay()->toDateTimeString());
            foreach ($totals as $code => $value) {
                if ($goals->has($code) && $value < $goals[$code]) {
                    $lowDays[$code] = ($lowDays[$code] ?? 0) + 1;
                }
            }
        }

        $feedback = DB::table('recommendation_feedback')->where('user_id', $profile->user_id)->pluck('liked', 'food_id');
        $favorites = DB::table('favorite_foods')->where('user_id', $profile->user_id)->pluck('food_id');
        $recent = DB::table('meal_items')->where('pregnancy_profile_id', $profile->id)
            ->where('recorded_at', '>=', today()->subDays(7))->whereNotNull('food_id')
            ->groupBy('food_id')->selectRaw('food_id, COUNT(*) AS uses_count')->pluck('uses_count', 'food_id');

        return Food::where('active', true)->where('status', 'reviewed')->where('safety', 'safe')->with('nutrients', 'source', 'stageWarnings', 'ingredients.stageWarnings')->get()
            ->filter(fn (Food $food) => $this->safety->eligible($food, $profile, $trimester))
            ->filter(fn (Food $food) => ! $feedback->has($food->id) || $feedback[$food->id])
            ->map(function (Food $food) use ($remaining, $goals, $lowDays, $favorites, $feedback, $recent, $trimester) {
                $values = $food->nutrients->mapWithKeys(fn ($nutrient) => [$nutrient->code => (float) $nutrient->pivot->amount]);
                if ($remaining->has('calories') && (! $values->has('calories') || $values['calories'] <= 0 || $remaining['calories'] <= 0)) {
                    return null;
                }

                $scale = $remaining->has('calories')
                    ? min(1, $remaining['calories'] / $values['calories']) : 1;
                $grams = floor($food->portion_g * $scale);
                if ($grams < $food->portion_g / 4) {
                    return null;
                }

                $scaled = $values->map(fn ($amount) => NutritionCalculationService::portion($amount, $grams, $food->portion_g));
                $contributions = $remaining->except('calories')->filter(fn ($value) => $value > 0)
                    ->map(fn ($amount, $code) => min(100, 100 * $scaled->get($code, 0) / $amount));
                $history = collect($lowDays)->except('calories')->map(
                    fn ($days, $code) => min(100, 100 * $scaled->get($code, 0) / $goals[$code]) * $days / 7
                );
                $energy = $remaining->has('calories') ? min(100, 100 * $scaled['calories'] / $remaining['calories']) : 50;
                $score = .35 * ($contributions->avg() ?? 0) + .20 * $energy
                    + .15 * ($history->avg() ?? 0) + .15 * ($favorites->contains($food->id) || $feedback->get($food->id) ? 100 : 50)
                    + .10 * ((int) $food->trimester === $trimester ? 100 : 70)
                    + .05 * (100 / (1 + $recent->get($food->id, 0)));

                return ['food' => $food, 'grams' => $grams, 'score' => round($score),
                    'contributions' => $contributions->filter()->sortDesc()->take(3)->keys(), 'nutrition' => $scaled];
            })->filter()->sortByDesc('score')->take(5)->values();
    }
}
