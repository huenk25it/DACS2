# Kiểm thử Momnest

Tạo một cơ sở dữ liệu SQL Server phát triển riêng, áp dụng migration, nạp danh mục và chạy `vendor/bin/phpunit`. Các bài nghiệp vụ dùng giao dịch hoàn tác. Bài upload ghi ảnh vào disk kiểm thử Laravel.

| Trường hợp | Dữ liệu và kết quả mong đợi |
|---|---|
| Đăng ký | Điều khoản được chấp nhận, mật khẩu và xác nhận khớp. Tham số role từ client không được sử dụng. Tài khoản mới vào thẳng trang hồ sơ thai kỳ. |
| Đăng nhập | Đúng email và mật khẩu tạo phiên. Đăng xuất hủy phiên. |
| Phân quyền | Mother nhận 403 ở trang quản trị. Admin nhận 403 ở trang nhật ký mẹ bầu. Mother khác không được mở hồ sơ hoặc ảnh. |
| Thai kỳ | Kiểm tra BMI, ranh giới tuần 14 và 28, ngày dự sinh 280 ngày, ngày bác sĩ cung cấp và trường hợp quá dự sinh. |
| Năng lượng và cân nặng | Kiểm tra mức cộng theo tam cá nguyệt, phạm vi cân nặng và điều kiện đa thai hoặc cần chăm sóc riêng. |
| Bữa ăn | Tính theo gram, sửa lượng sau khi danh mục đổi, xóa bản ghi và xóa snapshot liên quan. |
| Nước và chuỗi ngày | Ghi +250 ml trả JSON, tính chuỗi ngày, hoàn tác lần ghi gần nhất. |
| Gợi ý | Loại thực phẩm cần tránh và món có từ khóa dị ứng. |
| Cử động thai | Bắt đầu, ghi hai sự kiện, hoàn tác một, kết thúc và kiểm tra lịch sử. |
| Upload | Ảnh PNG lưu trên disk private, chủ sở hữu mở được và tài khoản khác nhận 404. |
| Báo cáo | Chọn nội dung, khoảng ngày, mở bản in và xác minh tệp Excel. |
| Admin | Thêm, sửa và xóa danh mục cùng thao tác kiểm tra phân quyền. |
| Hướng dẫn tuần thai | Hiển thị tuần 28 từ hồ sơ và trả 404 cho tuần ngoài phạm vi. |
| Phân tích nâng cao | Dữ liệu nhật ký tạo radar, cột chồng, bản đồ nhiệt và tỷ lệ theo ngày ghi nhận. Xu hướng cân nặng có đủ số đo xuất hiện trong trang mẹ bầu. |
| Nhắc mốc | Tạo thông báo tam cá nguyệt, huy hiệu và cân nặng. Chạy lại Scheduler không tạo bản sao. |
| Công thức | Cộng thành phần theo gram và để trống chỉ số thiếu dữ liệu. Kiểm tra dị ứng nguyên liệu và từ chối tự tham chiếu. |
| SMTP | Chuyển thư đặt lại mật khẩu tới Mailpit, mở liên kết và lưu mật khẩu mới trên SQL Server. |
