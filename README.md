# lingo.lab

Ứng dụng học tiếng Anh và tiếng Trung bằng PHP, MySQL, CSS và JavaScript. Có thể chạy trên XAMPP hoặc hosting PHP/MySQL như InfinityFree.

## Chạy ứng dụng

1. Bật Apache và MySQL trong XAMPP Control Panel.
2. Mở `http://localhost/project/Englishstudy/English-Study/`.
3. Tạo tài khoản từ trang đăng nhập.

Trang đăng ký mở trực tiếp tại `http://localhost/project/Englishstudy/English-Study/register.php` (hoặc bấm tab **Tạo tài khoản** ở trang đăng nhập).

## Tài khoản thử nghiệm

- Tên: `admin1`
- Email / đăng nhập: `admin1@example.test`
- Số điện thoại / đăng nhập: `0900000001`
- Mật khẩu: `Admin1Test!`

Trên XAMPP, tài khoản này có quyền quản trị để thử trang **Quản lý**.

Trên hosting, để cấp quyền quản trị cho tài khoản đã đăng ký, mở phpMyAdmin của hosting và chạy câu lệnh sau, thay email bằng email của tài khoản đó:

```sql
UPDATE users SET role = 'admin' WHERE email = 'email-cua-ban@example.com';
```

Trang **Quản lý** cho phép admin thêm, sửa, xóa từ tiếng Anh, từ tiếng Trung và cấu trúc câu. Xóa từ sẽ xóa cả tiến độ học gắn với từ đó.

Người đã đăng nhập có mục **Flashcards** để ôn tất cả từ đã đánh dấu hoặc chỉ những từ được đánh dấu trong ngày. Lật thẻ sẽ hiện nghĩa tiếng Việt và câu ví dụ theo ngôn ngữ đang học.

MySQL XAMPP trên máy này chạy cổng `3307` vì MySQL Server 8.0 riêng đang dùng cổng `3306`. Có thể đổi kết nối bằng các biến `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` trong `includes/config.local.php` (file này không được đưa lên Git).

## Triển khai lên InfinityFree

1. Tạo MySQL database trong control panel của InfinityFree. Lấy đúng database host, database name, username và password ở đó; thông tin này khác với MySQL XAMPP.
2. Sau lần deploy đầu, tạo `includes/config.local.php` trên hosting (qua FTP) dựa trên `includes/config.local.example.php`. Điền thông tin InfinityFree và đặt `DB_CREATE_DATABASE` thành `'0'`. Không commit hoặc chia sẻ file có mật khẩu thật.
3. Trong GitHub repository, vào **Settings → Secrets and variables → Actions → New repository secret** và tạo `FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`, `FTP_SERVER_DIR`. Dùng FTP hostname/username/password trong control panel; `FTP_SERVER_DIR` thường là `/htdocs/` nhưng hãy xác nhận thư mục đích bằng FTP.
4. Push commit lên nhánh `main`. Workflow `.github/workflows/deploy-infinityfree.yml` sẽ tải mã nguồn và các file CSV lên hosting bằng FTP. Có thể chạy thủ công từ tab **Actions**.
5. Mở website online. `database/schema.php` tự tạo bảng. Ở lần chạy đầu sau khi tách ngôn ngữ, `database/seed.php` nạp hai file từ vựng và chuyển tiến độ cũ; các lần chạy sau chỉ nạp lại danh mục nếu bảng tương ứng đang trống.

GitHub Actions tự deploy file code/CSV; nó không đồng bộ các hàng tài khoản hay tiến độ học. Hosting miễn phí không có SSH/PHP CLI, vì vậy `database/sync.php` chỉ dùng ở máy local. Migration tách bảng chạy tự động khi website được mở sau deploy. Tiến độ cũ được chuyển theo ngôn ngữ người dùng đang chọn, vì bảng cũ chưa lưu ngôn ngữ cho từng từ.

Tài khoản `admin1` của XAMPP không tự chuyển lên database mới. Sau khi deploy, hãy tạo tài khoản mới bằng trang đăng ký.

## Cấu trúc file

- `index.php`: điểm vào, ghép các thành phần.
- `includes/database.php`: mở kết nối MySQL và gọi phần khởi tạo.
- `database/schema.php`: tự tạo bảng người dùng, hai danh mục từ vựng, hai bảng tiến độ học và cấu trúc câu khi ứng dụng chạy.
- `database/seed.php`: nạp từ vựng vào hai bảng ngôn ngữ riêng và chuyển tiến độ cũ sang bảng tương ứng trong lần chạy đầu.
- `database/data/words_en.csv`, `database/data/words_zh.csv`, `database/data/structures.csv`: dữ liệu CSV UTF-8 tách theo bảng.
- `database/csv.php`: hàm đọc/ghi CSV.
- `database/sync.php`: công cụ đồng bộ database ↔ CSV, chỉ chạy bằng PHP CLI.
- `database/promote-admin.php`: cấp quyền quản trị cho tài khoản đã đăng ký trên XAMPP bằng PHP CLI.
- `includes/auth.php`: đăng nhập, đăng ký, đăng xuất, chọn ngôn ngữ, đánh dấu từ đã học.
- `includes/admin-actions.php`: xử lý thao tác quản trị có kiểm tra quyền và CSRF.
- `includes/queries.php`: truy vấn dữ liệu theo trang/chủ đề/tìm kiếm.
- `pages/login.php`, `pages/dashboard.php`, `pages/admin.php`, `pages/flashcards.php`, `pages/database-error.php`: giao diện từng trang.
- `assets/style.css`, `assets/app.js`: giao diện và tương tác trình duyệt.
- `database/setup.sql`: bản sao database đời trước để khôi phục dữ liệu; ứng dụng tự tạo và di trú sang các bảng ngôn ngữ mới khi được mở.

Đăng ký yêu cầu tên, email, số điện thoại và mật khẩu. Có thể đăng nhập bằng email hoặc số điện thoại. Mục **Tìm tài khoản** tra theo số đã đăng ký và chỉ hiển thị email đã che bớt. Vì chưa cấu hình SMS, đổi mật khẩu cần đăng nhập trước rồi nhập mật khẩu hiện tại ở mục **Tài khoản**.

## Database hiện tại

Database `lingua_young` có `words_en` và `words_zh` cho hai danh mục, cùng `learned_words_en` và `learned_words_zh` để lưu tiến độ độc lập. Các bảng `words` và `learned_words` cũ được giữ làm nguồn chuyển dữ liệu tự động, không còn được dùng để hiển thị hoặc ghi tiến độ mới. Mỗi danh mục hiện có 1.010 từ ở 22 chủ đề; có 4 cấu trúc câu.

## Đồng bộ CSV

Chạy trong thư mục dự án:

```powershell
C:\xampp\php\php.exe database\sync.php export
C:\xampp\php\php.exe database\sync.php import
C:\xampp\php\php.exe database\sync.php sync
```

`export` chép dữ liệu database ra CSV; `import` thêm/cập nhật dữ liệu CSV vào database; `sync` nhập CSV rồi xuất lại dữ liệu cuối cùng. Khi cùng một ID khác nội dung, CSV được ưu tiên. Dòng mới có thể để trống ID; sau đồng bộ, database cấp ID rồi `sync` ghi ID đó ngược về CSV. Dòng bị xóa khỏi CSV không tự xóa trong database. Hai danh mục từ và cấu trúc câu được đồng bộ; tài khoản/mật khẩu và tiến độ học vẫn nằm trong database.
