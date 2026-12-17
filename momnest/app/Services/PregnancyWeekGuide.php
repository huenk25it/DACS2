<?php

namespace App\Services;

class PregnancyWeekGuide
{
    private const NHS_GUIDE = 'https://www.nhs.uk/best-start-in-life/pregnancy/week-by-week-guide-to-pregnancy/';

    private const DEVELOPMENT = [
        0 => ['Bắt đầu tính tuổi thai', 'Ngày đầu kỳ kinh cuối là mốc tính tuổi thai theo lịch.'],
        1 => ['Giai đoạn trước rụng trứng', 'Cơ thể thường vẫn đang ở giai đoạn chuẩn bị rụng trứng.'],
        2 => ['Quanh thời điểm rụng trứng', 'Thời điểm rụng trứng thay đổi theo chu kỳ. Thụ tinh có thể xảy ra quanh giai đoạn này.'],
        3 => ['Phôi bắt đầu làm tổ', 'Sau khi thụ tinh, các tế bào phân chia khi di chuyển về tử cung. Phôi có thể làm tổ ở niêm mạc.'],
        4 => ['Phôi phát triển trong túi ối', 'Phôi còn rất nhỏ. Các mô sẽ tạo thành nhau thai bắt đầu phát triển.'],
        5 => ['Não và tủy sống hình thành', 'Hệ thần kinh phát triển nhanh. Những đường nét đầu tiên của khuôn mặt dần xuất hiện.'],
        6 => ['Mầm tay và chân xuất hiện', 'Những mầm nhỏ sẽ phát triển thành tay và chân. Các vùng tạo thành tai cũng bắt đầu hiện rõ.'],
        7 => ['Hệ thần kinh phát triển nhanh', 'Não và tủy sống tiếp tục định hình khi phôi lớn lên.'],
        8 => ['Các đường nét cơ thể rõ hơn', 'Đầu và các chi ngày càng dễ nhận ra. Chiều dài tham khảo khoảng 16 mm.'],
        9 => ['Khuôn mặt định hình', 'Mí mắt che mắt đang phát triển. Miệng và lưỡi đã rõ hơn.'],
        10 => ['Bé bắt đầu cử động', 'Các cử động nhỏ có thể quan sát khi siêu âm. Hàm và các mầm răng sữa đang hình thành.'],
        11 => ['Thân bé lớn nhanh', 'Đầu vẫn chiếm tỷ lệ lớn. Tay và chân đã có thể cử động dù mẹ thường chưa cảm thấy.'],
        12 => ['Hình dáng thai nhi rõ hơn', 'Chiều dài đầu–mông tham khảo khoảng 5,4 cm. Các bộ phận của cơ thể tiếp tục hoàn thiện.'],
        13 => ['Cử động phối hợp dần', 'Những cử động ban đầu còn giật nhẹ và dần trở nên linh hoạt hơn.'],
        14 => ['Đầu tròn dần', 'Tỷ lệ đầu và thân thay đổi. Bé có thể nuốt một lượng nhỏ nước ối.'],
        15 => ['Lông tơ và lông mi phát triển', 'Lông tơ phủ dần cơ thể. Lông mày, lông mi và khả năng nhận biết ánh sáng đang phát triển.'],
        16 => ['Bé có thể nắm tay', 'Hệ thần kinh tiếp tục hỗ trợ cử động tay, chân và những biểu cảm tự phát.'],
        17 => ['Móng tay và dấu vân tay', 'Móng tay bắt đầu mọc và các đường vân tay riêng của bé hình thành.'],
        18 => ['Phản xạ đang phát triển', 'Bé tiếp tục phát triển thính giác, cảm nhận, phản xạ mút và nuốt.'],
        19 => ['Các mầm răng tiếp tục hình thành', 'Mầm răng vĩnh viễn bắt đầu phát triển phía sau nhóm răng sữa.'],
        20 => ['Bé cử động đa dạng hơn', 'Bé có thể xoay người và mút ngón tay khi luyện phản xạ mút.'],
        21 => ['Bé tiếp nhận âm thanh', 'Bé có thể nghe tiếng động và giọng nói từ bên ngoài tử cung.'],
        22 => ['Phổi và vị giác phát triển', 'Bé thực hiện các động tác giống hô hấp trong tử cung. Các nụ vị giác tiếp tục phát triển.'],
        23 => ['Tay chân cân đối hơn', 'Tỷ lệ tay chân gần với hình dáng sau sinh hơn và bé vẫn thường xuyên cử động.'],
        24 => ['Cơ thể lớn lên cân đối', 'Chiều dài đầu–gót tham khảo khoảng 30 cm. Bé tiếp tục tăng trưởng trong tử cung.'],
        25 => ['Cử động rõ hơn', 'Bé có thể giật mình trước tiếng động lớn. Một số mẹ cảm nhận được lúc bé nấc.'],
        26 => ['Bé bắt đầu mở mắt', 'Khả năng mở mắt và chớp mắt đang phát triển.'],
        27 => ['Các cơ quan tiếp tục trưởng thành', 'Bé tích thêm mỡ dưới da và những nếp da dần đầy hơn.'],
        28 => ['Tim và cơ thể tiếp tục phát triển', 'Chiều dài đầu–gót tham khảo khoảng 37,6 cm. Nhịp tim thay đổi theo quá trình phát triển.'],
        29 => ['Bé tăng thêm mô mỡ', 'Các cơ quan tiếp tục trưởng thành. Lớp phủ bảo vệ da có thể dần thay đổi.'],
        30 => ['Thị giác tiếp tục phát triển', 'Mắt bé đã có thể điều chỉnh tiêu điểm và thị giác sẽ còn phát triển sau sinh.'],
        31 => ['Bé phản ứng với âm thanh quen thuộc', 'Bé vẫn cử động, mút ngón tay và bắt đầu nhận ra một số giọng nói quen thuộc.'],
        32 => ['Giai đoạn tăng cân', 'Trong các tuần tiếp theo, bé tiếp tục tích lũy mô mỡ và tăng cân.'],
        33 => ['Xương dần cứng hơn', 'Xương sọ vẫn có các vùng mềm và khe linh hoạt để thích nghi khi sinh.'],
        34 => ['Bé thường co người', 'Chân bé có thể gập về phía ngực. Các cử động vẫn tiếp diễn khi không gian hẹp dần.'],
        35 => ['Mô mỡ giúp giữ ấm', 'Bé tiếp tục tăng mỡ dưới da để hỗ trợ điều hòa thân nhiệt sau khi sinh.'],
        36 => ['Bé luyện phản xạ bú', 'Phản xạ mút đã phát triển hơn và các cơ quan tiếp tục chuẩn bị cho thời điểm chào đời.'],
        37 => ['Cơ mặt linh hoạt hơn', 'Bé có thể có những biểu cảm tự phát như nhăn mặt.'],
        38 => ['Lông tơ thưa dần', 'Nhiều bé đã mất phần lớn lớp lông tơ. Phân su đang tích tụ trong ruột.'],
        39 => ['Da có lớp bảo vệ', 'Da bé dày hơn trước. Lớp chất gây có thể vẫn còn trên da khi bé chào đời.'],
        40 => ['Đến mốc dự sinh', 'Bé vẫn cử động theo nhịp quen thuộc dù không gian trong tử cung hẹp hơn.'],
        41 => ['Theo dõi sau mốc dự sinh', 'Nếu thai kỳ đã qua ngày dự sinh, hãy theo kế hoạch theo dõi của cơ sở sản khoa.'],
    ];

    public function week(int $week): array
    {
        $week = max(0, min(41, $week));
        [$title, $description] = self::DEVELOPMENT[$week];
        $section = match (true) {
            $week < 13 => '1st', $week < 28 => '2nd', default => '3rd'
        };

        return compact('week', 'title', 'description') + [
            'source' => $week < 4
                ? 'https://111.wales.nhs.uk/doityourself/pregnancy/4to8weeks?locale=en'
                : self::NHS_GUIDE.$section.'-trimester/week-'.$week.'/',
        ];
    }
}
