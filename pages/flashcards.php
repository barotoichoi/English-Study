<?php
$flashcardItems = array_map(static function (array $word) use ($lang): array {
    return [
        'term' => $lang === 'zh' ? $word['chinese'] : $word['english'],
        'pronunciation' => $lang === 'zh' ? $word['pinyin'] : '',
        'meaning' => $word['vietnamese'],
        'example' => $lang === 'zh' ? $word['example_zh'] : $word['example_en'],
        'language' => $lang === 'zh' ? '中文' : 'English',
    ];
}, $flashcards);
$flashcardJson = json_encode($flashcardItems, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
?>
<section class="flashcards-page">
    <div class="flashcards-heading">
        <div><span class="eyebrow violet">DAILY REVIEW</span><h1>Ôn tập bằng flashcard <span>✧</span></h1><p class="muted">Lật thẻ để nhớ lại nghĩa và ví dụ của từng từ.</p></div>
        <span class="flashcard-total"><b><?= number_format($flashcardCount) ?></b> thẻ trong lượt này</span>
    </div>
    <nav class="flashcard-filters" aria-label="Lọc thẻ ôn tập">
        <a class="<?= $flashcardPeriod === 'all' ? 'active' : '' ?>" href="?view=flashcards&period=all">Tất cả đã học <b><?= number_format($learned) ?></b></a>
        <a class="<?= $flashcardPeriod === 'today' ? 'active' : '' ?>" href="?view=flashcards&period=today">Học hôm nay <b><?= number_format($learnedToday) ?></b></a>
    </nav>
    <?php if (!$flashcardCount): ?>
        <div class="flashcard-empty"><span>✳</span><h2><?= $flashcardPeriod === 'today' ? 'Hôm nay chưa có thẻ nào' : 'Kho flashcard đang trống' ?></h2><p><?= $flashcardPeriod === 'today' ? 'Các từ bạn đánh dấu đã học hôm nay sẽ xuất hiện ở đây.' : 'Hãy đánh dấu một vài từ đã học để bắt đầu ôn tập.' ?></p><a class="button primary" href="?view=new">Đi học từ mới <span>↗</span></a></div>
    <?php else: ?>
        <div class="flashcard-stage" data-flashcard-deck>
            <div class="flashcard-start-screen" id="flashcard-start-screen">
                <span class="flashcard-start-icon">✳</span>
                <span class="flashcard-side-label">SẴN SÀNG ÔN TẬP</span>
                <h2>Bắt đầu lượt flashcard</h2>
                <p>Lượt này có <b><?= number_format($flashcardCount) ?></b> từ. Bấm bắt đầu để xem thẻ đầu tiên.</p>
                <button class="flashcard-control flip flashcard-start-button" type="button" id="flashcard-start">Bắt đầu <span>↗</span></button>
            </div>
            <div class="flashcard-session" id="flashcard-session" hidden>
            <div class="flashcard-progress-row"><span><?= $flashcardPeriod === 'today' ? 'ÔN TỪ HỌC HÔM NAY' : 'ÔN TOÀN BỘ TỪ ĐÃ HỌC' ?></span><b id="flashcard-progress">1 / <?= number_format($flashcardCount) ?></b></div>
            <button class="flashcard-card" type="button" id="flashcard-card" aria-label="Lật flashcard" aria-pressed="false">
                <span class="flashcard-inner">
                    <span class="flashcard-face flashcard-front">
                        <span class="flashcard-side-label" id="flashcard-language"></span>
                        <span class="flashcard-term" id="flashcard-term"></span>
                        <span class="flashcard-pronunciation" id="flashcard-pronunciation"></span>
                        <span class="flashcard-tap-hint">Nhấn để xem nghĩa <span>↻</span></span>
                    </span>
                    <span class="flashcard-face flashcard-back">
                        <span class="flashcard-side-label">NGHĨA TIẾNG VIỆT</span>
                        <span class="flashcard-meaning" id="flashcard-meaning"></span>
                        <span class="flashcard-example-label">Ví dụ</span>
                        <span class="flashcard-example" id="flashcard-example"></span>
                        <span class="flashcard-tap-hint">Nhấn để xem lại từ <span>↻</span></span>
                    </span>
                </span>
            </button>
            <div class="flashcard-controls">
                <button class="flashcard-control secondary" type="button" id="flashcard-prev" aria-label="Thẻ trước">← Trước</button>
                <button class="flashcard-control flip" type="button" id="flashcard-flip">Lật thẻ</button>
                <button class="flashcard-control secondary" type="button" id="flashcard-next">Tiếp theo →</button>
                <button class="flashcard-control shuffle" type="button" id="flashcard-shuffle">Trộn thẻ ⤨</button>
            </div>
            <p class="flashcard-keyboard-hint">Bạn cũng có thể bấm trực tiếp vào thẻ để lật.</p>
            </div>
            <script type="application/json" id="flashcards-data"><?= $flashcardJson ?: '[]' ?></script>
        </div>
    <?php endif; ?>
</section>
