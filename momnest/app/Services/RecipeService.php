<?php

namespace App\Services;

use App\Models\Food;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RecipeService
{
    public function saveIngredients(int $foodId, array $input): bool
    {
        $items = collect($input)->filter(fn ($row) => ! empty($row['food_id']) || isset($row['grams']));
        if ($items->contains(fn ($row) => empty($row['food_id']) || empty($row['grams']))) {
            $this->invalid('Mỗi nguyên liệu cần có thực phẩm và khối lượng.');
        }

        $ids = $items->map(fn ($row) => (int) $row['food_id'])->values();
        if ($ids->contains($foodId) || $ids->duplicates()->isNotEmpty()) {
            $this->invalid('Chọn nguyên liệu khác món đang sửa và chỉ chọn mỗi nguyên liệu một lần.');
        }
        if ($ids->isNotEmpty()) {
            if (DB::table('recipe_ingredients')->whereIn('recipe_food_id', $ids)->exists()
                || DB::table('recipe_ingredients')->where('ingredient_food_id', $foodId)->exists()) {
                $this->invalid('Công thức dùng thực phẩm đơn lẻ. Món đang làm nguyên liệu cần giữ ở dạng thực phẩm đơn lẻ.');
            }
            $active = Food::whereIn('id', $ids)->where('active', true)->orderBy('id')->lockForUpdate()->get();
            if ($active->count() !== $ids->count()) {
                $this->invalid('Một nguyên liệu đã bị ẩn. Hãy chọn nguyên liệu đang sử dụng.');
            }
        }

        DB::table('recipe_ingredients')->where('recipe_food_id', $foodId)->delete();
        foreach ($items as $row) {
            DB::table('recipe_ingredients')->insert([
                'recipe_food_id' => $foodId, 'ingredient_food_id' => $row['food_id'], 'grams' => $row['grams'],
            ]);
        }
        if ($items->isNotEmpty()) {
            $this->refresh($foodId);
        }

        return $items->isNotEmpty();
    }

    public function refreshDependentRecipes(int $ingredientId): void
    {
        foreach (DB::table('recipe_ingredients')->where('ingredient_food_id', $ingredientId)->pluck('recipe_food_id') as $id) {
            $this->refresh((int) $id);
        }
    }

    public function refresh(int $id): void
    {
        $recipe = Food::lockForUpdate()->findOrFail($id);
        $ingredients = $recipe->ingredients()->with('nutrients')->get();
        $values = collect();
        if ($ingredients->isNotEmpty()) {
            $codes = $ingredients->first()->nutrients->pluck('code');
            foreach ($ingredients as $ingredient) {
                $codes = $codes->intersect($ingredient->nutrients->pluck('code'));
            }

            foreach ($codes as $code) {
                $amount = $ingredients->sum(function ($ingredient) use ($code) {
                    $value = $ingredient->nutrients->firstWhere('code', $code)->pivot->amount;

                    return ((float) $value * (float) $ingredient->pivot->grams) / (float) $ingredient->portion_g;
                });
                if ($amount >= 100000000) {
                    $this->invalid('Giá trị dinh dưỡng tính từ nguyên liệu vượt giới hạn lưu trữ.');
                }
                $values->put($code, ['amount' => round($amount, 4)]);
            }
        }

        if ($ingredients->contains(fn (Food $item) => ! $item->active || $item->status !== 'reviewed'
            || ! $item->allergens_verified || $item->safety !== 'safe')) {
            $recipe->update(['status' => 'demo']);
        }
        $recipe->nutrients()->sync($values->all());
    }

    private function invalid(string $message): never
    {
        throw ValidationException::withMessages(['ingredients' => $message]);
    }
}
