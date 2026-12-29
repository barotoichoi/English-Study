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

$wordDetailsMigration = 'word_details_csv_seed_v1';
$detailMigrationCheck = $pdo->prepare('SELECT COUNT(*) FROM app_migrations WHERE migration_key = ?');
$detailMigrationCheck->execute([$wordDetailsMigration]);
if (!(int)$detailMigrationCheck->fetchColumn()) {
    $pdo->beginTransaction();
    try {
        foreach (['words_en', 'words_zh'] as $table) {
            $path = __DIR__ . '/data/' . $table . '.csv';
            $file = fopen($path, 'rb');
            if (!$file) throw new RuntimeException("Không mở được file $path");
            $header = fgetcsv($file, null, ',', '"', '\\');
            if (isset($header[0])) $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
            if ($header !== csvTableDefinitions()[$table]) {
                fclose($file);
                throw new RuntimeException("Header của $table.csv không đúng.");
            }
            $positions = array_flip($header);
            $update = $pdo->prepare("UPDATE $table SET usage_note = COALESCE(NULLIF(usage_note, ''), NULLIF(?, '')), synonyms = COALESCE(NULLIF(synonyms, ''), NULLIF(?, '')), antonyms = COALESCE(NULLIF(antonyms, ''), NULLIF(?, '')) WHERE id = ?");
            while (($row = fgetcsv($file, null, ',', '"', '\\')) !== false) {
                if ($row === [null] || $row === [] || !ctype_digit((string)($row[$positions['id']] ?? ''))) continue;
                $update->execute([
                    (string)($row[$positions['usage_note']] ?? ''),
                    (string)($row[$positions['synonyms']] ?? ''),
                    (string)($row[$positions['antonyms']] ?? ''),
                    (int)$row[$positions['id']],
                ]);
            }
            fclose($file);
        }
        $recordDetailsMigration = $pdo->prepare('INSERT INTO app_migrations (migration_key) VALUES (?)');
        $recordDetailsMigration->execute([$wordDetailsMigration]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}

$wordFormsMigration = 'word_forms_phrases_csv_seed_v1';
$wordFormsMigrationCheck = $pdo->prepare('SELECT COUNT(*) FROM app_migrations WHERE migration_key = ?');
$wordFormsMigrationCheck->execute([$wordFormsMigration]);
if (!(int)$wordFormsMigrationCheck->fetchColumn()) {
    $pdo->beginTransaction();
    try {
        foreach (['words_en', 'words_zh'] as $table) {
            $path = __DIR__ . '/data/' . $table . '.csv';
            $file = fopen($path, 'rb');
            if (!$file) throw new RuntimeException("Không mở được file $path");
            $header = fgetcsv($file, null, ',', '"', '\\');
            if (isset($header[0])) $header[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string)$header[0]);
            if ($header !== csvTableDefinitions()[$table]) {
                fclose($file);
                throw new RuntimeException("Header của $table.csv không đúng.");
            }
            $positions = array_flip($header);
            $update = $pdo->prepare("UPDATE $table SET word_forms = COALESCE(NULLIF(word_forms, ''), NULLIF(?, '')), common_phrases = COALESCE(NULLIF(common_phrases, ''), NULLIF(?, '')) WHERE id = ?");
            while (($row = fgetcsv($file, null, ',', '"', '\\')) !== false) {
                if ($row === [null] || $row === [] || !ctype_digit((string)($row[$positions['id']] ?? ''))) continue;
                $update->execute([
                    (string)($row[$positions['word_forms']] ?? ''),
                    (string)($row[$positions['common_phrases']] ?? ''),
                    (int)$row[$positions['id']],
                ]);
            }
            fclose($file);
        }
        $recordWordFormsMigration = $pdo->prepare('INSERT INTO app_migrations (migration_key) VALUES (?)');
        $recordWordFormsMigration->execute([$wordFormsMigration]);
        $pdo->commit();
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
