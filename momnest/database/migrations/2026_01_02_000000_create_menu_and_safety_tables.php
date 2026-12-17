<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->boolean('enabled')->default(true));

        Schema::create('food_safety_warnings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_id')->constrained('foods')->cascadeOnDelete();
            $table->foreignId('reference_source_id')->constrained();
            $table->unsignedTinyInteger('trimester');
            $table->string('safety', 20);
            $table->text('warning');
            $table->timestamps();
            $table->unique(['food_id', 'trimester']);
        });
        DB::statement("ALTER TABLE food_safety_warnings ADD CONSTRAINT CK_stage_safety CHECK (trimester BETWEEN 1 AND 3 AND safety IN ('limit','avoid'))");

        Schema::create('sample_menus', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->text('description');
            $table->foreignId('reference_source_id')->nullable()->constrained();
            $table->unsignedTinyInteger('trimester')->nullable();
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        Schema::create('sample_menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sample_menu_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_id')->constrained('foods');
            $table->string('meal', 20);
            $table->decimal('grams', 7, 2);
            $table->unique(['sample_menu_id', 'food_id', 'meal']);
        });
        DB::statement("ALTER TABLE sample_menu_items ADD CONSTRAINT CK_sample_menu_item CHECK (grams > 0 AND meal IN ('breakfast','lunch','dinner','snack'))");

        Schema::create('saved_meals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_profile_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('meal', 20);
            $table->timestamps();
        });
        Schema::create('saved_meal_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saved_meal_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_id')->nullable()->constrained('foods')->nullOnDelete();
            $table->string('food_name', 150);
            $table->decimal('grams', 7, 2);
        });
        Schema::create('saved_meal_nutrients', function (Blueprint $table) {
            $table->foreignId('saved_meal_item_id')->constrained()->cascadeOnDelete();
            $table->string('nutrient_code', 25);
            $table->foreign('nutrient_code')->references('code')->on('nutrients');
            $table->decimal('amount', 12, 4);
            $table->primary(['saved_meal_item_id', 'nutrient_code']);
        });
    }

    public function down(): void
    {
        foreach (['saved_meal_nutrients', 'saved_meal_items', 'saved_meals', 'sample_menu_items', 'sample_menus', 'food_safety_warnings'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('enabled'));
    }
};
