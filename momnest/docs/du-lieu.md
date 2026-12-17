# Từ điển dữ liệu MOMNEST_DB

Schema thực thi nằm trong [script SQL Server](../database/momnest-sqlserver.sql). Khóa chính mặc định là `id` kiểu BIGINT IDENTITY. Các bảng Eloquent thông thường có `created_at` và `updated_at`. Ngày và giờ ghi nhật ký dùng giờ Việt Nam.

| Bảng | Thuộc tính nghiệp vụ |
|---|---|
| users | name là họ tên, email duy nhất, email_verified_at lưu thời điểm xác thực từ phiên bản trước, password là hash, remember_token dùng cho đăng nhập ghi nhớ, role là mother/admin, enabled là trạng thái truy cập. Guest là khách chưa đăng nhập. |
| password_reset_tokens | email là khóa, token đặt lại đã băm, created_at dùng để hết hạn. |
| sessions | id là khóa chuỗi, user_id gắn tài khoản, ip_address và user_agent mô tả phiên, payload chứa trạng thái phiên, last_activity là thời gian Unix. |
| cache | key là khóa, value chứa giá trị, expiration là thời gian Unix. |
| cache_locks | key là khóa, owner nhận diện bên giữ khóa, expiration là thời gian Unix. |
| jobs | queue, payload, attempts, reserved_at, available_at và created_at quản lý hàng đợi. |
| job_batches | id là khóa, name là tên nhóm, total_jobs, pending_jobs, failed_jobs là số lượng, failed_job_ids là danh sách, options là cấu hình, cancelled_at, created_at và finished_at là mốc Unix. |
| failed_jobs | uuid duy nhất; connection, queue, payload, exception và failed_at mô tả công việc thất bại. |
| migrations | migration là tên tệp và batch là lượt áp dụng. |
| pregnancy_profiles | user_id là chủ sở hữu; birth_date, lmp và clinical_due_date là ngày sinh, ngày đầu kỳ kinh cuối và ngày bác sĩ dự sinh; nickname là tên bé; height_cm và starting_kg là chiều cao và cân nặng nền; activity, multiple, special_care, early_kicks, diet, allergies, dislikes và clinical_notes là thông tin khai báo; active xác định hồ sơ hiện tại. |
| food_categories | name duy nhất là tên nhóm. |
| reference_sources | title là tên nguồn và url là liên kết. |
| nutrients | code là khóa, label là tên hiển thị, unit là đơn vị. |
| foods | food_category_id, reference_source_id là khóa ngoại; name, search_name, description và image là dữ liệu hiển thị; portion_g là khẩu phần chuẩn; safety là mức an toàn; diet, allergens, allergens_verified, preparation, warning, trimester, status và active dùng cho lọc hoặc kiểm duyệt. |
| food_nutrients | food_id và nutrient_code là khóa ghép; amount DECIMAL là lượng trên khẩu phần chuẩn của món. |
| recipe_ingredients | recipe_food_id và ingredient_food_id là khóa ghép, cùng tham chiếu foods. grams là khối lượng nguyên liệu trong khẩu phần công thức. |
| food_safety_warnings | food_id và trimester là cặp duy nhất; reference_source_id, safety và warning chứa mức, nguồn và lý do tăng cảnh báo. |
| nutrition_goals | pregnancy_profile_id và nutrient_code là khóa ghép; amount DECIMAL là mục tiêu mỗi ngày theo đơn vị của nutrients. |
| meal_items | pregnancy_profile_id là hồ sơ; food_id tùy chọn; recorded_at là giờ ăn; meal là nhóm bữa; food_name và grams phản ánh món và khẩu phần đã ăn. |
| meal_item_nutrients | meal_item_id và nutrient_code là khóa ghép; amount DECIMAL là lượng bảo toàn tại thời điểm ghi. |
| water_logs | pregnancy_profile_id là hồ sơ; recorded_at là giờ uống; ml là lượng nước trực tiếp. |
| weight_logs | pregnancy_profile_id và recorded_on là cặp duy nhất; kg DECIMAL là số đo. |
| mood_logs, symptom_logs | pregnancy_profile_id, title, notes, recorded_at là hồ sơ, tiêu đề, ghi chú và giờ ghi nhận. |
| appointments | pregnancy_profile_id, title, notes, recorded_at là hồ sơ, tên lịch, ghi chú và giờ hẹn. |
| pregnancy_memories | pregnancy_profile_id, title, notes, recorded_at như nhật ký; private_path là đường dẫn ảnh trong disk riêng tư. |
| checklist_items | pregnancy_profile_id, title, notes, recorded_at như nhật ký; completed là trạng thái hoàn thành. |
| kick_count_sessions | pregnancy_profile_id là hồ sơ, started_at và ended_at là giờ bắt đầu/kết thúc, notes là ghi chú. ended_at để trống khi phiên đang mở. |
| kick_count_events | kick_count_session_id là phiên, recorded_at là giờ ghi một cử động. |
| articles | reference_source_id là nguồn; title, category và body là tiêu đề, chuyên mục và nội dung; published kiểm soát hiển thị. |
| favorite_foods | user_id và food_id là cặp duy nhất. |
| recommendation_feedback | user_id và food_id là cặp duy nhất; liked là phản hồi thích hoặc bỏ qua. |
| food_search_history | food_id là mục được mở, user_id tùy chọn đối với khách, created_at là giờ tra cứu. |
| sample_menus | name, description, reference_source_id, trimester và published là tên, mô tả, nguồn, giai đoạn và trạng thái xuất bản. |
| sample_menu_items | sample_menu_id, food_id và meal là cặp ba duy nhất; grams là khẩu phần. |
| saved_meals | pregnancy_profile_id, name và meal xác định bữa thường dùng. |
| saved_meal_items | saved_meal_id là bữa, food_id tùy chọn, food_name và grams là tên và lượng đã lưu. |
| saved_meal_nutrients | saved_meal_item_id và nutrient_code là khóa ghép, amount là lượng đã lưu. |
| user_settings | user_id là khóa. journal_reminder và water_reminder là giờ nhắc tùy chọn. appointment_reminder, milestone_reminder và weight_trend_reminder là cờ nhắc lịch khám, mốc thai kỳ và xu hướng cân nặng. |
| notifications | id UUID, type là lớp thông báo, notifiable_type/id là người nhận, data là JSON thông báo, read_at là giờ đọc. |
| admin_audit_logs | user_id là người thao tác, resource và resource_id xác định mục quản trị, operation là loại thao tác. |

```mermaid
erDiagram
    USERS ||--o{ PREGNANCY_PROFILES : owns
    USERS ||--o| USER_SETTINGS : configures
    USERS ||--o{ FAVORITE_FOODS : stores
    USERS ||--o{ FOOD_SEARCH_HISTORY : looks_up
    USERS ||--o{ RECOMMENDATION_FEEDBACK : rates
    USERS ||--o{ NOTIFICATIONS : receives
    USERS o|--o{ ADMIN_AUDIT_LOGS : writes
    FOOD_CATEGORIES ||--o{ FOODS : groups
    REFERENCE_SOURCES o|--o{ FOODS : supports
    REFERENCE_SOURCES ||--o{ FOOD_SAFETY_WARNINGS : supports
    FOODS ||--o{ FOOD_SAFETY_WARNINGS : qualifies
    FOODS ||--o{ FOOD_NUTRIENTS : contains
    FOODS ||--o{ RECIPE_INGREDIENTS : recipe
    FOODS ||--o{ RECIPE_INGREDIENTS : ingredient
    NUTRIENTS ||--o{ FOOD_NUTRIENTS : measures
    NUTRIENTS ||--o{ NUTRITION_GOALS : measures
    NUTRIENTS ||--o{ MEAL_ITEM_NUTRIENTS : measures
    NUTRIENTS ||--o{ SAVED_MEAL_NUTRIENTS : measures
    FOODS ||--o{ FAVORITE_FOODS : selected
    FOODS ||--o{ FOOD_SEARCH_HISTORY : viewed
    FOODS ||--o{ RECOMMENDATION_FEEDBACK : evaluated
    FOODS o|--o{ MEAL_ITEMS : selected
    FOODS o|--o{ SAVED_MEAL_ITEMS : selected
    FOODS ||--o{ SAMPLE_MENU_ITEMS : selected
    SAMPLE_MENUS ||--o{ SAMPLE_MENU_ITEMS : contains
    REFERENCE_SOURCES o|--o{ SAMPLE_MENUS : supports
    REFERENCE_SOURCES o|--o{ ARTICLES : supports
    PREGNANCY_PROFILES ||--o{ NUTRITION_GOALS : sets
    PREGNANCY_PROFILES ||--o{ MEAL_ITEMS : journals
    MEAL_ITEMS ||--o{ MEAL_ITEM_NUTRIENTS : snapshots
    PREGNANCY_PROFILES ||--o{ SAVED_MEALS : stores
    SAVED_MEALS ||--o{ SAVED_MEAL_ITEMS : contains
    SAVED_MEAL_ITEMS ||--o{ SAVED_MEAL_NUTRIENTS : snapshots
    PREGNANCY_PROFILES ||--o{ WATER_LOGS : drinks
    PREGNANCY_PROFILES ||--o{ WEIGHT_LOGS : tracks
    PREGNANCY_PROFILES ||--o{ MOOD_LOGS : records
    PREGNANCY_PROFILES ||--o{ SYMPTOM_LOGS : records
    PREGNANCY_PROFILES ||--o{ APPOINTMENTS : schedules
    PREGNANCY_PROFILES ||--o{ CHECKLIST_ITEMS : plans
    PREGNANCY_PROFILES ||--o{ PREGNANCY_MEMORIES : preserves
    PREGNANCY_PROFILES ||--o{ KICK_COUNT_SESSIONS : tracks
    KICK_COUNT_SESSIONS ||--o{ KICK_COUNT_EVENTS : contains
```
