<?php

namespace App\Http\Middleware;

use App\Support\VietnameseDate;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class NormalizeVietnameseDates
{
    private const FIELDS = ['birth_date', 'lmp', 'clinical_due_date', 'recorded_on', 'recorded_at', 'from', 'to', 'day'];

    public function handle(Request $request, Closure $next): Response
    {
        $body = $request->isJson() ? $request->json() : $request->request;

        foreach ([$request->query, $body] as $bag) {
            foreach (array_intersect_key($bag->all(), array_flip(self::FIELDS)) as $key => $value) {
                if (is_string($value)) {
                    $bag->set($key, VietnameseDate::normalize($value, $key === 'recorded_at'));
                }
            }
        }

        return $next($request);
    }
}
