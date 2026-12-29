<?php
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Chỉ chạy file này bằng PHP CLI.\n");
}

$email = strtolower(trim($argv[1] ?? ''));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Dùng: php database/promote-admin.php email-da-dang-ky\n");
    exit(1);
}

require_once __DIR__ . '/../includes/database.php';
$pdo = db();
$update = $pdo->prepare("UPDATE users SET role = 'admin' WHERE email = ?");
$update->execute([$email]);
$check = $pdo->prepare('SELECT role FROM users WHERE email = ?');
$check->execute([$email]);
$role = $check->fetchColumn();
if ($role === false) {
    fwrite(STDERR, "Không tìm thấy tài khoản có email đó.\n");
    exit(1);
}

echo "Đã cấp quyền quản trị cho $email.\n";
