<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('mother');
        });
        DB::statement("ALTER TABLE users ADD CONSTRAINT CK_users_role CHECK (role IN ('mother', 'admin'))");

        Schema::create('pregnancy_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('birth_date');
            $table->date('lmp');
            $table->date('clinical_due_date')->nullable();
            $table->string('nickname', 80)->nullable();
            $table->decimal('height_cm', 5, 2);
            $table->decimal('starting_kg', 5, 2);
            $table->string('activity', 20);
            $table->boolean('multiple')->default(false);
            $table->boolean('special_care')->default(false);
            $table->boolean('early_kicks')->default(false);
            $table->string('diet', 20)->default('standard');
            $table->string('allergies', 500)->nullable();
            $table->string('dislikes', 500)->nullable();
            $table->text('clinical_notes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
        DB::statement('CREATE UNIQUE INDEX UX_pregnancy_active ON pregnancy_profiles(user_id) WHERE active = 1');

        Schema::create('food_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->timestamps();
        });
        Schema::create('reference_sources', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('url', 500);
            $table->timestamps();
        });
        Schema::create('nutrients', function (Blueprint $table) {
            $table->string('code', 25)->primary();
            $table->string('label', 80);
            $table->string('unit', 20);
        });
        Schema::create('foods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_category_id')->constrained();
            $table->foreignId('reference_source_id')->nullable()->constrained();
            $table->string('name', 150);
            $table->string('search_name', 150)->index();
            $table->text('description')->nullable();
            $table->string('image', 500)->nullable();
            $table->decimal('portion_g', 7, 2);
            $table->string('safety', 20);
            $table->string('diet', 20)->default('standard');
            $table->string('allergens', 500)->nullable();
            $table->boolean('allergens_verified')->default(false);
            $table->text('preparation')->nullable();
            $table->text('warning')->nullable();
            $table->unsignedTinyInteger('trimester')->nullable();
            $table->string('status', 20)->default('demo');
            $table->boolean('active')->default(true);
            $table->timestamps();
            $table->index(['active', 'safety']);
        });
        Schema::create('food_nutrients', function (Blueprint $table) {
            $table->foreignId('food_id')->constrained('foods')->cascadeOnDelete();
            $table->string('nutrient_code', 25);
            $table->foreign('nutrient_code')->references('code')->on('nutrients');
            $table->decimal('amount', 12, 4);
            $table->primary(['food_id', 'nutrient_code']);
        });
        Schema::create('nutrition_goals', function (Blueprint $table) {
            $table->foreignId('pregnancy_profile_id')->constrained()->cascadeOnDelete();
            $table->string('nutrient_code', 25);
            $table->foreign('nutrient_code')->references('code')->on('nutrients');
            $table->decimal('amount', 12, 4);
            $table->primary(['pregnancy_profile_id', 'nutrient_code']);
        });
        Schema::create('meal_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('food_id')->nullable()->constrained('foods')->nullOnDelete();
            $table->dateTime('recorded_at');
            $table->string('meal', 20);
            $table->string('food_name', 150);
            $table->decimal('grams', 7, 2);
            $table->timestamps();
            $table->index(['pregnancy_profile_id', 'recorded_at']);
        });
        Schema::create('meal_item_nutrients', function (Blueprint $table) {
            $table->foreignId('meal_item_id')->constrained()->cascadeOnDelete();
            $table->string('nutrient_code', 25);
            $table->foreign('nutrient_code')->references('code')->on('nutrients');
            $table->decimal('amount', 12, 4);
            $table->primary(['meal_item_id', 'nutrient_code']);
        });
        Schema::create('weight_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_profile_id')->constrained()->cascadeOnDelete();
            $table->date('recorded_on');
            $table->decimal('kg', 5, 2);
            $table->timestamps();
            $table->unique(['pregnancy_profile_id', 'recorded_on']);
        });
        Schema::create('water_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_profile_id')->constrained()->cascadeOnDelete();
            $table->dateTime('recorded_at');
            $table->integer('ml');
            $table->timestamps();
            $table->index(['pregnancy_profile_id', 'recorded_at']);
        });
        foreach (['mood_logs', 'symptom_logs', 'appointments', 'pregnancy_memories', 'checklist_items'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->foreignId('pregnancy_profile_id')->constrained()->cascadeOnDelete();
                $table->string('title', 150);
                $table->text('notes')->nullable();
                $table->dateTime('recorded_at');
                if ($name === 'pregnancy_memories') {
                    $table->string('private_path')->nullable();
                }
                if ($name === 'checklist_items') {
                    $table->boolean('completed')->default(false);
                }
                $table->timestamps();
                $table->index(['pregnancy_profile_id', 'recorded_at']);
            });
        }
        Schema::create('kick_count_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pregnancy_profile_id')->constrained()->cascadeOnDelete();
            $table->dateTime('started_at');
            $table->dateTime('ended_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        DB::statement('CREATE UNIQUE INDEX UX_kick_open ON kick_count_sessions(pregnancy_profile_id) WHERE ended_at IS NULL');
        Schema::create('kick_count_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kick_count_session_id')->constrained()->cascadeOnDelete();
            $table->dateTime('recorded_at');
        });
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reference_source_id')->nullable()->constrained();
            $table->string('title', 150);
            $table->string('category', 80);
            $table->text('body');
            $table->boolean('published')->default(false);
            $table->timestamps();
        });
        foreach (['favorite_foods', 'recommendation_feedback', 'food_search_history'] as $name) {
            Schema::create($name, function (Blueprint $table) use ($name) {
                $table->id();
                $table->foreignId('user_id')->nullable($name === 'food_search_history')->constrained()->cascadeOnDelete();
                $table->foreignId('food_id')->constrained('foods')->cascadeOnDelete();
                if ($name === 'recommendation_feedback') {
                    $table->boolean('liked');
                }
                if ($name !== 'food_search_history') {
                    $table->unique(['user_id', 'food_id']);
                }
                $table->timestamps();
            });
        }
        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('resource', 40);
            $table->unsignedBigInteger('resource_id');
            $table->string('operation', 20);
            $table->timestamps();
        });
        Schema::create('user_settings', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->time('journal_reminder')->nullable();
            $table->time('water_reminder')->nullable();
            $table->boolean('appointment_reminder')->default(true);
        });
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->morphs('notifiable');
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE foods ADD CONSTRAINT CK_food_safety CHECK (safety IN ('safe','limit','avoid') AND portion_g > 0 AND (trimester IS NULL OR trimester BETWEEN 1 AND 3))");
        DB::statement('ALTER TABLE pregnancy_profiles ADD CONSTRAINT CK_pregnancy_measurements CHECK (height_cm > 0 AND starting_kg > 0)');
        DB::statement('ALTER TABLE weight_logs ADD CONSTRAINT CK_weight_positive CHECK (kg > 0)');
        DB::statement('ALTER TABLE water_logs ADD CONSTRAINT CK_water_positive CHECK (ml > 0)');
        DB::statement('ALTER TABLE meal_items ADD CONSTRAINT CK_portion_positive CHECK (grams > 0)');
    }

    public function down(): void
    {
        foreach (['notifications', 'user_settings', 'admin_audit_logs', 'food_search_history', 'recommendation_feedback', 'favorite_foods', 'articles', 'kick_count_events', 'kick_count_sessions', 'checklist_items', 'pregnancy_memories', 'appointments', 'symptom_logs', 'mood_logs', 'water_logs', 'weight_logs', 'meal_item_nutrients', 'meal_items', 'nutrition_goals', 'food_nutrients', 'foods', 'nutrients', 'reference_sources', 'food_categories', 'pregnancy_profiles'] as $name) {
            Schema::dropIfExists($name);
        }
        DB::statement('ALTER TABLE users DROP CONSTRAINT CK_users_role');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
