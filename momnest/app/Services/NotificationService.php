<?php

namespace App\Services;

use App\Models\PregnancyProfile;
use App\Models\User;
use App\Notifications\PregnancyReminder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;

class NotificationService
{
    public function reminders(): void
    {
        DB::table('user_settings as s')->join('users as u', 'u.id', '=', 's.user_id')
            ->where('u.role', 'mother')->where('u.enabled', true)
            ->select('s.*')->chunkById(200, function ($settings) {
                foreach ($settings as $setting) {
                    $user = User::find($setting->user_id);
                    if (! $user) {
                        continue;
                    }

                    $minute = now()->format('H:i');
                    $date = today()->toDateString();
                    foreach (['journal_reminder' => 'Mẹ có thể dành một chút thời gian để ghi nhật ký.', 'water_reminder' => 'Đã đến giờ nhắc uống nước của mẹ.'] as $field => $message) {
                        if (substr((string) $setting->$field, 0, 5) === $minute) {
                            $this->sendOnce($user, "$field:$date", $message);
                        }
                    }
                    if ($setting->appointment_reminder && $minute === '08:00'
                        && DB::table('appointments as a')->join('pregnancy_profiles as p', 'p.id', '=', 'a.pregnancy_profile_id')
                            ->where('p.user_id', $user->id)->where('p.active', true)
                            ->where('a.recorded_at', '>=', today())->where('a.recorded_at', '<', today()->addDay())->exists()) {
                        $this->sendOnce($user, "appointments:$date", 'Mẹ có lịch khám hôm nay.');
                    }
                }
            }, 's.user_id', 'user_id');
    }

    public function milestones(
        PregnancyCalculationService $pregnancy,
        StreakService $streaks,
        BadgeService $badges,
        WeightTrackingService $weights,
        PregnancyWeekGuide $guide
    ): void {
        PregnancyProfile::query()->where('active', true)->chunkById(100, function ($profiles) use ($pregnancy, $streaks, $badges, $weights, $guide) {
            $users = User::whereIn('id', $profiles->pluck('user_id'))->where('enabled', true)
                ->where('role', 'mother')->get()->keyBy('id');
            $settings = DB::table('user_settings')->whereIn('user_id', $users->keys())->get()->keyBy('user_id');
            foreach ($profiles as $profile) {
                $user = $users->get($profile->user_id);
                if (! $user) {
                    continue;
                }
                $preferences = $settings->get($user->id);
                $progress = $pregnancy->calculate($profile);
                $week = $progress['week'];
                $prefix = "profile:$profile->id";
                if ($preferences->milestone_reminder ?? true) {
                    if ($week > 0 && $week <= 41) {
                        $entry = $guide->week($week);
                        $this->sendOnce($user, "$prefix:week:$week", "Hành trình tuần $week: ".$entry['title'], "/hanh-trinh/tuan-$week");
                    }
                    if (in_array($week, [14, 28], true)) {
                        $this->sendOnce($user, "$prefix:trimester:$week", 'Mẹ đã bước vào tam cá nguyệt '.$progress['trimester'].'.', "/hanh-trinh/tuan-$week");
                    }
                    foreach ($badges->earned($profile, $streaks->summary($profile), $week) as $badge) {
                        $this->sendOnce($user, "$prefix:badge:$badge", 'Mẹ vừa mở huy hiệu '.$badge.'.', '/me');
                    }
                }
                if ($preferences->weight_trend_reminder ?? true) {
                    $measurements = DB::table('weight_logs')->where('pregnancy_profile_id', $profile->id)
                        ->where('recorded_on', '>=', today()->subDays(56)->toDateString())->orderBy('recorded_on')->get();
                    $trend = $weights->trend($profile, $measurements, $progress);
                    if ($trend && $trend['direction'] !== 'within') {
                        $date = $trend['to']->toDateString();
                        $this->sendOnce($user, "$prefix:weight:$date", 'Nhật ký có xu hướng cân nặng ngoài khoảng tham khảo. Mẹ có thể xem lại để trao đổi khi đi khám.', '/me/nhat-ky/weights');
                    }
                }
            }
        });
    }

    private function sendOnce(User $user, string $event, string $message, ?string $path = null): void
    {
        $notice = new PregnancyReminder($message, $path);
        $notice->id = Uuid::uuid5(Uuid::NAMESPACE_URL, "momnest/{$user->id}/$event")->toString();
        if ($user->notifications()->whereKey($notice->id)->exists()) {
            return;
        }
        try {
            $user->notify($notice);
        } catch (UniqueConstraintViolationException $exception) {
            if (! $user->notifications()->whereKey($notice->id)->exists()) {
                throw $exception;
            }
        }
    }
}
