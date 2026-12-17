# Cấu hình thư đặt lại mật khẩu

## Cấu hình SMTP khi có tài khoản gửi

Đặt các biến sau trong vùng cấu hình của máy chủ. Thay giá trị mẫu bằng thông tin chính xác từ nhà cung cấp. Với nhà cung cấp yêu cầu TLS ngay khi mở kết nối, dùng `MAIL_SCHEME=smtps` và cổng họ chỉ định. Với STARTTLS trên cổng 587, thường dùng `MAIL_SCHEME=smtp`.

```dotenv
APP_URL=https://momnest.example.com
APP_ENV=production
APP_DEBUG=false
SESSION_SECURE_COOKIE=true
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.example.com
MAIL_PORT=587
MAIL_USERNAME=
MAIL_PASSWORD=
MAIL_FROM_ADDRESS=momnest@example.com
MAIL_FROM_NAME=MOMNEST
```

Chỉ cấu hình SMTP tại môi trường đã có địa chỉ gửi và quyền gửi hợp lệ. Sau khi đổi môi trường, chạy `php artisan config:cache`. Kiểm tra luồng quên mật khẩu bằng một địa chỉ thử có quyền sử dụng và xác nhận liên kết trong thư trỏ đến miền HTTPS của Momnest.

## Kiểm chứng SMTP cục bộ

Mailpit chạy riêng trên loopback. Dùng HTTP cổng 8026 để xem hộp thư và SMTP cổng 1026 để nhận thư. Bộ kiểm thử dùng địa chỉ giả lập `@momnest.test`, mở liên kết đặt lại mật khẩu và đối chiếu hash mới trong SQL Server.

```powershell
mailpit --listen 127.0.0.1:8026 --smtp 127.0.0.1:1026 --disable-version-check
```

Ở terminal test, bật kiểm thử SMTP và chạy PHPUnit với PHP đã nạp hai driver SQL Server.

```powershell
$env:MOMNEST_TEST_SMTP = '1'
php vendor/phpunit/phpunit/phpunit --filter AccountMailWorkflowTest
```

[Hướng dẫn cài Mailpit](https://mailpit.axllent.org/docs/install/)
