<?php
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(25) NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    learn_lang ENUM('en','zh') NOT NULL DEFAULT 'en',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Migrate installations created before phone-based sign-in was added.
$phoneColumn = $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'phone'")->fetchColumn();
if (!(int)$phoneColumn) {
    $pdo->exec('ALTER TABLE users ADD COLUMN phone VARCHAR(25) NULL, ADD UNIQUE KEY uniq_users_phone (phone)');
}

$roleColumn = $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'role'")->fetchColumn();
if (!(int)$roleColumn) {
    $pdo->exec("ALTER TABLE users ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user' AFTER password");
}

$pdo->exec("CREATE TABLE IF NOT EXISTS words (
    id INT AUTO_INCREMENT PRIMARY KEY,
    english VARCHAR(120) NOT NULL,
    vietnamese VARCHAR(180) NOT NULL,
    chinese VARCHAR(120) NOT NULL,
    pinyin VARCHAR(140) NOT NULL,
    topic VARCHAR(80) NOT NULL,
    example_en VARCHAR(255) NOT NULL,
    example_vi VARCHAR(255) NOT NULL,
    example_zh VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS learned_words (
    user_id INT NOT NULL,
    word_id INT NOT NULL,
    learned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(user_id, word_id),
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(word_id) REFERENCES words(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS structures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(140) NOT NULL,
    pattern VARCHAR(180) NOT NULL,
    meaning VARCHAR(180) NOT NULL,
    example VARCHAR(255) NOT NULL,
    topic VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS words_en (
    id INT AUTO_INCREMENT PRIMARY KEY,
    english VARCHAR(120) NOT NULL,
    vietnamese VARCHAR(180) NOT NULL,
    topic VARCHAR(80) NOT NULL,
    example_en VARCHAR(255) NOT NULL,
    example_vi VARCHAR(255) NOT NULL,
    usage_note TEXT NULL,
    synonyms TEXT NULL,
    antonyms TEXT NULL,
    word_forms TEXT NULL,
    common_phrases TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS words_zh (
    id INT AUTO_INCREMENT PRIMARY KEY,
    chinese VARCHAR(120) NOT NULL,
    pinyin VARCHAR(140) NOT NULL,
    vietnamese VARCHAR(180) NOT NULL,
    topic VARCHAR(80) NOT NULL,
    example_zh VARCHAR(255) NOT NULL,
    usage_note TEXT NULL,
    synonyms TEXT NULL,
    antonyms TEXT NULL,
    word_forms TEXT NULL,
    common_phrases TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$wordDetailColumnCheck = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?");
foreach (['words_en', 'words_zh'] as $detailTable) {
    foreach (['usage_note', 'synonyms', 'antonyms', 'word_forms', 'common_phrases'] as $detailColumn) {
        $wordDetailColumnCheck->execute([$detailTable, $detailColumn]);
        if (!(int)$wordDetailColumnCheck->fetchColumn()) {
            $pdo->exec("ALTER TABLE `$detailTable` ADD COLUMN `$detailColumn` TEXT NULL");
        }
    }
}

$pdo->exec("CREATE TABLE IF NOT EXISTS learned_words_en (
    user_id INT NOT NULL,
    word_id INT NOT NULL,
    learned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(user_id, word_id),
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(word_id) REFERENCES words_en(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS learned_words_zh (
    user_id INT NOT NULL,
    word_id INT NOT NULL,
    learned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(user_id, word_id),
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(word_id) REFERENCES words_zh(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS word_daily_views_en (
    word_id INT NOT NULL,
    viewed_on DATE NOT NULL,
    view_count INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY(word_id, viewed_on),
    KEY idx_word_views_en_day_count (viewed_on, view_count),
    FOREIGN KEY(word_id) REFERENCES words_en(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS word_daily_views_zh (
    word_id INT NOT NULL,
    viewed_on DATE NOT NULL,
    view_count INT UNSIGNED NOT NULL DEFAULT 0,
    PRIMARY KEY(word_id, viewed_on),
    KEY idx_word_views_zh_day_count (viewed_on, view_count),
    FOREIGN KEY(word_id) REFERENCES words_zh(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

$pdo->exec("CREATE TABLE IF NOT EXISTS app_migrations (
    migration_key VARCHAR(100) PRIMARY KEY,
    applied_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// Existing InfinityFree databases may have created tables with latin1 defaults.
foreach (['users', 'words', 'learned_words', 'structures', 'words_en', 'words_zh', 'learned_words_en', 'learned_words_zh', 'word_daily_views_en', 'word_daily_views_zh'] as $table) {
    $collation = $pdo->query("SELECT TABLE_COLLATION FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '$table'")->fetchColumn();
    if ($collation && stripos((string)$collation, 'utf8mb4_') !== 0) {
        $pdo->exec("ALTER TABLE `$table` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    }
}

