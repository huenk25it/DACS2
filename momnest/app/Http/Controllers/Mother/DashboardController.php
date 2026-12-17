<?php

namespace App\Http\Controllers\Mother;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ActivePregnancy;
use App\Models\Food;
use App\Models\Nutrient;
use App\Services\BadgeService;
use App\Services\FoodSafetyService;
use App\Services\HabitAnalysisService;
use App\Services\NutritionCalculationService;
use App\Services\PregnancyCalculationService;
use App\Services\PregnancyWeekGuide;
use App\Services\RecommendationService;
use App\Services\StreakService;
use App\Services\WeightTrackingService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function __invoke(Request $request, PregnancyCalculationService $pregnancy, NutritionCalculationService $nutrition, WeightTrackingService $weights, StreakService $streaks, RecommendationService $recommendations, BadgeService $badges)
    {
        $profile = ActivePregnancy::profile($request);
        $progress = $pregnancy->calculate($profile);
        $streak = $streaks->summary($profile);
        $measurements = DB::table('weight_logs')->where('pregnancy_profile_id', $profile->id)->orderBy('recorded_on')->get();
        $totals = $nutrition->totals($profile, today()->toDateTimeString(), today()->addDay()->toDateTimeString());
        $water = DB::table('water_logs')->where('pregnancy_profile_id', $profile->id)
            ->where('recorded_at', '>=', today())->where('recorded_at', '<', today()->addDay())->sum('ml');

        return view('mother.dashboard', [
            'profile' => $profile, 'progress' => $progress,
            'measurements' => $measurements, 'range' => $weights->referenceRange($profile),
            'weightTrend' => $weights->trend($profile, $measurements, $progress),
            'weightChart' => $weights->chart($profile, $measurements, $progress),
            'weekGuide' => app(PregnancyWeekGuide::class)->week($progress['week']),
            'goals' => $nutrition->goals($profile), 'totals' => $totals, 'water' => $water,
            'streak' => $streak, 'badges' => $badges->earned($profile, $streak, $progress['week']), 'nutrients' => Nutrient::all()->keyBy('code'),
            'suggestions' => $recommendations->suggest($profile, $progress['trimester'])->take(3),
            'appointments' => DB::table('appointments')->where('pregnancy_profile_id', $profile->id)
                ->where('recorded_at', '>=', now())->orderBy('recorded_at')->limit(3)->get(),
        ]);
    }

    public function analytics(Request $request, HabitAnalysisService $analysis)
    {
        $profile = ActivePregnancy::profile($request);
        $request->validate(['from' => 'nullable|date_format:Y-m-d', 'to' => 'nullable|date_format:Y-m-d']);
        $to = CarbonImmutable::parse($request->input('to') ?: today());
        $from = CarbonImmutable::parse($request->input('from') ?: $to->subDays(6));
        if ($from->gt($to) || $from->diffInDays($to) > 365) {
            throw ValidationException::withMessages(['from' => 'Chọn khoảng ngày hợp lệ, tối đa 366 ngày.'])
                ->redirectTo(route('mother.analytics'));
        }
        $stats = $analysis->summarize($profile, $from->toDateString(), $to->addDay()->toDateString());

        return $request->expectsJson()
            ? response()->json($stats)
            : view('mother.analytics', compact('stats', 'from', 'to'));
    }

    public function suggestions(Request $request, RecommendationService $recommendations, PregnancyCalculationService $pregnancy, FoodSafetyService $safety)
    {
        $profile = ActivePregnancy::profile($request);
        $trimester = $pregnancy->calculate($profile)['trimester'];
        $suggestions = $recommendations->suggest($profile, $trimester);
        $menus = collect();
        if (! $profile->special_care && ! $profile->multiple) {
            $menus = DB::table('sample_menus')->where('published', true)
                ->where(fn ($query) => $query->whereNull('trimester')->orWhere('trimester', $trimester))
                ->orderBy('name')->get();
            $items = DB::table('sample_menu_items')->whereIn('sample_menu_id', $menus->pluck('id'))->get();
            $foods = Food::with('stageWarnings', 'ingredients.stageWarnings')->whereIn('id', $items->pluck('food_id'))->get()->keyBy('id');
            $menus = $menus->filter(function ($menu) use ($items, $foods, $safety, $profile, $trimester) {
                $menu->items = $items->where('sample_menu_id', $menu->id)->map(function ($item) use ($foods) {
                    $item->food = $foods->get($item->food_id);

                    return $item;
                });

                return $menu->items->isNotEmpty() && $menu->items->every(fn ($item) => $item->food && $safety->eligible($item->food, $profile, $trimester));
            });
        }

        return view('mother.suggestions', compact('suggestions', 'menus'));
    }
}
