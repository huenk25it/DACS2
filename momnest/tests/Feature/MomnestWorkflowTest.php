<?php

namespace Tests\Feature;

use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\Nutrient;
use App\Models\PregnancyProfile;
use App\Models\User;
use App\Services\RecommendationService;
use App\Services\StreakService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class MomnestWorkflowTest extends TestCase
{
    use DatabaseTransactions;

    private function user(string $role = 'mother'): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function profile(User $user, array $changes = []): PregnancyProfile
    {
        $profile = new PregnancyProfile($changes + [
            'birth_date' => today()->subYears(26), 'lmp' => today()->subWeeks(30), 'height_cm' => 160,
            'starting_kg' => 55, 'activity' => 'low',
        ]);
        $profile->user_id = $user->id;
        $profile->save();

        return $profile;
    }

    public function test_registration_and_login_open_the_workspace_without_email_verification(): void
    {
        $email = Str::uuid().'@momnest.test';
        $this->get('/')->assertOk();
        $this->post(route('register'), [
            'email' => $email, 'name' => 'Mẹ thử nghiệm', 'password' => 'Testing-Momnest-2026',
            'password_confirmation' => 'Testing-Momnest-2026', 'terms' => 1, 'role' => 'admin',
        ])->assertRedirect(route('mother.profile'));
        $this->assertDatabaseHas('users', ['email' => $email, 'role' => 'mother', 'email_verified_at' => null]);
        $this->get(route('mother.dashboard'))->assertRedirect(route('mother.profile'));
        $this->followingRedirects()->get('/xac-thuc-email')->assertOk()->assertSee('Hồ sơ thai kỳ');
        $this->post('/xac-thuc-email')->assertRedirect(route('workspace'));
        $this->post(route('logout'))->assertRedirect('/');
        $this->followingRedirects()->post(route('login'), [
            'email' => $email, 'password' => 'Testing-Momnest-2026',
        ])->assertOk()->assertSee('Hồ sơ thai kỳ');
        $this->assertAuthenticated();
    }

    public function test_role_and_ownership(): void
    {
        $owner = $this->user();
        $other = $this->user();
        $profile = $this->profile($owner);
        $this->actingAs($other)->get(route('mother.profile.edit', $profile))->assertForbidden();
        $this->get(route('mother.dashboard'))->assertRedirect(route('mother.profile'));
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->user('admin'))->get(route('mother.profile'))->assertForbidden();
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_weight_water_and_kick_counter(): void
    {
        $user = $this->user();
        $profile = $this->profile($user);
        $this->actingAs($user);
        $this->get(route('mother.dashboard'))->assertOk();
        $this->get(route('mother.journal', 'weights'))->assertOk();
        $this->post(route('mother.journal.store', 'weights'), ['recorded_on' => today()->toDateString(), 'kg' => 62])->assertRedirect();
        $this->assertDatabaseHas('weight_logs', ['pregnancy_profile_id' => $profile->id, 'kg' => 62]);
        $this->postJson(route('mother.journal.store', 'water'), ['ml' => 250])->assertCreated()->assertJsonPath('water', 250);
        $this->assertSame(1, app(StreakService::class)->summary($profile)['current']);
        $this->post(route('mother.water.undo'))->assertRedirect();
        $this->assertDatabaseMissing('water_logs', ['pregnancy_profile_id' => $profile->id]);
        $this->get(route('mother.kicks'))->assertOk();
        foreach (['start', 'tap', 'tap', 'undo', 'finish'] as $action) {
            $this->post(route('mother.kicks.update'), ['action' => $action])->assertRedirect(route('mother.kicks'));
        }
        $session = DB::table('kick_count_sessions')->where('pregnancy_profile_id', $profile->id)->first();
        $this->assertNotNull($session->ended_at);
        $this->assertSame(1, DB::table('kick_count_events')->where('kick_count_session_id', $session->id)->count());
        $this->get(route('mother.report', ['from' => today()->toDateString(), 'to' => today()->toDateString(), 'sections' => ['weights', 'kicks']]))
            ->assertOk()->assertSee('Báo cáo thai kỳ')->assertSee(today()->format('d/m/Y'));
        $response = $this->get(route('mother.report', ['from' => today()->toDateString(), 'to' => today()->toDateString(), 'sections' => ['weights'], 'format' => 'xlsx']))
            ->assertOk()->assertDownload('momnest-bao-cao.xlsx');
        $path = $response->baseResponse->getFile()->getPathname();
        $archive = new ZipArchive;
        try {
            $this->assertTrue($archive->open($path));
            $this->assertStringContainsString('<t xml:space="preserve">62.00</t>', $archive->getFromName('xl/worksheets/sheet1.xml'));
            $this->assertStringContainsString('<t xml:space="preserve">'.today()->format('d/m/Y').'</t>', $archive->getFromName('xl/worksheets/sheet1.xml'));
            $archive->close();
        } finally {
            unlink($path);
        }
    }

    public function test_food_snapshot_and_filtering(): void
    {
        $user = $this->user();
        $profile = $this->profile($user, ['allergies' => 'đậu phộng']);
        $category = FoodCategory::create(['name' => 'Nhóm '.Str::uuid()]);
        Nutrient::firstOrCreate(['code' => 'calories'], ['label' => 'Năng lượng', 'unit' => 'kcal']);
        $base = [
            'food_category_id' => $category->id, 'portion_g' => 100, 'safety' => 'safe',
            'status' => 'reviewed', 'allergens_verified' => true, 'active' => true,
        ];
        $food = Food::create(['name' => 'Cá chín thử nghiệm', 'search_name' => 'ca chin thu nghiem'] + $base);
        $avoid = Food::create(['name' => 'Món cần tránh', 'search_name' => 'mon can tranh', 'safety' => 'avoid'] + $base);
        $allergen = Food::create(['name' => 'Món đậu phộng', 'search_name' => 'mon dau phong', 'allergens' => 'đậu phộng'] + $base);
        foreach ([$food, $avoid, $allergen] as $item) {
            $item->nutrients()->attach('calories', ['amount' => 100]);
        }

        $this->get(route('food', $food))->assertRedirect(route('login'));
        $this->getJson(route('api.foods', ['q' => 'ca chin thu nghiem']))->assertUnauthorized();
        $this->actingAs($user);
        $this->get(route('food', $food))->assertOk();
        $this->getJson(route('api.foods', ['q' => 'ca chin thu nghiem']))->assertOk()->assertJsonFragment(['id' => $food->id]);
        $meal = ['food_id' => $food->id, 'meal' => 'lunch', 'grams' => 150, 'recorded_at' => now()->subMinute()->format('Y-m-d H:i:s')];
        $this->post(route('mother.journal.store', 'meals'), $meal)->assertRedirect();
        $entry = DB::table('meal_items')->where('pregnancy_profile_id', $profile->id)->first();
        $food->nutrients()->updateExistingPivot('calories', ['amount' => 250]);
        $meal['grams'] = 200;
        $this->put(route('mother.journal.update', ['meals', $entry->id]), $meal)->assertRedirect();
        $this->assertDatabaseHas('meal_item_nutrients', ['meal_item_id' => $entry->id, 'amount' => 200]);
        $suggestions = app(RecommendationService::class)->suggest($profile, 3)->pluck('food.id');
        $this->assertFalse($suggestions->contains($avoid->id));
        $this->assertFalse($suggestions->contains($allergen->id));
        $this->delete(route('mother.journal.delete', ['meals', $entry->id]))->assertRedirect();
        $this->assertDatabaseMissing('meal_item_nutrients', ['meal_item_id' => $entry->id]);
    }

    public function test_private_upload_and_admin_crud(): void
    {
        Storage::fake('local');
        $user = $this->user();
        $profile = $this->profile($user);
        $image = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jUXsAAAAASUVORK5CYII=');
        $upload = UploadedFile::fake()->createWithContent('photo.png', $image);
        $this->actingAs($user)->post(route('mother.journal.store', 'memories'), [
            'title' => 'Kỷ niệm', 'recorded_at' => now()->format('Y-m-d H:i:s'), 'photo' => $upload,
        ])->assertRedirect();
        $entry = DB::table('pregnancy_memories')->where('pregnancy_profile_id', $profile->id)->first();
        Storage::disk('local')->assertExists($entry->private_path);
        $this->get(route('mother.photo', $entry->id))->assertOk();
        $this->actingAs($this->user())->get(route('mother.photo', $entry->id))->assertNotFound();

        $name = 'Nhóm kiểm thử '.Str::uuid();
        $this->actingAs($this->user('admin'))->post(route('admin.store', 'categories'), ['name' => $name])->assertRedirect();
        $category = FoodCategory::where('name', $name)->firstOrFail();
        $this->get(route('admin.resource', ['categories', 'edit' => $category->id]))->assertOk();
        $this->put(route('admin.update', ['categories', $category->id]), ['name' => $name.' mới'])->assertRedirect();
        $this->assertDatabaseHas('food_categories', ['id' => $category->id, 'name' => $name.' mới']);
        $this->delete(route('admin.delete', ['categories', $category->id]))->assertRedirect();
        $this->assertDatabaseMissing('food_categories', ['id' => $category->id]);
    }
}
