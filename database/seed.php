<?php
require_once __DIR__ . '/csv.php';

$splitKey = 'split_language_catalog_v1';
$migration = $pdo->prepare('SELECT COUNT(*) FROM app_migrations WHERE migration_key = ?');
$migration->execute([$splitKey]);

if (!(int)$migration->fetchColumn()) {
    // Build the new language-specific catalogs while keeping legacy tables intact.
    importCsvTable($pdo, 'words_en');
    importCsvTable($pdo, 'words_zh');

    // Preserve legacy catalog entries whose IDs are not in the maintained CSVs.
    $pdo->exec("INSERT IGNORE INTO words_en (id, english, vietnamese, topic, example_en, example_vi)
        SELECT id, english, vietnamese, topic, example_en, example_vi FROM words");
    $pdo->exec("INSERT IGNORE INTO words_zh (id, chinese, pinyin, vietnamese, topic, example_zh)
        SELECT id, chinese, pinyin, vietnamese, topic, example_zh FROM words");

    if ((int)$pdo->query('SELECT COUNT(*) FROM structures')->fetchColumn() === 0) {
        importCsvTable($pdo, 'structures');
    }

    // The legacy table did not record language per learned word. Preserve progress
    // under the language each account currently has selected.
    $pdo->exec("INSERT IGNORE INTO learned_words_en (user_id, word_id, learned_at)
        SELECT lw.user_id, lw.word_id, lw.learned_at
        FROM learned_words lw JOIN users u ON u.id = lw.user_id
        WHERE u.learn_lang = 'en'");
    $pdo->exec("INSERT IGNORE INTO learned_words_zh (user_id, word_id, learned_at)
        SELECT lw.user_id, lw.word_id, lw.learned_at
        FROM learned_words lw JOIN users u ON u.id = lw.user_id
        WHERE u.learn_lang = 'zh'");

    $recordMigration = $pdo->prepare('INSERT INTO app_migrations (migration_key) VALUES (?)');
    $recordMigration->execute([$splitKey]);
} else {
    foreach (['words_en', 'words_zh', 'structures'] as $table) {
        if ((int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() === 0) {
            importCsvTable($pdo, $table);
        }
    }
}
