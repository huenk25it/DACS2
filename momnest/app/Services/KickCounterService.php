<?php

namespace App\Services;

use App\Models\PregnancyProfile;
use Illuminate\Support\Facades\DB;

class KickCounterService
{
    public function act(PregnancyProfile $profile, string $action, ?string $notes): void
    {
        DB::transaction(function () use ($profile, $action, $notes) {
            DB::table('pregnancy_profiles')->where('id', $profile->id)->lockForUpdate()->first();
            $session = DB::table('kick_count_sessions')->where('pregnancy_profile_id', $profile->id)
                ->whereNull('ended_at')->first();
            if ($action === 'start') {
                if (! $session) {
                    DB::table('kick_count_sessions')->insert([
                        'pregnancy_profile_id' => $profile->id, 'started_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }

                return;
            }

            abort_unless($session, 409, 'Phiên theo dõi đã kết thúc.');
            $events = DB::table('kick_count_events')->where('kick_count_session_id', $session->id);
            match ($action) {
                'tap' => DB::table('kick_count_events')->insert(['kick_count_session_id' => $session->id, 'recorded_at' => now()]),
                'undo' => $this->undo($events),
                'finish' => DB::table('kick_count_sessions')->where('id', $session->id)
                    ->update(['ended_at' => now(), 'notes' => $notes, 'updated_at' => now()]),
            };
        });
    }

    private function undo($events): void
    {
        $last = (clone $events)->orderByDesc('id')->value('id');
        if ($last) {
            $events->where('id', $last)->delete();
        }
    }
}
