<?php
$logged = isset($_SESSION['uid']);
$view = $_GET['view'] ?? 'home';
if (!$logged && $view === 'account') $view = 'home';
$query = trim($_GET['q'] ?? '');
$topic = trim($_GET['topic'] ?? '');
$pageSize = 30;
$page = max(1, (int)($_GET['page'] ?? 1));
$totalPages = 1;
$totalWords = 0;
$lang = ($_SESSION['guest_lang'] ?? 'en') === 'zh' ? 'zh' : 'en';
$learned = 0;

if ($logged) {
    $userQuery = $pdo->prepare('SELECT learn_lang FROM users WHERE id = ?');
    $userQuery->execute([$_SESSION['uid']]);
    $lang = $userQuery->fetchColumn() ?: 'en';

    $learnedQuery = $pdo->prepare('SELECT COUNT(*) FROM learned_words WHERE user_id = ?');
    $learnedQuery->execute([$_SESSION['uid']]);
    $learned = (int)$learnedQuery->fetchColumn();
}

$topics = $pdo->query('SELECT DISTINCT topic FROM words ORDER BY topic')->fetchAll(PDO::FETCH_COLUMN);
$catalogCount = (int)$pdo->query('SELECT COUNT(*) FROM words')->fetchColumn();
$words = [];

if ($logged) {
    $sql = 'SELECT w.*, (lw.word_id IS NOT NULL) AS learned FROM words w LEFT JOIN learned_words lw ON lw.word_id = w.id AND lw.user_id = ?';
    $args = [$_SESSION['uid']];
    if ($view === 'learned') $sql .= ' WHERE lw.word_id IS NOT NULL';
    else $sql .= ' WHERE 1 = 1';

    if ($topic !== '') {
        $sql .= ' AND w.topic = ?';
        $args[] = $topic;
    }
    if ($query !== '') {
        $sql .= ' AND (w.english LIKE ? OR w.vietnamese LIKE ? OR w.chinese LIKE ? OR w.pinyin LIKE ?)';
        $pattern = "%$query%";
        array_push($args, $pattern, $pattern, $pattern, $pattern);
    }

    $countSql = 'SELECT COUNT(*) ' . substr($sql, strpos($sql, ' FROM ') + 1);
    $countQuery = $pdo->prepare($countSql);
    $countQuery->execute($args);
    $totalWords = (int)$countQuery->fetchColumn();
    $totalPages = max(1, (int)ceil($totalWords / $pageSize));
    $page = min($page, $totalPages);

    $offset = ($page - 1) * $pageSize;
    $sql .= ' ORDER BY w.id LIMIT ' . $pageSize . ' OFFSET ' . $offset;
    $wordQuery = $pdo->prepare($sql);
    $wordQuery->execute($args);
    $words = $wordQuery->fetchAll();
} else {
    $sql = 'SELECT w.*, 0 AS learned FROM words w WHERE 1 = 1';
    $args = [];
    if ($view === 'learned') $sql .= ' AND 1 = 0';
    if ($topic !== '') {
        $sql .= ' AND w.topic = ?';
        $args[] = $topic;
    }
    if ($query !== '') {
        $sql .= ' AND (w.english LIKE ? OR w.vietnamese LIKE ? OR w.chinese LIKE ? OR w.pinyin LIKE ?)';
        $pattern = "%$query%";
        array_push($args, $pattern, $pattern, $pattern, $pattern);
    }
    $countQuery = $pdo->prepare('SELECT COUNT(*) ' . substr($sql, strpos($sql, ' FROM ') + 1));
    $countQuery->execute($args);
    $totalWords = (int)$countQuery->fetchColumn();
    $totalPages = max(1, (int)ceil($totalWords / $pageSize));
    $page = min($page, $totalPages);
    $offset = ($page - 1) * $pageSize;
    $sql .= ' ORDER BY w.id LIMIT ' . $pageSize . ' OFFSET ' . $offset;
    $wordQuery = $pdo->prepare($sql);
    $wordQuery->execute($args);
    $words = $wordQuery->fetchAll();
}

$structures = $pdo->query('SELECT * FROM structures ORDER BY id')->fetchAll();
?>
