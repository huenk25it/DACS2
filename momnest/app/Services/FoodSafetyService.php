<?php

namespace App\Services;

use App\Models\Food;
use App\Models\PregnancyProfile;
use Illuminate\Support\Str;

class FoodSafetyService
{
    private const ALLERGY_TERMS = [
        ['ca', 'fish', 'ca hoi', 'salmon', 'ca ro phi', 'tilapia', 'ca ngu', 'tuna', 'ca kiem', 'swordfish'],
        ['tom', 'tep', 'cua', 'ghe', 'giap xac', 'hai san', 'shrimp', 'prawn', 'crab', 'shellfish', 'crustacean'],
        ['dau phong', 'lac', 'peanut', 'groundnut'],
        ['trung', 'egg'],
        ['sua', 'bo sua', 'milk', 'dairy', 'lactose', 'casein'],
        ['dau nanh', 'dau tuong', 'soy', 'soya'],
        ['lua mi', 'wheat', 'gluten'],
        ['me', 'vung', 'sesame'],
        ['hat dieu', 'cashew', 'hat cay', 'tree nuts', 'almond', 'hanh nhan', 'oc cho', 'walnut'],
        ['nhuyen the', 'mollusc', 'mollusk', 'oc', 'so', 'ngheu', 'muc', 'bach tuoc'],
    ];

    public static function normalize(?string $text): string
    {
        return trim(Str::lower(Str::ascii(str_replace(['đ', 'Đ'], ['d', 'D'], $text ?? ''))));
    }

    public function eligible(Food $food, PregnancyProfile $profile, int $trimester): bool
    {
        return $this->allowsItem($food, $profile, $trimester)
            && $food->ingredients->every(fn (Food $ingredient) => $this->allowsItem($ingredient, $profile, $trimester));
    }

    private function allowsItem(Food $food, PregnancyProfile $profile, int $trimester): bool
    {
        if (! $food->active || $food->status !== 'reviewed' || $food->safety !== 'safe'
            || ! $food->allergens_verified || ($food->trimester && (int) $food->trimester !== $trimester)) {
            return false;
        }
        if ($food->stageWarnings->contains(fn ($rule) => (int) $rule->trimester === $trimester)) {
            return false;
        }

        $allowed = match ($profile->diet) {
            'vegan' => ['vegan'], 'vegetarian' => ['vegan', 'vegetarian'], default => ['standard', 'vegetarian', 'vegan'],
        };
        $allergies = $this->terms($profile->allergies);
        $excluded = $this->terms($profile->dislikes);
        $ingredients = self::normalize($food->name.' '.$food->allergens.' '.$food->description);

        foreach ($allergies as $allergy) {
            $matched = array_values(array_filter(self::ALLERGY_TERMS, fn ($group) => in_array($allergy, $group, true)));
            if ($matched === []) {
                return false;
            }
            $excluded = array_merge($excluded, $matched[0]);
            if ($allergy === 'hai san' || $allergy === 'shellfish') {
                $excluded = array_merge($excluded, self::ALLERGY_TERMS[0], self::ALLERGY_TERMS[9]);
            }
        }

        foreach ($excluded as $item) {
            if (preg_match('/\b'.preg_quote($item, '/').'\b/', $ingredients)) {
                return false;
            }
        }

        return in_array($food->diet, $allowed, true);
    }

    private function terms(?string $list): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/[,;\n]+/', self::normalize($list)))));
    }
}
