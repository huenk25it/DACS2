<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\Nutrient;
use App\Models\PregnancyProfile;
use App\Models\User;
use App\Services\FoodSafetyService;
use App\Services\NotificationService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PregnancyFeaturesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_week_guide_alert_and_analytics_with_real_log_entries(): void
    {
        $user = User::factory()->unverified()->create();
        $profile = new PregnancyProfile([
            'birth_date' => today()->subYears(29), 'lmp' => today()->subWeeks(28),
            'height_cm' => 160, 'starting_kg' => 55, 'activity' => 'low',
        ]);
        $profile->user_id = $user->id;
        $profile->save();
        $id = $profile->id;
        foreach ([20 => 58.5, 0 => 62] as $days => $kg) {
            DB::table('weight_logs')->insert(['pregnancy_profile_id' => $id, 'kg' => $kg, 'recorded_on' => today()->subDays($days)]);
        }
        foreach (['protein' => 'g', 'calcium' => 'mg'] as $code => $unit) {
            Nutrient::firstOrCreate(['code' => $code], ['label' => $code, 'unit' => $unit]);
            DB::table('nutrition_goals')->insert(['pregnancy_profile_id' => $id, 'nutrient_code' => $code, 'amount' => 60]);
        }
        $this->get(route('pregnancy.week', 28))->assertRedirect(route('login'));
        $this->actingAs($user)->get(route('pregnancy.week', 28))->assertOk()->assertSee('Tim và cơ thể tiếp tục phát triển');
        $this->get(route('pregnancy.week', 42))->assertNotFound();
        $this->actingAs($user)->get(route('mother.dashboard'))->assertOk()
            ->assertSee('Xu hướng ghi nhận cao hơn')->assertSee('Tim và cơ thể tiếp tục phát triển');
        $meal = [
            'food_name' => 'Bữa thử', 'grams' => 100, 'meal' => 'lunch', 'recorded_at' => now()->subMinute()->toDateTimeString(),
            'nutrients' => ['calories' => 650, 'protein' => 45, 'calcium' => 90],
        ];
        $this->post(route('mother.journal.store', 'meals'), $meal)->assertRedirect();
        $this->get(route('mother.analytics'))->assertOk()->assertSee('Biểu đồ mạng nhện')->assertSee('Bản đồ giờ ghi món ăn');
        $this->getJson(route('mother.analytics'))->assertOk()
            ->assertJsonPath('goal_results.protein.tracked', 1)->assertJsonPath('goal_results.protein.percent', 75)
            ->assertJsonPath('energy_by_meal.0.meal', 'lunch');

        app()->call([app(NotificationService::class), 'milestones']);
        $initial = $user->notifications()->count();
        app()->call([app(NotificationService::class), 'milestones']);
        $this->assertSame($initial, $user->notifications()->count());
        $notices = $user->notifications()->get()->pluck('data.message');
        $this->assertTrue($notices->contains(fn ($message) => str_contains($message, 'tam cá nguyệt 3')));
        $this->assertTrue($notices->contains(fn ($message) => str_contains($message, 'ngoài khoảng tham khảo')));
        $this->assertTrue($notices->contains(fn ($message) => str_contains($message, 'Khởi đầu yêu thương')));
    }

    public function test_recipe_rolls_up_measured_ingredients_and_respects_allergy(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $category = FoodCategory::create(['name' => Str::uuid()]);
        $base = ['food_category_id' => $category->id, 'portion_g' => 100, 'safety' => 'safe', 'status' => 'reviewed',
            'allergens_verified' => true, 'active' => true, 'diet' => 'standard'];
        $salmon = Food::create(['name' => 'Cá kiểm thử', 'search_name' => 'ca kiem thu', 'allergens' => 'cá'] + $base);
        $rice = Food::create(['name' => 'Cơm kiểm thử', 'search_name' => 'com kiem thu'] + $base);
        foreach ([$salmon, $rice] as $food) {
            $food->nutrients()->attach('calories', ['amount' => 100]);
        }
        $salmon->nutrients()->attach('protein', ['amount' => 25]);
        $name = 'Món thử '.Str::uuid();
        $form = ['name' => $name, 'portion_g' => 230, 'status' => 'demo', 'diet' => 'standard', 'allergens_verified' => true,
            'ingredients' => [['food_id' => $salmon->id, 'grams' => 50], ['food_id' => $rice->id, 'grams' => 150]]] + $base;
        $this->actingAs($admin)->post(route('admin.store', 'foods'), $form)->assertRedirect()->assertSessionHasNoErrors();
        $recipe = Food::where('name', $name)->firstOrFail();
        $this->assertSame(2, $recipe->ingredients()->count());
        $this->assertEquals(200, $recipe->nutrients()->firstWhere('code', 'calories')->pivot->amount);
        $this->assertFalse($recipe->nutrients()->where('code', 'protein')->exists());
        $this->get(route('admin.resource', ['foods', 'edit' => $recipe->id]))->assertOk()->assertSee('Nguyên liệu công thức');

        $recipe->update(['status' => 'reviewed']);
        $profile = new PregnancyProfile(['diet' => 'standard', 'allergies' => 'fish']);
        $this->assertFalse(app(FoodSafetyService::class)->eligible($recipe, $profile, 2));
        $this->put(route('admin.update', ['foods', $recipe->id]), array_replace($form, [
            'ingredients' => [['food_id' => $recipe->id, 'grams' => 50]],
        ]))->assertSessionHasErrors('ingredients');
        $this->assertSame(2, $recipe->ingredients()->count());
    }
}
