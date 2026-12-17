<?php

namespace Database\Seeders;

use App\Models\Food;
use App\Models\FoodCategory;
use App\Models\Nutrient;
use App\Models\PregnancyProfile;
use App\Models\ReferenceSource;
use App\Models\User;
use App\Services\FoodSafetyService;
use App\Services\JournalService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            'calories' => ['Năng lượng', 'kcal'], 'protein' => ['Protein', 'g'], 'carbs' => ['Carbohydrate', 'g'],
            'fat' => ['Chất béo', 'g'], 'iron' => ['Sắt', 'mg'], 'calcium' => ['Canxi', 'mg'],
            'folate' => ['Folate', 'µg DFE'], 'dha' => ['DHA', 'mg'], 'vitamin_d' => ['Vitamin D', 'µg'],
            'vitamin_c' => ['Vitamin C', 'mg'], 'fiber' => ['Chất xơ', 'g'], 'water' => ['Nước uống', 'ml'],
        ] as $code => [$label,$unit]) {
            Nutrient::firstOrCreate(['code' => $code], compact('label', 'unit'));
        }

        if (app()->environment('local', 'testing')) {
            $this->demo();
        }
    }

    private function demo(): void
    {
        $catalog = [
            'Ngũ cốc và tinh bột' => ['Cơm trắng', 'Bún gạo', 'Khoai lang luộc', 'Cháo yến mạch', 'Bánh mì nguyên cám'],
            'Rau xanh' => ['Bắp cải luộc', 'Cải bó xôi luộc', 'Rau muống luộc', 'Cải thìa hấp', 'Bông cải xanh hấp'],
            'Trái cây' => ['Đu đủ chín', 'Xoài chín', 'Chuối tiêu', 'Cam sành', 'Thanh long'],
            'Đậu và hạt' => ['Đậu xanh nấu chín', 'Đậu phụ hấp', 'Đậu đỏ nấu chín', 'Hạt điều rang', 'Hạt mè rang'],
            'Trứng' => ['Trứng gà luộc chín kỹ', 'Trứng hấp chín', 'Trứng cút luộc', 'Trứng chiên chín', 'Trứng kho'],
            'Gia cầm' => ['Ức gà hầm chín', 'Gà hấp gừng', 'Cháo gà', 'Gà kho nghệ', 'Canh gà hầm củ sen'],
            'Thịt' => ['Thịt heo thăn nướng chín', 'Cháo thịt bò nấu chín', 'Thịt bằm hấp', 'Thịt bò xào chín', 'Thịt heo kho gừng'],
            'Cá và hải sản' => ['Cá hồi Đại Tây Dương nướng chín', 'Cá rô phi nướng chín', 'Tôm luộc chín', 'Cá ngừ vây vàng nướng chín', 'Cá kiếm nướng chín'],
            'Sữa và sản phẩm từ sữa' => ['Sữa chua tiệt trùng', 'Sữa bò tiệt trùng', 'Sữa chua uống tiệt trùng', 'Sữa chua nếp cẩm', 'Bánh flan sữa'],
            'Canh và món phối hợp' => ['Canh bí đỏ', 'Canh rau ngót thịt bằm', 'Canh bắp cải nấu tôm', 'Cơm tôm và bắp cải luộc', 'Canh khoai mỡ'],
        ];
        $fish = ReferenceSource::firstOrCreate(['title' => 'FDA/EPA · Advice About Eating Fish'], ['url' => 'https://www.fda.gov/food/consumers/advice-about-eating-fish']);
        $safeCooking = ReferenceSource::firstOrCreate(['title' => 'FDA · Food Safety for Moms-to-Be'], ['url' => 'https://www.fda.gov/food/people-risk-foodborne-illness/meat-poultry-seafood-food-safety-moms-be']);
        $cdc = ReferenceSource::firstOrCreate(['title' => 'CDC · Weight Gain During Pregnancy'], ['url' => 'https://www.cdc.gov/maternal-infant-health/pregnancy-weight/']);
        $nhs = ReferenceSource::firstOrCreate(['title' => "NHS · Your baby's movements"], ['url' => 'https://www.nhs.uk/pregnancy/keeping-well/your-babys-movements/']);
        $energySource = ReferenceSource::firstOrCreate(['title' => 'IOM · Ước tính năng lượng'], ['url' => 'https://www.ncbi.nlm.nih.gov/books/NBK32812/']);
        $fishValues = [
            'Cá hồi Đại Tây Dương nướng chín' => ['safe', 'cá', 'Cá hồi thuộc nhóm lựa chọn ít thủy ngân của FDA/EPA.', [206, 22.1, .34, 15, 34, 1457]],
            'Cá rô phi nướng chín' => ['safe', 'cá', 'Cá rô phi thuộc nhóm lựa chọn ít thủy ngân của FDA/EPA.', [128, 26.15, .69, 14, 6, 130]],
            'Tôm luộc chín' => ['safe', 'tôm, giáp xác', 'Tôm thuộc nhóm lựa chọn ít thủy ngân của FDA/EPA.', [119, 22.78, .32, 91, 24, 141]],
            'Cá ngừ vây vàng nướng chín' => ['limit', 'cá, cá ngừ', 'FDA/EPA xếp cá ngừ vây vàng vào nhóm Good Choices.', [130, 29.15, .92, 4, 2, 105]],
            'Cá kiếm nướng chín' => ['avoid', 'cá', 'FDA/EPA xếp cá kiếm vào nhóm cần tránh vì hàm lượng thủy ngân.', [172, 23.45, .45, 6, 2, 772]],
        ];

        foreach ($catalog as $category => $names) {
            $group = FoodCategory::firstOrCreate(['name' => $category]);
            foreach ($names as $name) {
                $fishData = $fishValues[$name] ?? null;
                $food = Food::firstOrCreate(['name' => $name], [
                    'search_name' => FoodSafetyService::normalize($name), 'food_category_id' => $group->id,
                    'portion_g' => 100, 'safety' => $fishData[0] ?? 'safe',
                    'allergens' => $fishData[1] ?? null, 'warning' => $fishData[2] ?? null,
                    'status' => $fishData ? 'reviewed' : 'demo', 'allergens_verified' => $fishData !== null,
                    'reference_source_id' => $fishData ? $fish->id : null,
                    'description' => $fishData ? 'Khẩu phần 100 g. Thành phần tham khảo từ USDA FoodData Central SR Legacy 2018.' : 'Mục mẫu để thử tìm kiếm và ghi nhật ký.',
                    'preparation' => $fishData ? 'Nấu chín kỹ và sơ chế riêng với thực phẩm sống. Xem giới hạn khẩu phần ở nguồn FDA/EPA.' : null,
                    'diet' => in_array($category, ['Ngũ cốc và tinh bột', 'Rau xanh', 'Trái cây', 'Đậu và hạt'], true) ? 'vegan' : 'standard',
                ]);
                if ($fishData && $food->wasRecentlyCreated) {
                    foreach (array_combine(['calories', 'protein', 'iron', 'calcium', 'folate', 'dha'], $fishData[3]) as $code => $amount) {
                        $food->nutrients()->attach($code, ['amount' => $amount]);
                    }
                }
            }
        }

        $articles = [
            ['Ghi cử động thai trong nhật ký', 'Thai kỳ', 'Mẹ có thể ghi từng cử động và xem lịch sử của các phiên. Nếu bé cử động ít hơn hoặc khác bình thường, liên hệ ngay cơ sở sản khoa.', $nhs],
            ['Cân nặng trong thai kỳ', 'Thai kỳ', 'Cân nặng trước khi mang thai được dùng để tính BMI và tìm khung tham khảo cho người trưởng thành mang thai đơn. Trao đổi với cơ sở y tế về mục tiêu cá nhân.', $cdc],
            ['Chọn cá và hải sản trong thai kỳ', 'Dinh dưỡng', 'Xem đúng loài cá và cách chế biến. FDA/EPA phân nhóm loài cá theo hàm lượng thủy ngân và hướng dẫn khẩu phần theo nhóm.', $fish],
            ['Chế biến thịt và hải sản', 'Dinh dưỡng', 'Tách thực phẩm sống khỏi món đã nấu và nấu chín kỹ. Xem hướng dẫn FDA về nhiệt độ chế biến phù hợp với từng loại nguyên liệu.', $safeCooking],
            ['Tìm hiểu ước tính năng lượng', 'Dinh dưỡng', 'Mức tham khảo phụ thuộc độ tuổi, chiều cao, cân nặng trước thai kỳ và hoạt động. Mẹ có thể nhập mục tiêu đã được cơ sở y tế tư vấn trong Cài đặt.', $energySource],
        ];
        foreach ([
            'Tạo hồ sơ thai kỳ' => 'Vào Hồ sơ thai kỳ, điền thông tin và chọn Lưu hồ sơ.',
            'Sử dụng ngày dự sinh bác sĩ cung cấp' => 'Mẹ có thể nhập ngày dự sinh do bác sĩ xác định trong hồ sơ.',
            'Ghi món trong bữa ăn' => 'Vào Nhật ký ăn uống, chọn món, bữa, khẩu phần và giờ ăn.',
            'Ghi món tự tạo' => 'Chọn Món tự nhập và điền tên món cùng giá trị mẹ biết theo khẩu phần đã ăn.',
            'Theo dõi nước uống' => 'Dùng nút thêm nhanh hoặc nhập lượng nước đã uống trong nhật ký.',
            'Lọc biểu đồ theo ngày' => 'Trong Phân tích và thống kê, chọn khoảng thời gian và Áp dụng.',
            'Lưu ảnh kỷ niệm' => 'Mở Album kỷ niệm, thêm tiêu đề, ngày và tệp ảnh.',
            'Chuẩn bị đồ dùng đi sinh' => 'Mở Chuẩn bị đón bé và tạo từng việc cần hoàn thành.',
            'Nhận lời nhắc uống nước' => 'Trong Cài đặt, chọn giờ nhắc và nhập mật khẩu để lưu cấu hình.',
            'In báo cáo mang theo khi đi khám' => 'Ở trang Phân tích và thống kê, chọn khoảng ngày và các mục cần đưa vào bản in.',
        ] as $title => $body) {
            $articles[] = [$title, 'Hướng dẫn Momnest', $body, null];
        }
        foreach ($articles as [$title, $category, $body, $source]) {
            DB::table('articles')->updateOrInsert(['title' => $title], [
                'category' => $category, 'body' => $body, 'reference_source_id' => $source?->id,
                'published' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $password = env('MOMNEST_DEMO_PASSWORD');
        if (! is_string($password) || strlen($password) < 12) {
            return;
        }
        $admin = User::firstOrCreate(['email' => 'admin@momnest.test'], ['name' => 'Quản trị Momnest', 'password' => $password]);
        if ($admin->wasRecentlyCreated) {
            $admin->forceFill(['role' => 'admin'])->save();
        }
        foreach ([8, 16, 24, 31, 36] as $index => $week) {
            $user = User::firstOrCreate(['email' => 'me'.($index + 1).'@momnest.test'], ['name' => ['Lan', 'Mai', 'Huệ', 'An', 'Linh'][$index], 'password' => $password]);
            if (! $user->wasRecentlyCreated) {
                continue;
            }
            $profile = new PregnancyProfile([
                'birth_date' => today()->subYears(27), 'lmp' => today()->subWeeks($week), 'height_cm' => 160,
                'starting_kg' => 55, 'nickname' => ['Bông', 'Mít', 'Đậu', 'Mây', 'Bơ'][$index], 'activity' => 'moderate',
            ]);
            $profile->user_id = $user->id;
            $profile->save();
            $food = Food::where('name', 'Cá hồi Đại Tây Dương nướng chín')->firstOrFail();
            $journal = app(JournalService::class);
            for ($day = 0; $day < 30; $day++) {
                $date = today()->subDays($day)->setTime(12, 0)->min(now());
                $journal->meal($profile, ['food_id' => $food->id, 'recorded_at' => $date, 'grams' => 50 + $day, 'meal' => 'lunch']);
                DB::table('water_logs')->insert(['pregnancy_profile_id' => $profile->id, 'recorded_at' => $date, 'ml' => 150 + 10 * ($day % 5)]);
                if ($day % 7 === 0) {
                    DB::table('weight_logs')->insert(['pregnancy_profile_id' => $profile->id, 'recorded_on' => $date->toDateString(), 'kg' => 60 - $day / 10]);
                }
            }
            DB::table('appointments')->insert(['pregnancy_profile_id' => $profile->id, 'title' => 'Khám thai định kỳ', 'recorded_at' => today()->addDays(3)->setTime(9, 0)]);
            DB::table('nutrition_goals')->insert(['pregnancy_profile_id' => $profile->id, 'nutrient_code' => 'water', 'amount' => 1900]);
            DB::table('recommendation_feedback')->insert(['user_id' => $user->id, 'food_id' => $food->id, 'liked' => true]);
            if ($week >= 28) {
                $session = DB::table('kick_count_sessions')->insertGetId(['pregnancy_profile_id' => $profile->id, 'started_at' => now()->subMinutes(40), 'ended_at' => now()->subMinutes(15)]);
                foreach ([35, 32, 29, 26, 22, 18] as $minute) {
                    DB::table('kick_count_events')->insert(['kick_count_session_id' => $session, 'recorded_at' => now()->subMinutes($minute)]);
                }
            }
        }
    }
}
