<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->boolean('milestone_reminder')->default(true);
            $table->boolean('weight_trend_reminder')->default(true);
        });

        Schema::create('recipe_ingredients', function (Blueprint $table) {
            $table->foreignId('recipe_food_id')->constrained('foods')->cascadeOnDelete();
            $table->foreignId('ingredient_food_id')->constrained('foods');
            $table->decimal('grams', 7, 2);
            $table->primary(['recipe_food_id', 'ingredient_food_id']);
            $table->index('ingredient_food_id');
        });

        DB::statement('ALTER TABLE recipe_ingredients ADD CONSTRAINT CK_recipe_ingredient CHECK (grams > 0 AND recipe_food_id <> ingredient_food_id)');
    }

    public function down(): void
    {
        Schema::dropIfExists('recipe_ingredients');
        Schema::table('user_settings', fn (Blueprint $table) => $table->dropColumn(['milestone_reminder', 'weight_trend_reminder']));
    }
};
