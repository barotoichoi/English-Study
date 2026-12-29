<?php
require_once __DIR__ . '/csv.php';

// Repair catalog text once from the UTF-8 CSV source. Upserts keep word IDs,
// so learned_words and other learner progress remain attached to the same words.
$repairKey = 'utf8mb4_catalog_repair_v1';
$migration = $pdo->prepare('SELECT COUNT(*) FROM app_migrations WHERE migration_key = ?');
$migration->execute([$repairKey]);
if (!(int)$migration->fetchColumn()) {
    importCsvTable($pdo, 'words');
    importCsvTable($pdo, 'structures');
    $recordMigration = $pdo->prepare('INSERT INTO app_migrations (migration_key) VALUES (?)');
    $recordMigration->execute([$repairKey]);
} else {
    // Seed catalog tables on a fresh database if they are empty.
    foreach (['words', 'structures'] as $table) {
        if ((int)$pdo->query("SELECT COUNT(*) FROM $table")->fetchColumn() === 0) {
            importCsvTable($pdo, $table);
        }
    }
}
