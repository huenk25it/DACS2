<?php

namespace App\Http\Controllers\Mother;

use App\Http\Controllers\Controller;
use App\Http\Middleware\ActivePregnancy;
use App\Services\KickCounterService;
use App\Services\PregnancyCalculationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class KickController extends Controller
{
    public function index(Request $request, PregnancyCalculationService $pregnancy)
    {
        $profile = ActivePregnancy::profile($request);
        $sessions = DB::table('kick_count_sessions as s')->where('s.pregnancy_profile_id', $profile->id)
            ->select('s.*')->selectSub(DB::table('kick_count_events as e')->selectRaw('COUNT(*)')
            ->whereColumn('e.kick_count_session_id', 's.id'), 'movements')
            ->orderByDesc('s.started_at')->paginate(20);

        return view('mother.kicks', [
            'sessions' => $sessions, 'open' => $sessions->getCollection()->firstWhere('ended_at', null),
            'allowed' => $profile->early_kicks || $pregnancy->calculate($profile)['week'] >= 28,
        ]);
    }

    public function update(Request $request, KickCounterService $counter, PregnancyCalculationService $pregnancy)
    {
        $data = $request->validate(['action' => 'required|in:start,tap,undo,finish', 'notes' => 'nullable|string|max:1000']);
        $profile = ActivePregnancy::profile($request);
        abort_if($data['action'] === 'start' && ! $profile->early_kicks && $pregnancy->calculate($profile)['week'] < 28, 403);
        $counter->act($profile, $data['action'], $data['notes'] ?? null);

        return redirect()->route('mother.kicks');
    }
}
