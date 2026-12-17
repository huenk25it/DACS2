<?php

namespace App\Http\Controllers\Mother;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ActivePregnancy;
use App\Models\Food;
use App\Models\Nutrient;
use App\Models\PregnancyProfile;
use App\Services\NutritionCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public function index(Request $request, NutritionCalculationService $nutrition)
    {
        $profile = PregnancyProfile::where('user_id', $request->user()->id)->where('active', true)->first();
        $settings = DB::table('user_settings')->where('user_id', $request->user()->id)->first();

        return view('mother.settings', [
            'goals' => $profile ? $nutrition->goals($profile) : collect(), 'hasProfile' => (bool) $profile,
            'nutrients' => Nutrient::all(), 'settings' => $settings,
            'notifications' => $request->user()->notifications()->latest()->paginate(10),
        ]);
    }

    public function save(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100', 'email' => ['required', 'email', 'max:190', Rule::unique('users')->ignore($request->user()->id)],
            'journal_reminder' => 'nullable|date_format:H:i', 'water_reminder' => 'nullable|date_format:H:i',
            'appointment_reminder' => 'required|boolean', 'milestone_reminder' => 'sometimes|boolean',
            'weight_trend_reminder' => 'sometimes|boolean', 'current_password' => ['required', 'current_password'],
        ]);
        $user = $request->user();
        DB::transaction(function () use ($user, $data) {
            if ($user->email !== $data['email']) {
                DB::table('password_reset_tokens')->where('email', $user->email)->delete();
                $user->email_verified_at = null;
            }
            $user->fill(['name' => $data['name'], 'email' => $data['email']]);
            $user->save();
            DB::table('user_settings')->updateOrInsert(['user_id' => $user->id], [
                'journal_reminder' => $data['journal_reminder'] ?? null,
                'water_reminder' => $data['water_reminder'] ?? null,
                'appointment_reminder' => $data['appointment_reminder'],
            ] + array_intersect_key($data, array_flip(['milestone_reminder', 'weight_trend_reminder'])));
        });

        return back()->with('status', 'Đã lưu cài đặt.');
    }

    public function goals(Request $request)
    {
        $data = $request->validate(['goals' => 'required|array|max:12', 'goals.*' => 'nullable|numeric|gt:0|max:100000']);
        $profile = ActivePregnancy::profile($request);
        DB::transaction(function () use ($data, $profile) {
            DB::table('pregnancy_profiles')->where('id', $profile->id)->lockForUpdate()->first();
            foreach (Nutrient::all() as $nutrient) {
                $key = ['pregnancy_profile_id' => $profile->id, 'nutrient_code' => $nutrient->code];
                $amount = $data['goals'][$nutrient->code] ?? null;
                if ($amount === null) {
                    DB::table('nutrition_goals')->where($key)->delete();
                } else {
                    DB::table('nutrition_goals')->updateOrInsert($key, ['amount' => $amount]);
                }
            }
        });

        return back()->with('status', 'Đã lưu mục tiêu cá nhân.');
    }

    public function favorite(Request $request, Food $food)
    {
        abort_unless($food->active, 404);
        $key = ['user_id' => $request->user()->id, 'food_id' => $food->id];
        if ($request->boolean('favorite')) {
            DB::table('favorite_foods')->upsert([$key + ['created_at' => now(), 'updated_at' => now()]], array_keys($key), ['updated_at']);
        } else {
            DB::table('favorite_foods')->where($key)->delete();
        }

        return back()->with('status', 'Đã cập nhật món yêu thích.');
    }

    public function feedback(Request $request, Food $food)
    {
        $data = $request->validate(['liked' => 'required|boolean']);
        $key = ['user_id' => $request->user()->id, 'food_id' => $food->id];
        DB::table('recommendation_feedback')->upsert([$key + ['liked' => $data['liked'], 'created_at' => now(), 'updated_at' => now()]], array_keys($key), ['liked', 'updated_at']);

        return back()->with('status', 'Đã lưu phản hồi.');
    }

    public function activity(Request $request)
    {
        $user = $request->user();
        $favorites = Food::where('active', true)->whereIn('id', DB::table('favorite_foods')->where('user_id', $user->id)->select('food_id'))->get();
        $history = DB::table('food_search_history as h')->join('foods as f', 'f.id', '=', 'h.food_id')
            ->where('h.user_id', $user->id)->where('f.active', true)->orderByDesc('h.created_at')
            ->paginate(20, ['f.id', 'f.name', 'h.created_at']);

        return view('mother.food-activity', compact('favorites', 'history'));
    }

    public function read(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back();
    }

    public function delete(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password']);
        $user = $request->user();

        $paths = DB::transaction(function () use ($user) {
            $paths = DB::table('pregnancy_memories')->whereIn('pregnancy_profile_id',
                PregnancyProfile::where('user_id', $user->id)->select('id'))->whereNotNull('private_path')->pluck('private_path');
            $user->notifications()->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table('sessions')->where('user_id', $user->id)->delete();
            $user->delete();

            return $paths;
        });

        Storage::disk('local')->delete($paths->all());
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'Tài khoản đã được xóa.');
    }
}
