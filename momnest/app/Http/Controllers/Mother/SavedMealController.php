<?php

namespace App\Http\Controllers\Mother;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ActivePregnancy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SavedMealController extends Controller
{
    public function store(Request $request)
    {
        $profile = ActivePregnancy::profile($request);
        $data = $request->validate(['name' => 'required|string|max:100', 'meal' => 'required|in:breakfast,lunch,dinner,snack', 'day' => 'required|date_format:Y-m-d|before_or_equal:today']);
        DB::transaction(function () use ($data, $profile) {
            $meals = DB::table('meal_items')->where('pregnancy_profile_id', $profile->id)->where('meal', $data['meal'])
                ->whereDate('recorded_at', $data['day'])->lockForUpdate()->get();
            if ($meals->isEmpty()) {
                throw ValidationException::withMessages(['day' => 'Chưa ghi món nào trong bữa đã chọn.']);
            }

            $saved = DB::table('saved_meals')->insertGetId([
                'pregnancy_profile_id' => $profile->id, 'name' => $data['name'], 'meal' => $data['meal'],
                'created_at' => now(), 'updated_at' => now(),
            ]);
            foreach ($meals as $meal) {
                $item = DB::table('saved_meal_items')->insertGetId([
                    'saved_meal_id' => $saved, 'food_id' => $meal->food_id, 'food_name' => $meal->food_name, 'grams' => $meal->grams,
                ]);
                foreach (DB::table('meal_item_nutrients')->where('meal_item_id', $meal->id)->get() as $nutrient) {
                    DB::table('saved_meal_nutrients')->insert([
                        'saved_meal_item_id' => $item, 'nutrient_code' => $nutrient->nutrient_code, 'amount' => $nutrient->amount,
                    ]);
                }
            }
        });

        return back()->with('status', 'Đã lưu bữa thường dùng.');
    }

    public function use(Request $request, int $entry)
    {
        $profile = ActivePregnancy::profile($request);
        DB::transaction(function () use ($profile, $entry) {
            $saved = DB::table('saved_meals')->where('pregnancy_profile_id', $profile->id)->where('id', $entry)->lockForUpdate()->first();
            abort_unless($saved, 404);
            foreach (DB::table('saved_meal_items')->where('saved_meal_id', $saved->id)->get() as $item) {
                $meal = DB::table('meal_items')->insertGetId([
                    'pregnancy_profile_id' => $profile->id, 'food_id' => $item->food_id, 'food_name' => $item->food_name,
                    'recorded_at' => now(), 'meal' => $saved->meal, 'grams' => $item->grams,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                foreach (DB::table('saved_meal_nutrients')->where('saved_meal_item_id', $item->id)->get() as $nutrient) {
                    DB::table('meal_item_nutrients')->insert([
                        'meal_item_id' => $meal, 'nutrient_code' => $nutrient->nutrient_code, 'amount' => $nutrient->amount,
                    ]);
                }
            }
        });

        return back()->with('status', 'Đã thêm bữa thường dùng vào nhật ký.');
    }

    public function delete(Request $request, int $entry)
    {
        $deleted = DB::table('saved_meals')->where('pregnancy_profile_id', ActivePregnancy::profile($request)->id)->where('id', $entry)->delete();
        abort_unless($deleted, 404);

        return back()->with('status', 'Đã xóa bữa thường dùng.');
    }
}
