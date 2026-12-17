<?php

namespace Tests\Feature;

use App\Models\PregnancyProfile;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class VietnameseDatesTest extends TestCase
{
    use DatabaseTransactions;

    public function test_vietnamese_profile_dates_round_trip_without_swapping_day_and_month(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 15:30:00'));
        $user = User::factory()->create();
        $this->actingAs($user);

        $profile = [
            'birth_date' => '05/04/1998', 'lmp' => '06/09/2026', 'clinical_due_date' => '13/06/2027',
            'height_cm' => 160, 'starting_kg' => 55, 'activity' => 'moderate', 'diet' => 'standard',
            'multiple' => 0, 'special_care' => 0, 'early_kicks' => 0,
        ];

        $this->get(route('mother.profile'))->assertOk()->assertSee('dd/mm/yyyy');

        $this->postJson(route('mother.profile.store'), array_replace($profile, ['birth_date' => '31/04/1998']))
            ->assertUnprocessable()->assertJsonPath('errors.birth_date.0', 'Nhập ngày sinh hợp lệ theo dạng ngày/tháng/năm (dd/mm/yyyy).');
        $this->post(route('mother.profile.store'), $profile)->assertRedirect(route('mother.dashboard'));

        $saved = PregnancyProfile::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame('1998-04-05', $saved->birth_date->toDateString());
        $this->assertSame('2026-09-06', $saved->lmp->toDateString());

        $this->get(route('mother.profile.edit', $saved))->assertOk()
            ->assertSee('value="05/04/1998"', false)->assertSee('value="06/09/2026"', false);
        $this->get(route('mother.dashboard'))->assertOk()->assertSee('13/06/2027');
    }

    public function test_journal_filters_and_report_accept_vietnamese_dates(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-16 15:30:00'));
        $user = User::factory()->create();
        $profile = new PregnancyProfile([
            'birth_date' => '1998-04-05', 'lmp' => '2026-09-06', 'height_cm' => 160,
            'starting_kg' => 55, 'activity' => 'moderate',
        ]);
        $profile->user_id = $user->id;
        $profile->save();
        $this->actingAs($user);

        $this->post(route('mother.journal.store', 'weights'), ['recorded_on' => '10/12/2026', 'kg' => 60])
            ->assertRedirect(route('mother.journal', 'weights'));
        $this->postJson(route('mother.journal.store', 'appointments'), ['title' => 'Ngày không hợp lệ', 'recorded_at' => '12/31/2026 09:00'])
            ->assertUnprocessable()->assertJsonPath('errors.recorded_at.0', 'Nhập ngày và giờ hợp lệ theo dạng dd/mm/yyyy HH:mm.');
        $this->post(route('mother.journal.store', 'appointments'), ['title' => 'Lịch khám mẫu', 'recorded_at' => '17/12/2026 09:30'])
            ->assertRedirect(route('mother.journal', 'appointments'));

        $this->get(route('mother.journal', ['appointments', 'to' => '18/12/2026']))
            ->assertOk()->assertSee('Lịch khám mẫu')->assertSee('17/12/2026 09:30');
        $this->get(route('mother.journal', ['appointments', 'to' => '16/12/2026']))
            ->assertOk()->assertDontSee('Lịch khám mẫu');
        $this->get(route('mother.analytics', ['to' => '12/12/2026']))
            ->assertOk()->assertSee('value="06/12/2026"', false)->assertSee('value="12/12/2026"', false);
        $this->get(route('mother.report', ['from' => '09/12/2026', 'to' => '18/12/2026', 'sections' => ['weights', 'appointments']]))
            ->assertOk()->assertSee('09/12/2026 đến 18/12/2026')->assertSee('10/12/2026')->assertSee('17/12/2026 09:30');
    }

    public function test_system_validation_and_missing_pages_use_vietnamese(): void
    {
        $this->postJson(route('register'), ['email' => 'khong-hop-le'])
            ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Vui lòng nhập địa chỉ thư điện tử hợp lệ.');

        $this->get('/trang-khong-ton-tai')->assertNotFound()->assertSee('Không tìm thấy trang');
        $this->getJson('/trang-khong-ton-tai')->assertNotFound()->assertJsonPath('message', 'Không tìm thấy trang');
    }
}
