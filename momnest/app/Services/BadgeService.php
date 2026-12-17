<?php

namespace App\Services;

use App\Models\PregnancyProfile;
use Illuminate\Support\Facades\DB;

class BadgeService
{
    public function earned(PregnancyProfile $profile, array $streak, int $week): array
    {
        $badges = [];
        foreach ([1 => 'Khởi đầu yêu thương', 7 => 'Một tuần cùng bé', 14 => 'Thói quen nhỏ'] as $threshold => $name) {
            if ($streak['longest'] >= $threshold) {
                $badges[] = $name;
            }
        }
        if ($streak['total'] >= 30) {
            $badges[] = 'Mẹ chăm chỉ';
        }
        if (DB::table('mood_logs')->where('pregnancy_profile_id', $profile->id)->exists()) {
            $badges[] = 'Mẹ yêu bản thân';
        }
        if ($week >= 14) {
            $badges[] = 'Hành trình yêu thương';
        }

        return $badges;
    }
}
