<?php

namespace App\Services;

use App\Models\Food;
use App\Models\Nutrient;
use App\Models\PregnancyProfile;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class JournalService
{
    public function meal(PregnancyProfile $profile, array $input, ?int $id = null): void
    {
        DB::transaction(function () use ($profile, $input, $id) {
            $food = empty($input['food_id']) ? null : Food::where('active', true)->lockForUpdate()
                ->with('nutrients')->findOrFail($input['food_id']);
            $entry = [
                'food_id' => $food?->id, 'food_name' => $food?->name ?? $input['food_name'],
                'meal' => $input['meal'], 'grams' => $input['grams'],
                'recorded_at' => Carbon::parse($input['recorded_at'])->format('Y-m-d H:i:s'), 'updated_at' => now(),
            ];

            if ($id !== null) {
                $previous = DB::table('meal_items')->where('pregnancy_profile_id', $profile->id)
                    ->where('id', $id)->lockForUpdate()->first();
                abort_unless($previous, 404);

                if ((int) $previous->food_id === (int) $entry['food_id'] && $food) {
                    $values = DB::table('meal_item_nutrients')->where('meal_item_id', $id)->pluck('amount', 'nutrient_code')
                        ->map(fn ($amount) => NutritionCalculationService::portion($amount, $input['grams'], $previous->grams));
                }

                DB::table('meal_items')->where('id', $id)->update($entry);
                DB::table('meal_item_nutrients')->where('meal_item_id', $id)->delete();
            } else {
                $id = DB::table('meal_items')->insertGetId($entry + [
                    'pregnancy_profile_id' => $profile->id, 'created_at' => now(),
                ]);
            }

            $values ??= $food
                ? $food->nutrients->mapWithKeys(fn ($nutrient) => [
                    $nutrient->code => NutritionCalculationService::portion($nutrient->pivot->amount, $input['grams'], $food->portion_g),
                ])
                : collect($input['nutrients'] ?? [])->intersectByKeys(Nutrient::all()->keyBy('code'))
                    ->filter(fn ($amount) => $amount !== null);
            foreach ($values as $code => $amount) {
                DB::table('meal_item_nutrients')->insert(['meal_item_id' => $id, 'nutrient_code' => $code, 'amount' => $amount]);
            }
        });
    }

    public function copyPrevious(PregnancyProfile $profile, string $meal): int
    {
        return DB::transaction(function () use ($profile, $meal) {
            $yesterday = today()->subDay();
            $entries = DB::table('meal_items')->where('pregnancy_profile_id', $profile->id)->where('meal', $meal)
                ->where('recorded_at', '>=', $yesterday)->where('recorded_at', '<', today())->get();

            foreach ($entries as $entry) {
                $data = (array) $entry;
                unset($data['id']);
                $data['recorded_at'] = Carbon::parse($entry->recorded_at)->addDay()->min(now())->format('Y-m-d H:i:s');
                $data['created_at'] = $data['updated_at'] = now();
                $id = DB::table('meal_items')->insertGetId($data);
                foreach (DB::table('meal_item_nutrients')->where('meal_item_id', $entry->id)->get() as $value) {
                    DB::table('meal_item_nutrients')->insert([
                        'meal_item_id' => $id, 'nutrient_code' => $value->nutrient_code, 'amount' => $value->amount,
                    ]);
                }
            }

            return $entries->count();
        });
    }
}
