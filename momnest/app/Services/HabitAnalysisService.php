<?php

namespace App\Services;

use App\Models\Nutrient;
use App\Models\PregnancyProfile;
use Illuminate\Support\Facades\DB;

class HabitAnalysisService
{
    public function __construct(private NutritionCalculationService $nutrition) {}

    public function summarize(PregnancyProfile $profile, string $start, string $end): array
    {
        $meals = DB::table('meal_items')->where('pregnancy_profile_id', $profile->id)
            ->where('recorded_at', '>=', $start)->where('recorded_at', '<', $end);
        $water = DB::table('water_logs')->where('pregnancy_profile_id', $profile->id)
            ->where('recorded_at', '>=', $start)->where('recorded_at', '<', $end);

        $nutrientEntries = (clone $meals)->join('meal_item_nutrients as n', 'meal_items.id', '=', 'n.meal_item_id');
        $daily = (clone $nutrientEntries)
            ->selectRaw('CAST(recorded_at AS date) as day, n.nutrient_code as code, SUM(n.amount) as total')
            ->groupByRaw('CAST(recorded_at AS date), n.nutrient_code')->orderBy('day')->get();
        $waterDays = (clone $water)->selectRaw('CAST(recorded_at AS date) as day, SUM(ml) as total')
            ->groupByRaw('CAST(recorded_at AS date)')->orderBy('day')->pluck('total', 'day');
        $dailyByCode = $daily->groupBy('code')->map(fn ($rows) => $rows->pluck('total', 'day'));
        $dailyByCode->put('water', $waterDays);
        $goals = $this->nutrition->goals($profile);
        $labels = Nutrient::query()->get(['code', 'label'])->pluck('label', 'code');
        $goalResults = $goals->map(function ($goal, $code) use ($dailyByCode, $labels) {
            $values = $dailyByCode->get($code, collect());

            return [
                'label' => $labels->get($code, $code), 'goal' => (float) $goal, 'tracked' => $values->count(),
                'met' => $values->filter(fn ($amount) => $amount >= $goal)->count(),
                'percent' => $values->isEmpty() ? null : round(100 * $values->avg() / $goal, 1),
            ];
        });
        $mealEnergy = (clone $nutrientEntries)->where('n.nutrient_code', 'calories')
            ->selectRaw('CAST(recorded_at AS date) as day, meal, SUM(n.amount) as total')
            ->groupByRaw('CAST(recorded_at AS date), meal')->orderBy('day')->get();
        // DATEPART(dw) varies with DATEFIRST. The date below was a Monday.
        $weekday = "((DATEDIFF(day, '19000101', recorded_at) % 7 + 7) % 7)";
        $heatmap = (clone $meals)->selectRaw("$weekday as weekday, DATEPART(hour, recorded_at) as hour, COUNT(*) as total")
            ->groupByRaw("$weekday, DATEPART(hour, recorded_at)")->get()->groupBy('weekday')
            ->map(fn ($hours) => $hours->pluck('total', 'hour'));

        return [
            'meal_hours' => (clone $meals)->selectRaw('DATEPART(hour, recorded_at) as hour, COUNT(*) as total')
                ->groupByRaw('DATEPART(hour, recorded_at)')->pluck('total', 'hour'),
            'water_hours' => (clone $water)->selectRaw('DATEPART(hour, recorded_at) as hour, SUM(ml) as total')
                ->groupByRaw('DATEPART(hour, recorded_at)')->pluck('total', 'hour'),
            'popular' => (clone $meals)->groupBy('food_name')
                ->selectRaw('food_name, COUNT(*) as total')->orderByDesc('total')->limit(5)->pluck('total', 'food_name'),
            'water_days' => $waterDays, 'energy_days' => $dailyByCode->get('calories', collect()),
            'goal_results' => $goalResults, 'energy_by_meal' => $mealEnergy, 'heatmap' => $heatmap,
        ];
    }
}
