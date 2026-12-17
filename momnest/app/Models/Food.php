<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Food extends Model
{
    protected $table = 'foods';

    protected $guarded = ['id'];

    public function category()
    {
        return $this->belongsTo(FoodCategory::class, 'food_category_id');
    }

    public function source()
    {
        return $this->belongsTo(ReferenceSource::class, 'reference_source_id');
    }

    public function nutrients()
    {
        return $this->belongsToMany(Nutrient::class, 'food_nutrients', 'food_id', 'nutrient_code')->withPivot('amount');
    }

    public function stageWarnings()
    {
        return $this->hasMany(FoodSafetyWarning::class);
    }

    public function ingredients()
    {
        return $this->belongsToMany(self::class, 'recipe_ingredients', 'recipe_food_id', 'ingredient_food_id')->withPivot('grams');
    }
}
