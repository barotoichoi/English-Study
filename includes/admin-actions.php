<?php
$_SESSION['admin_csrf'] ??= bin2hex(random_bytes(32));
$adminCsrfToken = $_SESSION['admin_csrf'];

function adminActionIsAuthorized(PDO $pdo): bool
{
    if (!isset($_SESSION['uid'])) return false;
    $query = $pdo->prepare("SELECT role FROM users WHERE id = ?");
    $query->execute([$_SESSION['uid']]);
    return $query->fetchColumn() === 'admin';
}

function adminActionText(string $field, int $maxLength): string
{
    $value = trim((string)($_POST[$field] ?? ''));
    if ($value === '' || mb_strlen($value, 'UTF-8') > $maxLength) {
        throw new InvalidArgumentException('Hãy điền đủ nội dung và giữ đúng độ dài cho phép.');
    }
    return $value;
}

function adminActionOptionalText(string $field, int $maxLength = 1200): ?string
{
    $rawValue = $_POST[$field] ?? '';
    if (!is_string($rawValue)) throw new InvalidArgumentException('Nội dung chi tiết không hợp lệ.');
    $value = trim($rawValue);
    if (mb_strlen($value, 'UTF-8') > $maxLength) {
        throw new InvalidArgumentException('Nội dung chi tiết quá dài.');
    }
    return $value === '' ? null : $value;
}

function adminActionRedirect(string $section, string $catalog = 'en', bool $saved = false): void
{
    $_SESSION['admin_notice'] = $saved ? 'Đã lưu thay đổi.' : 'Đã xóa mục đã chọn.';
    $params = ['view' => 'admin', 'section' => $section];
    if ($section === 'words') $params['catalog'] = $catalog;
    header('Location: index.php?' . http_build_query($params));
    exit;
}

$adminAction = $_POST['action'] ?? '';
$adminActions = ['admin_save_word', 'admin_delete_word', 'admin_save_structure', 'admin_delete_structure'];
if (in_array($adminAction, $adminActions, true)) {
    if (!adminActionIsAuthorized($pdo)) {
        http_response_code(403);
        exit('Bạn không có quyền quản lý nội dung.');
    }
    $submittedToken = (string)($_POST['csrf_token'] ?? '');
    if (!hash_equals($adminCsrfToken, $submittedToken)) {
        http_response_code(400);
        exit('Phiên thao tác đã hết hạn. Hãy tải lại trang quản lý.');
    }

    try {
        if ($adminAction === 'admin_save_word') {
            $catalog = ($_POST['catalog'] ?? 'en') === 'zh' ? 'zh' : 'en';
            $wordId = max(0, (int)($_POST['word_id'] ?? 0));
            if ($catalog === 'en') {
                $table = 'words_en';
                $values = [
                    adminActionText('english', 120),
                    adminActionText('vietnamese', 180),
                    adminActionText('topic', 80),
                    adminActionText('example_en', 255),
                    adminActionText('example_vi', 255),
                    adminActionOptionalText('usage_note'),
                    adminActionOptionalText('synonyms'),
                    adminActionOptionalText('antonyms'),
                    adminActionOptionalText('word_forms'),
                    adminActionOptionalText('common_phrases'),
                ];
                $columns = 'english=?, vietnamese=?, topic=?, example_en=?, example_vi=?, usage_note=?, synonyms=?, antonyms=?, word_forms=?, common_phrases=?';
            } else {
                $table = 'words_zh';
                $values = [
                    adminActionText('chinese', 120),
                    adminActionText('pinyin', 140),
                    adminActionText('vietnamese', 180),
                    adminActionText('topic', 80),
                    adminActionText('example_zh', 255),
                    adminActionOptionalText('usage_note'),
                    adminActionOptionalText('synonyms'),
                    adminActionOptionalText('antonyms'),
                    adminActionOptionalText('word_forms'),
                    adminActionOptionalText('common_phrases'),
                ];
                $columns = 'chinese=?, pinyin=?, vietnamese=?, topic=?, example_zh=?, usage_note=?, synonyms=?, antonyms=?, word_forms=?, common_phrases=?';
            }

            if ($wordId > 0) {
                $values[] = $wordId;
                $statement = $pdo->prepare("UPDATE $table SET $columns WHERE id = ?");
                $statement->execute($values);
            } else {
                $fields = $catalog === 'zh'
                    ? 'chinese, pinyin, vietnamese, topic, example_zh, usage_note, synonyms, antonyms, word_forms, common_phrases'
                    : 'english, vietnamese, topic, example_en, example_vi, usage_note, synonyms, antonyms, word_forms, common_phrases';
                $marks = implode(',', array_fill(0, count($values), '?'));
                $statement = $pdo->prepare("INSERT INTO $table ($fields) VALUES ($marks)");
                $statement->execute($values);
            }
            adminActionRedirect('words', $catalog, true);
        }

        if ($adminAction === 'admin_delete_word') {
            $catalog = ($_POST['catalog'] ?? 'en') === 'zh' ? 'zh' : 'en';
            $table = $catalog === 'zh' ? 'words_zh' : 'words_en';
            $delete = $pdo->prepare("DELETE FROM $table WHERE id = ?");
            $delete->execute([max(0, (int)($_POST['word_id'] ?? 0))]);
            adminActionRedirect('words', $catalog);
        }

        if ($adminAction === 'admin_save_structure') {
            $structureId = max(0, (int)($_POST['structure_id'] ?? 0));
            $values = [
                adminActionText('title', 140),
                adminActionText('pattern', 180),
                adminActionText('meaning', 180),
                adminActionText('example', 255),
                adminActionText('topic', 80),
            ];
            if ($structureId > 0) {
                $values[] = $structureId;
                $statement = $pdo->prepare('UPDATE structures SET title=?, pattern=?, meaning=?, example=?, topic=? WHERE id=?');
            } else {
                $statement = $pdo->prepare('INSERT INTO structures (title, pattern, meaning, example, topic) VALUES (?,?,?,?,?)');
            }
            $statement->execute($values);
            adminActionRedirect('structures', 'en', true);
        }

        $delete = $pdo->prepare('DELETE FROM structures WHERE id = ?');
        $delete->execute([max(0, (int)($_POST['structure_id'] ?? 0))]);
        adminActionRedirect('structures');
    } catch (Throwable $error) {
        $_SESSION['admin_notice'] = $error instanceof InvalidArgumentException
            ? $error->getMessage()
            : 'Không lưu được thay đổi. Hãy kiểm tra dữ liệu rồi thử lại.';
        $section = strpos($adminAction, 'structure') !== false ? 'structures' : 'words';
        $catalog = ($_POST['catalog'] ?? 'en') === 'zh' ? 'zh' : 'en';
        header('Location: index.php?' . http_build_query(['view' => 'admin', 'section' => $section, 'catalog' => $catalog]));
        exit;
    }
}
?>
