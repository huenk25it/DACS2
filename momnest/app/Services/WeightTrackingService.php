<?php

namespace App\Services;

use App\Models\PregnancyProfile;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class WeightTrackingService
{
    public const REFERENCE = 'https://www.ncbi.nlm.nih.gov/books/NBK32799/table/summary.t1/';

    public function referenceRange(PregnancyProfile $profile): ?array
    {
        if ($profile->multiple || $profile->special_care || $profile->birth_date->age < 19) {
            return null;
        }

        return $this->reference($profile)['total'];
    }

    public function chart(PregnancyProfile $profile, Collection $series, array $progress): array
    {
        $reference = $this->reference($profile);
        $points = $series->map(function ($entry) use ($progress) {
            $days = $progress['anchor']->diffInDays(CarbonImmutable::parse($entry->recorded_on));

            return ['x' => round($days / 7, 2), 'y' => (float) $entry->kg];
        })->filter(fn ($point) => $point['x'] >= 0)->values();
        $datasets = [];
        if ($reference) {
            $baseline = (float) $profile->starting_kg;
            [$low, $high] = $reference['total'];
            $datasets[] = ['label' => 'Cận dưới tham khảo', 'data' => [
                ['x' => 0, 'y' => $baseline], ['x' => 14, 'y' => $baseline + .5], ['x' => 40, 'y' => $baseline + $low],
            ], 'borderColor' => '#a6b9a8', 'pointRadius' => 0];
            $datasets[] = ['label' => 'Cận trên tham khảo', 'data' => [
                ['x' => 0, 'y' => $baseline], ['x' => 14, 'y' => $baseline + 2], ['x' => 40, 'y' => $baseline + $high],
            ], 'borderColor' => '#a6b9a8', 'backgroundColor' => 'rgba(135,169,140,.2)', 'pointRadius' => 0, 'fill' => '-1'];
        }
        $datasets[] = ['label' => 'Cân nặng (kg)', 'data' => $points->all(), 'borderColor' => '#28543e', 'pointRadius' => 4, 'tension' => .15];

        return [
            'type' => 'line', 'data' => ['datasets' => $datasets],
            'options' => ['scales' => ['x' => ['type' => 'linear', 'title' => ['display' => true, 'text' => 'Tuần thai']],
                'y' => ['title' => ['display' => true, 'text' => 'Cân nặng (kg)']]]],
        ];
    }

    public function trend(PregnancyProfile $profile, Collection $series, array $progress): ?array
    {
        $reference = $this->reference($profile);
        if (! $reference || $progress['week'] < 14) {
            return null;
        }

        $latest = $series->last();
        if (! $latest) {
            return null;
        }
        $end = CarbonImmutable::parse($latest->recorded_on)->startOfDay();
        if ($end->lt(today()->subDays(14))) {
            return null;
        }
        $earliest = $end->subDays(42)->max($progress['anchor']->addWeeks(14));
        $first = $series->first(function ($entry) use ($earliest, $end) {
            $date = CarbonImmutable::parse($entry->recorded_on);

            return $date->gte($earliest) && $date->lte($end->subDays(14));
        });
        if (! $first) {
            return null;
        }
        $start = CarbonImmutable::parse($first->recorded_on);
        $rate = 7 * ($latest->kg - $first->kg) / $start->diffInDays($end);
        [$low, $high] = $reference['rate'];

        return [
            'from' => $start, 'to' => $end, 'rate' => round($rate, 2), 'range' => [$low, $high],
            'direction' => match (true) {
                $rate < $low => 'below', $rate > $high => 'above', default => 'within'
            },
        ];
    }

    private function reference(PregnancyProfile $profile): ?array
    {
        if ($profile->multiple || $profile->special_care || $profile->birth_date->age < 19) {
            return null;
        }
        $bmi = $profile->starting_kg / (($profile->height_cm / 100) ** 2);

        return match (true) {
            $bmi < 18.5 => ['total' => [12.5, 18.0], 'rate' => [.44, .58]],
            $bmi < 25 => ['total' => [11.5, 16.0], 'rate' => [.35, .50]],
            $bmi < 30 => ['total' => [7.0, 11.5], 'rate' => [.23, .33]],
            default => ['total' => [5.0, 9.0], 'rate' => [.17, .27]],
        };
    }
}
