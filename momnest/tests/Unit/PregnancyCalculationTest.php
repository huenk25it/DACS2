<?php

namespace Tests\Unit;

use App\Models\PregnancyProfile;
use App\Services\NutritionCalculationService;
use App\Services\PregnancyCalculationService;
use App\Services\WeightTrackingService;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class PregnancyCalculationTest extends TestCase
{
    private function profile(array $data = []): PregnancyProfile
    {
        return new PregnancyProfile($data + [
            'lmp' => '2026-01-01', 'birth_date' => today()->subYears(25)->toDateString(),
            'height_cm' => 160, 'starting_kg' => 55, 'activity' => 'low',
        ]);
    }

    public function test_bmi_trimester_boundaries_and_due_date(): void
    {
        $service = new PregnancyCalculationService;
        $first = $service->calculate($this->profile(), CarbonImmutable::parse('2026-04-08'));
        $second = $service->calculate($this->profile(), CarbonImmutable::parse('2026-04-09'));
        $third = $service->calculate($this->profile(), CarbonImmutable::parse('2026-07-16'));

        $this->assertSame(21.48, $first['bmi']);
        $this->assertSame([1, 2, 3], [$first['trimester'], $second['trimester'], $third['trimester']]);
        $this->assertSame('2026-10-08', $first['due']->toDateString());

        $overdue = $service->calculate($this->profile(['clinical_due_date' => '2026-10-10']), CarbonImmutable::parse('2026-10-18'));
        $this->assertSame(-8, $overdue['remaining']);
        $this->assertSame(41, $overdue['week']);
        $this->assertEquals(100, $overdue['progress']);
    }

    public function test_reference_calculations_and_exclusions(): void
    {
        $weights = new WeightTrackingService;
        $nutrition = new NutritionCalculationService;
        $profile = $this->profile();
        $this->assertSame([11.5, 16.0], $weights->referenceRange($profile));
        $this->assertNull($weights->referenceRange($this->profile(['multiple' => true])));
        $this->assertNull($nutrition->energyEstimate($this->profile(['special_care' => true]), 3));
        $this->assertSame(340, $nutrition->energyEstimate($profile, 2) - $nutrition->energyEstimate($profile, 1));
        $this->assertSame(450, $nutrition->energyEstimate($profile, 3) - $nutrition->energyEstimate($profile, 1));
        $this->assertSame(225.0, $nutrition::portion(150, 150, 100));
    }
}
