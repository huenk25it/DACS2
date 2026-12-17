<?php

namespace App\Http\Controllers\Mother;

use App\Http\Controllers\Controller;
use App\Http\Requests\PregnancyRequest;
use App\Models\PregnancyProfile;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class ProfileController extends Controller
{
    public function index(Request $request)
    {
        $profiles = PregnancyProfile::where('user_id', $request->user()->id)->latest()->get();

        return view('mother.profile', compact('profiles'));
    }

    public function store(PregnancyRequest $request)
    {
        $data = $request->safe()->except('current_kg');
        DB::transaction(function () use ($request, $data) {
            User::lockForUpdate()->findOrFail($request->user()->id);
            PregnancyProfile::where('user_id', $request->user()->id)->where('active', true)->update(['active' => false]);
            $profile = new PregnancyProfile($data);
            $profile->user_id = $request->user()->id;
            $profile->save();

            if ($request->filled('current_kg')) {
                DB::table('weight_logs')->insert([
                    'pregnancy_profile_id' => $profile->id, 'recorded_on' => today()->toDateString(),
                    'kg' => $request->validated('current_kg'), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });

        return redirect()->route('mother.dashboard')->with('status', 'Đã tạo hồ sơ thai kỳ.');
    }

    public function edit(Request $request, PregnancyProfile $profile)
    {
        Gate::authorize('update', $profile);

        return view('mother.profile', ['profile' => $profile, 'profiles' => collect()]);
    }

    public function update(PregnancyRequest $request, PregnancyProfile $profile)
    {
        Gate::authorize('update', $profile);
        $profile->update($request->safe()->except('current_kg'));

        return redirect()->route('mother.profile')->with('status', 'Đã cập nhật hồ sơ.');
    }

    public function end(Request $request, PregnancyProfile $profile)
    {
        Gate::authorize('update', $profile);
        $profile->update(['active' => false]);

        return back()->with('status', 'Đã đưa hồ sơ vào lịch sử.');
    }
}
