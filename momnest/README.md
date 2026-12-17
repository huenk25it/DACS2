# MOMNEST – Hành trình cùng mẹ

Ứng dụng Laravel 12, Blade, Tailwind CSS và SQL Server với hai vai trò **mẹ bầu** và **quản trị viên**. Thành viên đăng nhập để xem kho thực phẩm, kiến thức và các tính năng theo dõi. Giao diện dùng tiếng Việt, định dạng `dd/mm/yyyy` và múi giờ Việt Nam.

## Cài đặt trên Windows và Visual Studio Code

1. Mở thư mục `momnest` trong VS Code và mở terminal PowerShell.
2. Cài PHP 8.2 trở lên, Composer, Node.js cùng npm, SQL Server và SSMS. Bật extension PHP `zip` để xuất Excel. Chạy `where.exe php`, `php -v`, `php --ini` để kiểm tra terminal đang dùng đúng PHP.
3. Tải Microsoft ODBC Driver và driver PHP SQL Server tương thích với phiên bản PHP, kiến trúc x64/x86 và TS/NTS. Đặt hai DLL trong thư mục extension của bản PHP đó. Bật `sqlsrv` và `pdo_sqlsrv` trong đúng `php.ini`, sau đó kiểm tra bằng `php -m`. Khi có upload ảnh, cấu hình `upload_max_filesize=8M` và `post_max_size=12M`. [Hướng dẫn Microsoft](https://learn.microsoft.com/en-us/sql/connect/php/windows-install?view=sql-server-ver17)
4. Mở SSMS, kết nối vào instance SQL Server. Chạy [create-database.sql](database/create-database.sql) để tạo `MOMNEST_DB`. Có thể dùng [momnest-sqlserver.sql](database/momnest-sqlserver.sql) để tạo cả schema trống và ghi trạng thái migration trong một lần.
5. Chạy các lệnh sau từ thư mục dự án.

```powershell
composer install
Copy-Item .env.example .env
php artisan key:generate
npm ci
npm run build
```

6. Điền `DB_HOST` theo instance trong SSMS. Ví dụ, với Windows Shared Memory có thể dùng `DB_HOST='lpc:.\TEN_INSTANCE'` và để trống `DB_PORT`, `DB_USERNAME`, `DB_PASSWORD`. Với TCP, điền host cùng cổng, chẳng hạn `DB_HOST=127.0.0.1` và `DB_PORT=1433`. Dùng tài khoản cơ sở dữ liệu phù hợp với kiểu xác thực của máy chủ. Giá trị `DB_TRUST_SERVER_CERTIFICATE=true` phục vụ môi trường cục bộ. Khi triển khai HTTPS, dùng chứng chỉ SQL Server hợp lệ, đặt `DB_TRUST_SERVER_CERTIFICATE=false`, `SESSION_SECURE_COOKIE=true`, `APP_DEBUG=false` và cấu hình SMTP.
7. Áp dụng migration rồi chạy website.

```powershell
php artisan migrate
php artisan db:seed
php artisan serve
```

Mở [Momnest trên máy](http://127.0.0.1:8000). Biểu đồ, biểu tượng và hộp thoại tải thư viện từ CDN. Khi chỉnh Tailwind, có thể chạy `npm run dev` trong terminal thứ hai.

Trên Windows, nếu nạp các driver từ thư mục cục bộ, có thể chạy PHP trực tiếp. Thay đường dẫn PHP và thư mục chứa DLL theo máy của bạn.

```powershell
$phpPath = 'C:/xampp83/php/php.exe'
$drivers = (Resolve-Path 'storage/app/drivers').Path.Replace('\', '/')
& $phpPath -d extension=zip -d "extension=$drivers/php_pdo_sqlsrv.dll" -d "extension=$drivers/php_sqlsrv.dll" -S 127.0.0.1:8000 -t public
```

## Demo, email và Scheduler

Để tạo tài khoản mẫu, đặt mật khẩu tạm tối thiểu 12 ký tự bằng biến môi trường `MOMNEST_DEMO_PASSWORD` và chạy lại seeder trong `local` hoặc `testing`. Seeder tạo tài khoản `admin@momnest.test` và `me1@momnest.test` đến `me5@momnest.test`. Mỗi mẹ có 30 ngày dữ liệu giả lập. Kho demo có 50 món, 10 danh mục và 15 bài hướng dẫn/kiến thức. Các món thiếu kiểm duyệt được gắn nhãn demo và bị loại khỏi gợi ý.

Tài khoản đăng ký có thể thiết lập hồ sơ ngay. Với `MAIL_MAILER=log`, liên kết đặt lại mật khẩu được ghi trong `storage/logs`. Cấu hình SMTP để gửi liên kết đặt lại mật khẩu tới hộp thư thật. Cấp tài khoản quản trị qua `php artisan momnest:create-admin EMAIL "Tên quản trị"`. Lệnh hỏi mật khẩu quản trị.

Chạy `php artisan schedule:work` trong terminal khác để chạy nhắc lịch cục bộ. Khi triển khai, chạy `php artisan schedule:run` mỗi phút bằng scheduler hệ điều hành. Database notification hiển thị trong Cài đặt.

## Tài liệu bàn giao

- [ERD theo migration và từ điển dữ liệu](docs/du-lieu.md)
- [Route và API](docs-routes.txt)
- [Các ca kiểm thử](docs/kiem-thu.md)
- [Script SQL Server cho SSMS](database/momnest-sqlserver.sql)
- [Cấu hình môi trường mẫu](.env.example)
- [Cấu hình thư đặt lại mật khẩu](docs/trien-khai-va-smtp.md)

## Kiểm thử

Dùng SQL Server đã áp dụng migration và nạp danh mục. Chạy `php artisan test` khi driver có trong `php.ini`. Nếu nạp driver qua tùy chọn `-d extension=...`, chạy `php vendor/phpunit/phpunit/phpunit` trong cùng tiến trình với tùy chọn đó. Bộ kiểm thử nghiệp vụ dùng giao dịch hoàn tác và tránh tác động vào dữ liệu demo.

## Phạm vi triển khai hiện tại

Nhật ký bữa, nước và cân nặng dùng dữ liệu thật và có thể sửa hoặc xóa. Hồ sơ thai kỳ có lịch sử. Đề xuất kết hợp khẩu phần, dữ liệu hôm nay, các ngày có ghi, sở thích, tam cá nguyệt và độ đa dạng. Trợ lý truy xuất nội dung đã xuất bản. Báo cáo gồm bản in lưu PDF qua trình duyệt và tệp Excel. Các biểu đồ sử dụng dữ liệu ghi nhận.

Hành trình 0–41 tuần dẫn tới nguồn NHS theo tuần. Theo dõi cân nặng hiển thị vùng tham khảo và xu hướng theo dữ liệu có đủ khoảng thời gian. Phân tích dinh dưỡng có radar, doughnut, cột chồng và bản đồ nhiệt. Quản trị chỉnh công thức nhiều nguyên liệu trong mục Thực phẩm và món ăn. Thông báo theo mốc và xu hướng chạy mỗi 15 phút, với tùy chọn bật hoặc tắt trong Cài đặt. Các món thiếu ảnh hiển thị biểu tượng thực phẩm. Từ điển dữ liệu mô tả schema đang chạy.

MOMNEST hỗ trợ ghi chép và tham khảo trong thai kỳ. Nội dung trên website không thay thế việc thăm khám, chẩn đoán, điều trị hoặc tư vấn của nhân viên y tế.
