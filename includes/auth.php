<?php
function normalizePhone(string $phone): string
{
    return preg_replace('/[^0-9+]/', '', trim($phone)) ?? '';
}

function maskEmail(string $email): string
{
    [$local, $domain] = array_pad(explode('@', $email, 2), 2, '');
    if ($domain === '') return '***';
    return substr($local, 0, 1) . str_repeat('*', max(2, strlen($local) - 1)) . '@' . $domain;
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}

$requestedAuthTab = $_GET['auth'] ?? '';
$authTab = isset($_GET['recover']) || $requestedAuthTab === 'recovery' ? 'recovery' : ($requestedAuthTab === 'register' ? 'register' : 'login');
$recoveryNotice = '';
$recoveryPhone = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'register' || $action === 'login') {
        $authTab = $action;
        $password = $_POST['password'] ?? '';

        if ($action === 'register') {
            $name = trim($_POST['name'] ?? '');
            $email = strtolower(trim($_POST['email'] ?? ''));
            $phone = normalizePhone($_POST['phone'] ?? '');
            if ($name === '') {
                $error = 'Bạn hãy nhập tên muốn dùng.';
            } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Email chưa đúng định dạng.';
            } elseif (!preg_match('/^\+?[0-9]{8,15}$/', $phone)) {
                $error = 'Số điện thoại cần có 8–15 chữ số, có thể bắt đầu bằng dấu +.';
            } elseif (strlen($password) < 6) {
                $error = 'Mật khẩu cần ít nhất 6 ký tự.';
            } else {
                try {
                    $insert = $pdo->prepare('INSERT INTO users(name,email,phone,password) VALUES(?,?,?,?)');
                    $insert->execute([$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT)]);
                    $_SESSION['uid'] = (int)$pdo->lastInsertId();
                    $_SESSION['name'] = $name;
                    header('Location: index.php');
                    exit;
                } catch (PDOException $e) {
                    $error = 'Email hoặc số điện thoại này đã được đăng ký.';
                }
            }
        } else {
            $identity = trim($_POST['identity'] ?? '');
            if (filter_var($identity, FILTER_VALIDATE_EMAIL)) {
                $find = $pdo->prepare('SELECT * FROM users WHERE email = ?');
                $find->execute([strtolower($identity)]);
            } else {
                $find = $pdo->prepare('SELECT * FROM users WHERE phone = ?');
                $find->execute([normalizePhone($identity)]);
            }
            $user = $find->fetch();
            if ($user && password_verify($password, $user['password'])) {
                $_SESSION['uid'] = (int)$user['id'];
                $_SESSION['name'] = $user['name'];
                header('Location: index.php');
                exit;
            }
            $error = 'Thông tin đăng nhập hoặc mật khẩu chưa chính xác.';
        }
    } elseif ($action === 'find_account') {
        $authTab = 'recovery';
        $recoveryPhone = normalizePhone($_POST['phone'] ?? '');
        if (!preg_match('/^\+?[0-9]{8,15}$/', $recoveryPhone)) {
            $error = 'Hãy nhập số điện thoại hợp lệ đã đăng ký.';
        } else {
            $find = $pdo->prepare('SELECT email FROM users WHERE phone = ?');
            $find->execute([$recoveryPhone]);
            $email = $find->fetchColumn();
            $recoveryNotice = $email
                ? 'Đã tìm thấy tài khoản: ' . maskEmail((string)$email) . '. Bạn có thể đăng nhập bằng email hoặc số điện thoại.'
                : 'Không tìm thấy tài khoản khớp với số điện thoại này.';
        }
    } elseif ($action === 'change_password' && isset($_SESSION['uid'])) {
        $currentPassword = $_POST['current_password'] ?? '';
        $newPassword = $_POST['new_password'] ?? '';
        $confirmPassword = $_POST['confirm_password'] ?? '';
        $find = $pdo->prepare('SELECT password FROM users WHERE id = ?');
        $find->execute([$_SESSION['uid']]);
        $hash = $find->fetchColumn();
        if (!$hash || !password_verify($currentPassword, (string)$hash)) {
            $error = 'Mật khẩu hiện tại chưa chính xác.';
        } elseif (strlen($newPassword) < 6) {
            $error = 'Mật khẩu mới cần ít nhất 6 ký tự.';
        } elseif ($newPassword !== $confirmPassword) {
            $error = 'Hai lần nhập mật khẩu mới chưa khớp.';
        } else {
            $update = $pdo->prepare('UPDATE users SET password = ? WHERE id = ?');
            $update->execute([password_hash($newPassword, PASSWORD_DEFAULT), $_SESSION['uid']]);
            header('Location: index.php?view=account&password=updated');
            exit;
        }
    } elseif ($action === 'language') {
        $lang = ($_POST['lang'] ?? 'en') === 'zh' ? 'zh' : 'en';
        if (isset($_SESSION['uid'])) {
            $update = $pdo->prepare('UPDATE users SET learn_lang = ? WHERE id = ?');
            $update->execute([$lang, $_SESSION['uid']]);
        } else {
            $_SESSION['guest_lang'] = $lang;
        }
        header('Location: index.php');
        exit;
    } elseif (isset($_SESSION['uid']) && $action === 'learn') {
        $languageQuery = $pdo->prepare('SELECT learn_lang FROM users WHERE id = ?');
        $languageQuery->execute([$_SESSION['uid']]);
        $learnedTable = $languageQuery->fetchColumn() === 'zh' ? 'learned_words_zh' : 'learned_words_en';
        $insert = $pdo->prepare("INSERT IGNORE INTO $learnedTable(user_id,word_id) VALUES(?,?)");
        $insert->execute([$_SESSION['uid'], (int)($_POST['word_id'] ?? 0)]);
        $returnView = $_POST['return_view'] ?? 'new';
        if (!in_array($returnView, ['home', 'new', 'topics'], true)) $returnView = 'new';
        $returnParams = ['view' => $returnView];
        foreach (['q' => 'return_q', 'topic' => 'return_topic'] as $key => $field) {
            $value = trim((string)($_POST[$field] ?? ''));
            if ($value !== '') $returnParams[$key] = $value;
        }
        $returnPage = max(1, (int)($_POST['return_page'] ?? 1));
        if ($returnPage > 1) $returnParams['page'] = $returnPage;
        header('Location: index.php?' . http_build_query($returnParams));
        exit;
    }
}
?>
