<?php
$adminSection = ($_GET['section'] ?? 'words') === 'structures' ? 'structures' : 'words';
$adminCatalog = ($_GET['catalog'] ?? 'en') === 'zh' ? 'zh' : 'en';
$adminSearch = trim((string)($_GET['q'] ?? ''));
$adminEditId = max(0, (int)($_GET['edit'] ?? 0));
$adminNotice = (string)($_SESSION['admin_notice'] ?? '');
unset($_SESSION['admin_notice']);
$adminEsc = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$adminCounts = [
    'en' => (int)$pdo->query('SELECT COUNT(*) FROM words_en')->fetchColumn(),
    'zh' => (int)$pdo->query('SELECT COUNT(*) FROM words_zh')->fetchColumn(),
    'structures' => (int)$pdo->query('SELECT COUNT(*) FROM structures')->fetchColumn(),
];
$adminEditing = null;
$adminRows = [];

if ($adminSection === 'words') {
    $adminTable = $adminCatalog === 'zh' ? 'words_zh' : 'words_en';
    if ($adminEditId > 0) {
        $editQuery = $pdo->prepare("SELECT * FROM $adminTable WHERE id = ?");
        $editQuery->execute([$adminEditId]);
        $adminEditing = $editQuery->fetch() ?: null;
    }
    $searchColumns = $adminCatalog === 'zh' ? ['chinese', 'pinyin', 'vietnamese', 'topic'] : ['english', 'vietnamese', 'topic'];
    if ($adminSearch !== '') {
        $where = implode(' OR ', array_map(static fn($column) => "$column LIKE ?", $searchColumns));
        $searchQuery = $pdo->prepare("SELECT * FROM $adminTable WHERE $where ORDER BY id DESC LIMIT 80");
        $pattern = '%' . $adminSearch . '%';
        $searchQuery->execute(array_fill(0, count($searchColumns), $pattern));
        $adminRows = $searchQuery->fetchAll();
    } else {
        $adminRows = $pdo->query("SELECT * FROM $adminTable ORDER BY id DESC LIMIT 80")->fetchAll();
    }
} else {
    if ($adminEditId > 0) {
        $editQuery = $pdo->prepare('SELECT * FROM structures WHERE id = ?');
        $editQuery->execute([$adminEditId]);
        $adminEditing = $editQuery->fetch() ?: null;
    }
    if ($adminSearch !== '') {
        $searchQuery = $pdo->prepare('SELECT * FROM structures WHERE title LIKE ? OR pattern LIKE ? OR meaning LIKE ? OR topic LIKE ? ORDER BY id DESC');
        $pattern = '%' . $adminSearch . '%';
        $searchQuery->execute([$pattern, $pattern, $pattern, $pattern]);
        $adminRows = $searchQuery->fetchAll();
    } else {
        $adminRows = $pdo->query('SELECT * FROM structures ORDER BY id DESC')->fetchAll();
    }
}
?>
<section class="admin-heading">
    <div><span class="eyebrow violet">ADMIN CONSOLE</span><h1>Quản lý nội dung <span>✧</span></h1><p class="muted">Quản lý từ vựng và cấu trúc câu trong thư viện học.</p></div>
    <span class="admin-badge">Quản trị viên</span>
</section>
<?php if ($adminNotice !== ''): ?><div class="success-message admin-notice"><?= $adminEsc($adminNotice) ?></div><?php endif; ?>
<section class="admin-summary">
    <article><small>TỪ TIẾNG ANH</small><b><?= number_format($adminCounts['en']) ?></b></article>
    <article><small>TỪ TIẾNG TRUNG</small><b><?= number_format($adminCounts['zh']) ?></b></article>
    <article><small>CẤU TRÚC CÂU</small><b><?= number_format($adminCounts['structures']) ?></b></article>
</section>
<nav class="admin-tabs" aria-label="Danh mục quản lý">
    <a class="<?= $adminSection === 'words' && $adminCatalog === 'en' ? 'active' : '' ?>" href="?view=admin&section=words&catalog=en">English</a>
    <a class="<?= $adminSection === 'words' && $adminCatalog === 'zh' ? 'active' : '' ?>" href="?view=admin&section=words&catalog=zh">中文</a>
    <a class="<?= $adminSection === 'structures' ? 'active' : '' ?>" href="?view=admin&section=structures">Cấu trúc câu</a>
</nav>
<div class="admin-workspace">
    <section class="admin-panel">
        <div class="admin-panel-heading"><div><span class="eyebrow violet"><?= $adminSection === 'structures' ? 'SENTENCE PATTERNS' : ($adminCatalog === 'zh' ? 'CHINESE VOCABULARY' : 'ENGLISH VOCABULARY') ?></span><h2><?= $adminEditing ? 'Chỉnh sửa nội dung' : ($adminSection === 'structures' ? 'Thêm cấu trúc câu' : 'Thêm từ mới') ?></h2></div><?php if ($adminEditing): ?><a class="admin-cancel" href="?view=admin&section=<?= $adminSection ?>&catalog=<?= $adminCatalog ?>">Hủy sửa</a><?php endif; ?></div>
        <?php if ($adminSection === 'words' && $adminCatalog === 'en'): ?>
            <form class="admin-form" method="post"><input type="hidden" name="action" value="admin_save_word"><input type="hidden" name="csrf_token" value="<?= $adminEsc($adminCsrfToken) ?>"><input type="hidden" name="catalog" value="en"><input type="hidden" name="word_id" value="<?= (int)($adminEditing['id'] ?? 0) ?>">
                <label>Từ tiếng Anh<input name="english" maxlength="120" value="<?= $adminEsc($adminEditing['english'] ?? '') ?>" required></label>
                <label>Nghĩa tiếng Việt<input name="vietnamese" maxlength="180" value="<?= $adminEsc($adminEditing['vietnamese'] ?? '') ?>" required></label>
                <label>Chủ đề<input name="topic" maxlength="80" value="<?= $adminEsc($adminEditing['topic'] ?? '') ?>" required></label>
                <label>Ví dụ tiếng Anh<input name="example_en" maxlength="255" value="<?= $adminEsc($adminEditing['example_en'] ?? '') ?>" required></label>
                <label>Nghĩa ví dụ<input name="example_vi" maxlength="255" value="<?= $adminEsc($adminEditing['example_vi'] ?? '') ?>" required></label>
                <label>Cách dùng<textarea name="usage_note" rows="3" maxlength="1200"><?= $adminEsc($adminEditing['usage_note'] ?? '') ?></textarea></label>
                <label>Từ đồng nghĩa<textarea name="synonyms" rows="2" maxlength="1200" placeholder="Phân cách bằng dấu phẩy"><?= $adminEsc($adminEditing['synonyms'] ?? '') ?></textarea></label>
                <label>Từ trái nghĩa<textarea name="antonyms" rows="2" maxlength="1200" placeholder="Phân cách bằng dấu phẩy"><?= $adminEsc($adminEditing['antonyms'] ?? '') ?></textarea></label>
                <label>Từ loại và dạng liên quan<textarea name="word_forms" rows="3" maxlength="1200" placeholder="Ví dụ: noun / adjective / adverb"><?= $adminEsc($adminEditing['word_forms'] ?? '') ?></textarea></label>
                <label>Cụm từ thường dùng<textarea name="common_phrases" rows="3" maxlength="1200" placeholder="Ghi các cụm thường đi cùng từ này"><?= $adminEsc($adminEditing['common_phrases'] ?? '') ?></textarea></label>
                <button class="button primary"><?= $adminEditing ? 'Lưu từ đã sửa' : 'Thêm từ tiếng Anh' ?> ↗</button>
            </form>
        <?php elseif ($adminSection === 'words'): ?>
            <form class="admin-form" method="post"><input type="hidden" name="action" value="admin_save_word"><input type="hidden" name="csrf_token" value="<?= $adminEsc($adminCsrfToken) ?>"><input type="hidden" name="catalog" value="zh"><input type="hidden" name="word_id" value="<?= (int)($adminEditing['id'] ?? 0) ?>">
                <label>Chữ Hán<input name="chinese" maxlength="120" value="<?= $adminEsc($adminEditing['chinese'] ?? '') ?>" required></label>
                <label>Pinyin<input name="pinyin" maxlength="140" value="<?= $adminEsc($adminEditing['pinyin'] ?? '') ?>" required></label>
                <label>Nghĩa tiếng Việt<input name="vietnamese" maxlength="180" value="<?= $adminEsc($adminEditing['vietnamese'] ?? '') ?>" required></label>
                <label>Chủ đề<input name="topic" maxlength="80" value="<?= $adminEsc($adminEditing['topic'] ?? '') ?>" required></label>
                <label>Ví dụ tiếng Trung<input name="example_zh" maxlength="255" value="<?= $adminEsc($adminEditing['example_zh'] ?? '') ?>" required></label>
                <label>Cách dùng<textarea name="usage_note" rows="3" maxlength="1200"><?= $adminEsc($adminEditing['usage_note'] ?? '') ?></textarea></label>
                <label>Từ đồng nghĩa<textarea name="synonyms" rows="2" maxlength="1200" placeholder="Phân cách bằng dấu phẩy"><?= $adminEsc($adminEditing['synonyms'] ?? '') ?></textarea></label>
                <label>Từ trái nghĩa<textarea name="antonyms" rows="2" maxlength="1200" placeholder="Phân cách bằng dấu phẩy"><?= $adminEsc($adminEditing['antonyms'] ?? '') ?></textarea></label>
                <label>Từ loại và dạng liên quan<textarea name="word_forms" rows="3" maxlength="1200" placeholder="Ví dụ: noun / adjective / adverb"><?= $adminEsc($adminEditing['word_forms'] ?? '') ?></textarea></label>
                <label>Cụm từ thường dùng<textarea name="common_phrases" rows="3" maxlength="1200" placeholder="Ghi các cụm thường đi cùng từ này"><?= $adminEsc($adminEditing['common_phrases'] ?? '') ?></textarea></label>
                <button class="button primary"><?= $adminEditing ? 'Lưu từ đã sửa' : 'Thêm từ tiếng Trung' ?> ↗</button>
            </form>
        <?php else: ?>
            <form class="admin-form" method="post"><input type="hidden" name="action" value="admin_save_structure"><input type="hidden" name="csrf_token" value="<?= $adminEsc($adminCsrfToken) ?>"><input type="hidden" name="structure_id" value="<?= (int)($adminEditing['id'] ?? 0) ?>">
                <label>Tên cấu trúc<input name="title" maxlength="140" value="<?= $adminEsc($adminEditing['title'] ?? '') ?>" required></label>
                <label>Mẫu câu<input name="pattern" maxlength="180" value="<?= $adminEsc($adminEditing['pattern'] ?? '') ?>" required></label>
                <label>Ý nghĩa<input name="meaning" maxlength="180" value="<?= $adminEsc($adminEditing['meaning'] ?? '') ?>" required></label>
                <label>Ví dụ<input name="example" maxlength="255" value="<?= $adminEsc($adminEditing['example'] ?? '') ?>" required></label>
                <label>Chủ đề<input name="topic" maxlength="80" value="<?= $adminEsc($adminEditing['topic'] ?? '') ?>" required></label>
                <button class="button primary"><?= $adminEditing ? 'Lưu cấu trúc đã sửa' : 'Thêm cấu trúc câu' ?> ↗</button>
            </form>
        <?php endif; ?>
    </section>
    <section class="admin-panel admin-list-panel">
        <div class="admin-panel-heading"><div><span class="eyebrow violet">LIBRARY</span><h2><?= $adminSection === 'structures' ? 'Cấu trúc câu' : ($adminCatalog === 'zh' ? 'Từ tiếng Trung' : 'Từ tiếng Anh') ?></h2></div></div>
        <form class="admin-search" method="get"><input type="hidden" name="view" value="admin"><input type="hidden" name="section" value="<?= $adminSection ?>"><input type="hidden" name="catalog" value="<?= $adminCatalog ?>"><input name="q" value="<?= $adminEsc($adminSearch) ?>" placeholder="Tìm từ, nghĩa hoặc chủ đề"><button class="button secondary">Tìm</button></form>
        <div class="admin-entry-list">
            <?php foreach ($adminRows as $row): ?>
                <article class="admin-entry"><div class="admin-entry-copy"><b><?= $adminSection === 'structures' ? $adminEsc($row['title']) : $adminEsc($adminCatalog === 'zh' ? $row['chinese'] : $row['english']) ?></b><span><?= $adminSection === 'structures' ? $adminEsc($row['pattern']) : $adminEsc($row['vietnamese']) ?></span><small><?= $adminEsc($row['topic']) ?> · #<?= (int)$row['id'] ?></small></div><div class="admin-entry-actions"><a class="admin-edit" href="?view=admin&section=<?= $adminSection ?>&catalog=<?= $adminCatalog ?>&edit=<?= (int)$row['id'] ?>">Sửa</a><form method="post" onsubmit="return confirm('Bạn có chắc muốn xóa mục này khỏi thư viện không?');"><input type="hidden" name="csrf_token" value="<?= $adminEsc($adminCsrfToken) ?>"><?php if ($adminSection === 'structures'): ?><input type="hidden" name="action" value="admin_delete_structure"><input type="hidden" name="structure_id" value="<?= (int)$row['id'] ?>"><?php else: ?><input type="hidden" name="action" value="admin_delete_word"><input type="hidden" name="catalog" value="<?= $adminCatalog ?>"><input type="hidden" name="word_id" value="<?= (int)$row['id'] ?>"><?php endif; ?><button class="admin-delete" type="submit">Xóa</button></form></div></article>
            <?php endforeach; ?>
            <?php if (!$adminRows): ?><p class="admin-empty">Không tìm thấy nội dung phù hợp.</p><?php endif; ?>
        </div>
        <?php if ($adminSection === 'words' && !$adminSearch && $adminCounts[$adminCatalog] > count($adminRows)): ?><small class="admin-list-note">Đang hiện 80 mục gần nhất. Dùng ô tìm kiếm để tìm các mục khác.</small><?php endif; ?>
    </section>
</div>
