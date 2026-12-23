# QLCV – Website quản lý công việc

Ứng dụng quản lý công việc và dự án chạy bằng HTML/CSS/JavaScript thuần, PHP 8.1+ (MVC đơn giản, PDO) và MySQL/MariaDB. Không cần Composer, npm hay bước build.

## 1. Tính năng

- Đăng ký, đăng nhập, đăng xuất, quên/đặt lại mật khẩu, hồ sơ, đổi mật khẩu.
- Vai trò: **Quản trị viên**, **Nhân viên hỗ trợ**, **Người dùng**.
- Công việc: thêm/sửa/xóa, trạng thái, ưu tiên, hạn, danh mục, người thực hiện, checklist, bình luận; xem dạng danh sách hoặc bảng Kanban; tìm kiếm, lọc, sắp xếp, phân trang.
- Dự án và thành viên.
- Dashboard theo vai trò với số liệu lấy từ CSDL và biểu đồ (SVG tự viết).
- Chat: nhắn tin trực tiếp, yêu cầu hỗ trợ, tệp đính kèm, đã xem, thu hồi, lưu trữ, tìm kiếm, âm thanh và thông báo.
- Thông báo trong ứng dụng, nhật ký hoạt động, quản lý người dùng và danh mục.
- Ba ngôn ngữ: Tiếng Việt, English, 日本語. Giao diện sáng/tối, dùng được trên điện thoại.

## 2. Yêu cầu

- XAMPP (Apache + PHP 8.1 trở lên).
- MySQL 8 trở lên, hoặc MariaDB 10.4 trở lên (bản đi kèm XAMPP).
- Extension PHP: `pdo_mysql`, `mbstring`, `fileinfo` (thêm `openssl` nếu gửi email qua SMTP).
- Apache bật `mod_rewrite` và cho phép `.htaccess` (`AllowOverride All`). XAMPP đã bật sẵn.

## 3. Cài đặt trên XAMPP

1. Chép thư mục dự án vào `C:\xampp\htdocs\QLCV`.
2. Mở **XAMPP Control Panel**, Start **Apache** và **MySQL**.
3. Nhập cơ sở dữ liệu: mở `http://localhost/phpmyadmin` → **Import** → chọn `database/database.sql` → **Go**.
   File này tự tạo CSDL `qlcv`.
   > Lưu ý: import lại sẽ **xóa toàn bộ bảng cũ** của QLCV rồi tạo lại.
4. Tạo file cấu hình: sao chép `.env.example` thành `.env`, rồi điền `DB_PASS` nếu tài khoản `root` của bạn có mật khẩu.

   ```powershell
   Copy-Item C:\xampp\htdocs\QLCV\.env.example C:\xampp\htdocs\QLCV\.env
   ```

5. Mở `http://localhost/QLCV`.

### Nếu XAMPP dùng cổng khác 3306

Xem cột **Port(s)** cạnh MySQL trong XAMPP Control Panel. Nếu là số khác (ví dụ `3307`), đặt `DB_PORT` trong `.env` đúng số đó. Tài khoản `root` của XAMPP mặc định không có mật khẩu nên để trống `DB_PASS`.

### Nếu máy đã có MySQL riêng chạy ở cổng 3306

Khi đó MySQL của XAMPP không khởi động được, và phpMyAdmin mặc định (đăng nhập `root` không mật khẩu) sẽ báo lỗi. Không cần tắt MySQL đó, chỉ cần dùng nó:

1. Nhập cơ sở dữ liệu bằng chương trình `mysql.exe` của nó (đổi số phiên bản trong đường dẫn cho đúng), nhập mật khẩu khi được hỏi:

   ```powershell
   & "C:\Program Files\MySQL\MySQL Server 26.10\bin\mysql.exe" -u root -p --default-character-set=utf8mb4 -e "source C:/xampp/htdocs/QLCV/database/database.sql"
   ```

2. Điền `DB_USER` và `DB_PASS` tương ứng trong `.env`.

## 4. Tài khoản dùng thử (dữ liệu mẫu)

Mật khẩu của **mọi** tài khoản mẫu: `Admin@123`

| Tên đăng nhập | Vai trò |
|---|---|
| `admin` | Quản trị viên |
| `support` | Nhân viên hỗ trợ |
| `an.nguyen`, `binh.tran`, `chi.le` | Người dùng |

Các tài khoản này chỉ để dùng thử. **Trước khi đưa lên mạng phải đổi mật khẩu hoặc xóa.**

## 5. Tạo quản trị viên riêng

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\QLCV\tools\create_admin.php
```

Chương trình sẽ hỏi tên đăng nhập, email, họ tên và mật khẩu (mật khẩu hiện trên màn hình khi gõ). Nếu tên đăng nhập hoặc email đã tồn tại, tài khoản đó được nâng thành quản trị viên và đặt lại mật khẩu.

## 6. Cấu hình `.env`

| Biến | Ý nghĩa |
|---|---|
| `APP_ENV` | `local`: hiện liên kết đặt lại mật khẩu và khung tài khoản mẫu trên trang. `production`: ẩn. |
| `APP_DEBUG` | `true` hiện chi tiết lỗi. Khi chạy thật phải để `false`. |
| `APP_URL` | Để trống để tự nhận đường dẫn. |
| `DB_*` | Máy chủ, cổng, tên CSDL, tài khoản, mật khẩu. |
| `MAIL_*` | SMTP (tùy chọn). Nếu để trống `MAIL_HOST`, nội dung email được ghi vào `storage/logs/mail.log`. |

## 7. Trước khi chạy thật

- [ ] `APP_ENV=production`, `APP_DEBUG=false`.
- [ ] Đặt mật khẩu cho MySQL và dùng tài khoản CSDL riêng, không dùng `root`.
- [ ] Xóa hoặc đổi mật khẩu các tài khoản mẫu.
- [ ] Dùng HTTPS (cookie phiên tự bật cờ `Secure` khi truy cập qua HTTPS).
- [ ] Kiểm tra `http://ten-mien/QLCV/.env` trả về **403**.
- [ ] Cho phép PHP ghi vào `storage/logs` và `storage/uploads`.

## 8. Tùy chỉnh giới hạn

Trong `config/app.php`: số lần đăng nhập sai (5 lần trong 15 phút), thời hạn liên kết đặt lại mật khẩu (60 phút), số mục mỗi trang, chu kỳ cập nhật chat, số tệp và dung lượng đính kèm (3 tệp, 5 MB), các đuôi tệp được phép.

Nếu tăng dung lượng đính kèm, hãy tăng cả `upload_max_filesize` và `post_max_size` trong `C:\xampp\php\php.ini`.

## 9. Cấu trúc thư mục

```
index.php        Front controller (mọi request động)
.htaccess        Điều hướng và chặn truy cập thư mục nội bộ
app/             Core, Controllers, Models, Services, Middleware, Helpers
config/          Cấu hình
database/        database.sql
languages/       vi.php, en.php, ja.php
public/          CSS, JavaScript, ảnh
resources/views/ Giao diện
routes/web.php   Khai báo đường dẫn
storage/         Log và tệp đính kèm (không truy cập trực tiếp được)
tools/           create_admin.php, check_i18n.php
```

## 10. Đa ngôn ngữ

Khi thêm chuỗi mới, khai báo khóa ở cả ba file trong `languages/`, rồi kiểm tra:

```powershell
C:\xampp\php\php.exe C:\xampp\htdocs\QLCV\tools\check_i18n.php
```

## 11. Xử lý sự cố

| Hiện tượng | Cách xử lý |
|---|---|
| Trang con báo "Not Found" của Apache | Bật `mod_rewrite` và `AllowOverride All` trong `httpd.conf`, khởi động lại Apache. |
| Lỗi 500 ngay khi mở | Xem `storage/logs/php-error.log`; kiểm tra `.env` và MySQL đã chạy. |
| "Access denied for user" | Sai `DB_USER` / `DB_PASS` trong `.env`. |
| Không nhận email đặt lại mật khẩu | Chưa cấu hình SMTP: xem `storage/logs/mail.log`. |
| Tải tệp lên bị lỗi | Kiểm tra quyền ghi `storage/uploads` và giới hạn trong `php.ini`. |

## 12. Giới hạn hiện tại

- Chat cập nhật bằng **AJAX polling** (vài giây một lần), không phải WebSocket.
- Chat yêu cầu đăng nhập; chưa có chat cho khách vãng lai.
- Không xóa cứng người dùng, chỉ khóa tài khoản.
- Công việc chưa có tệp đính kèm (chỉ chat có).
- Thông báo trên màn hình chỉ hoạt động khi còn mở trang (không có Web Push).
