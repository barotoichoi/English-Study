<?php
$pdo->exec("CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(80) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    phone VARCHAR(25) NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    learn_lang ENUM('en','zh') NOT NULL DEFAULT 'en',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

// Migrate installations created before phone-based sign-in was added.
$phoneColumn = $pdo->query("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = DATABASE() AND table_name = 'users' AND column_name = 'phone'")->fetchColumn();
if (!(int)$phoneColumn) {
    $pdo->exec('ALTER TABLE users ADD COLUMN phone VARCHAR(25) NULL, ADD UNIQUE KEY uniq_users_phone (phone)');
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
) ENGINE=InnoDB");

$pdo->exec("CREATE TABLE IF NOT EXISTS learned_words (
    user_id INT NOT NULL,
    word_id INT NOT NULL,
    learned_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(user_id, word_id),
    FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY(word_id) REFERENCES words(id) ON DELETE CASCADE
) ENGINE=InnoDB");

$pdo->exec("CREATE TABLE IF NOT EXISTS structures (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(140) NOT NULL,
    pattern VARCHAR(180) NOT NULL,
    meaning VARCHAR(180) NOT NULL,
    example VARCHAR(255) NOT NULL,
    topic VARCHAR(80) NOT NULL
) ENGINE=InnoDB");

