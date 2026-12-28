<!doctype html>
<html lang="vi"><meta charset="utf-8"><title>Lỗi kết nối database</title>
<body style="font:16px system-ui;background:#f5f3ff;color:#342558;padding:48px">
<h1>Chưa kết nối được MySQL</h1>
<p>Hãy bật Apache và MySQL trong XAMPP. Ứng dụng mặc định dùng cổng 3307, user <code>root</code> và mật khẩu trống.</p>
<small><?= htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') ?></small>
</body></html>