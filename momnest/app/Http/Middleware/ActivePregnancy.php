<?php

namespace App\Http\Middleware;

use App\Models\PregnancyProfile;
use Closure;
use Illuminate\Http\Request;

class ActivePregnancy
{
    public function handle(Request $request, Closure $next)
    {
        $profile = PregnancyProfile::where('user_id', $request->user()->id)->where('active', true)->first();
        if (! $profile) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Hãy thiết lập hồ sơ thai kỳ.'], 409)
                : redirect()->route('mother.profile')->with('status', 'Hãy thiết lập hồ sơ thai kỳ.');
        }

        $request->attributes->set(PregnancyProfile::class, $profile);

        return $next($request);
    }

    public static function profile(Request $request): PregnancyProfile
    {
        return $request->attributes->get(PregnancyProfile::class);
    }
}
