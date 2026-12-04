# PHẦN MỀM QUẢN LÝ CHỈ TIÊU KPI

## Chấm công theo mạng và vị trí

Sau khi upload mã nguồn mới, chạy `php artisan migrate --force` và `php artisan view:clear`.
Mở **Công việc → Quản lý chấm công** bằng tài khoản admin:

1. Khai báo IP hoặc CIDR được phép. Với host Internet, dùng IP Internet của Wi-Fi cơ quan, không dùng IP LAN của điện thoại. Hỗ trợ IPv4 và IPv6; chưa cấu hình mạng thì không được chấm.
2. Lưu ca sáng, chiều, tối hoặc thêm ca khác (tối đa 12 ca). Mỗi ca gồm khung giờ chấm vào, khung giờ chấm ra và số công. Khung giờ phải trong cùng ngày. Số lượt/ngày bằng số ca được phân công × 2.
3. Đồng bộ lịch theo tháng, chọn nhân sự và các thứ làm việc. Lịch sẽ hiện ngay ở **Chấm công cá nhân**. Không cần cron. Đổi ca cần lưu cấu hình rồi đồng bộ lại; dữ liệu đã chấm và ngày quá khứ được giữ nguyên.
4. Nhân sự mở trang bằng HTTPS, kết nối mạng hợp lệ, bật vị trí và cho phép trình duyệt truy cập, sau đó chấm vào/ra trong khung giờ. Hệ thống lưu giờ máy chủ, IP, tọa độ và độ chính xác thiết bị.

Tổng công tháng tính từ các ca có đủ cả hai lượt, cộng số công từng ca và giới hạn 1 công/ngày. Ca thiếu lượt không được tính công. Ví dụ sáng 0,5 + chiều 0,5 = 1 công. Admin chọn nhân sự và tháng để xem lịch, tổng công, IP và vị trí; người dùng chỉ xem/chấm lịch của mình.

Nếu host đi qua reverse proxy, khai báo đúng IP/CIDR của proxy trong `.env`, ví dụ `ATTENDANCE_TRUSTED_PROXIES=10.0.0.2`. Chỉ proxy được khai báo mới được cung cấp `X-Forwarded-For`; mặc định dùng IP kết nối trực tiếp. Sau khi sửa cấu hình, chạy `php artisan config:clear`. Không khai báo toàn bộ Internet là proxy tin cậy.

Trình duyệt không xác thực được tên Wi-Fi (SSID); kiểm tra mạng dựa trên IP máy chủ nhìn thấy. Vị trí do thiết bị cung cấp được lưu để đối chiếu, chưa có rào vị trí GPS hoặc xác minh chống giả vị trí. IP Internet động thay đổi cần được admin cập nhật lại. Không hỗ trợ ca qua nửa đêm trong phiên bản này.

## Công nghệ
- Laravel 12, PHP 8.2 trở lên
- MySQL 8 trở lên
- Blade + Bootstrap 5, không cần Node.js hoặc npm
- PhpSpreadsheet để nhập và xuất Excel

## Chức năng chính
- Đăng nhập, đăng xuất, ghi nhớ đăng nhập.
- Tài khoản Admin, Lãnh đạo, Giáo viên, Nhân viên.
- Khóa/mở, xóa mềm, khôi phục và đặt lại mật khẩu tài khoản.
- Quyền Xem, Thêm, Sửa, Xóa, Xuất file theo từng module.
- Admin cấp quyền riêng cho từng tài khoản; URL không có quyền trả lỗi 403.
- Quản lý nhân sự và cộng tác viên.
- Kế hoạch KPI theo Năm → Quý → Tháng.
- Giao chỉ tiêu bắt buộc hoặc không bắt buộc theo từng khóa học.
- Nhập chỉ tiêu bằng Excel theo tháng hoặc quý.
- Nhập kết quả bằng Excel theo tháng hoặc quý.
- Tính cộng dồn theo thành viên, khóa học, tháng, quý và năm.
- Khóa học B1 mặc định: đủ 2 lượt mới tính 1 KPI.
- Phần vượt chỉ được tính sau khi trừ chỉ tiêu bắt buộc.
- Tính thanh toán vượt KPI và thanh toán cộng tác viên.
- Báo cáo và xuất Excel theo tháng, quý, năm đang chọn.
- Nhật ký đăng nhập và thao tác quản trị.

## Cài đặt trên Windows/XAMPP

### Bước 1: Cài thư viện Laravel
Chạy:

```bat
CAI_DAT.bat
```

Hoặc chạy thủ công:

```bash
composer install
copy .env.example .env
php artisan key:generate
```

### Bước 2: Tạo database bằng migrations

Tạo database MySQL trống, cấu hình DB_* trong `.env`, sau đó chạy:

```bash
php artisan migrate
```

Không cần import SQL cho bản cài mới. Migrations không tạo tài khoản hay dữ liệu mẫu từ SQL.

Đặt `INITIAL_ADMIN_EMAIL`, `INITIAL_ADMIN_PASSWORD` (ít nhất 12 ký tự), `INITIAL_ADMIN_NAME` trong `.env`, rồi khởi tạo quản trị:

```bash
php artisan db:seed --class=ProductionBootstrapSeeder
```

Với database đã import SQL, migrations nền tảng bỏ qua bảng đã tồn tại. Giữ lịch sử migrations hiện có; không chạy `migrate:fresh`, `migrate:reset` hay rollback migrations nền tảng trên database cần giữ dữ liệu.

### Bước 3: Chạy phần mềm

```bat
CHAY_PHAN_MEM.bat
```

Mở trình duyệt:

```text
http://127.0.0.1:8000
```

## Tài khoản mặc định

```text
Email: admin@kpi.local
Mật khẩu: 12345678
```

Nên đổi mật khẩu ngay sau khi đăng nhập.

## Quy tắc B1
Khóa học `Chứng nhận B1` được cấu hình:

```text
conversion_quantity = 2
conversion_kpi = 1
conversion_mode = full_group
```

Kết quả:
- 1 lượt B1 = 0 KPI
- 2 lượt B1 = 1 KPI
- 3 lượt B1 = 1 KPI
- 4 lượt B1 = 2 KPI

Việc quy đổi được cộng dồn theo kỳ báo cáo được chọn.

## Quy tắc ưu tiên chỉ tiêu
- Báo cáo tháng: dùng chỉ tiêu tháng.
- Báo cáo quý: nếu có chỉ tiêu tháng trong quý thì cộng 3 tháng; nếu không có thì dùng chỉ tiêu quý.
- Báo cáo năm: cộng chỉ tiêu tháng hoặc quý; nếu không có thì dùng chỉ tiêu năm.

## PDF và phát hành lịch dạy trên server

Hai chức năng tải PDF và phát hành email cùng dùng Dompdf và font Times New Roman.
Máy Windows có thể dùng font hệ thống, nhưng khi upload lên Linux cần chuẩn bị font riêng:

1. Đặt hai tệp font Times New Roman `times.ttf`, `timesbd.ttf` vào `storage/app/fonts/times-new-roman/` trên server. Dùng các tệp font mà đơn vị có quyền sử dụng. Nếu đặt ở thư mục khác, cấu hình `TEACHING_SCHEDULE_FONT_DIR` trong `.env` (đường dẫn tuyệt đối hoặc tương đối từ thư mục dự án).
2. Cài dependency từ `composer.lock` bằng `composer install --no-dev --optimize-autoloader`. Đảm bảo PHP chạy website có các extension `dom`, `mbstring`, `fileinfo`.
3. Cấp quyền đọc font và quyền ghi `storage/`, `bootstrap/cache/` cho tài khoản PHP chạy website. Không upload cache font sinh trên máy Windows sang server.
4. Chạy tại thư mục dự án:

```sh
php artisan optimize:clear
php artisan teaching-schedules:check-pdf
```

Lệnh kiểm tra tạo PDF mẫu trong bộ nhớ, không gửi email và không đổi dữ liệu. Nếu báo thiếu font hoặc không ghi được cache, sửa theo thông báo rồi chạy lại. Nếu CLI kiểm tra thành công nhưng website vẫn lỗi, kiểm tra phiên bản PHP, extension và quyền thư mục của PHP-FPM/hosting vì chúng có thể khác PHP CLI.

Để phát hành email, cấu hình mailer gửi thật (ví dụ `MAIL_MAILER=smtp`) cùng thông tin SMTP và `MAIL_FROM_ADDRESS` hợp lệ, sau đó chạy `php artisan optimize:clear`. Mailer `log`/`array` không gửi email. Nếu vẫn lỗi, kiểm tra bản ghi mới nhất trong `storage/logs/laravel.log` (hoặc kênh log đã cấu hình); không bật `APP_DEBUG` trên website công khai.
