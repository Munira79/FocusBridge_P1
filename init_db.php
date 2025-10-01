<?php
require_once __DIR__ . '/common.php';
$pdo = get_db_connection();

$sql = [
    "CREATE TABLE IF NOT EXISTS users (\n        id INT AUTO_INCREMENT PRIMARY KEY,\n        name VARCHAR(120) NOT NULL,\n        email VARCHAR(160) NOT NULL UNIQUE,\n        student_id VARCHAR(60) DEFAULT NULL,\n        password_hash VARCHAR(255) NOT NULL,\n        role ENUM('student','cr','teacher') NOT NULL,\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS exams (\n        id INT AUTO_INCREMENT PRIMARY KEY,\n        subject VARCHAR(120) NOT NULL,\n        topic VARCHAR(255) NOT NULL,\n        exam_time DATETIME NOT NULL,\n        created_by INT NOT NULL,\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n        INDEX(exam_time),\n        CONSTRAINT fk_exams_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS notes (\n        id INT AUTO_INCREMENT PRIMARY KEY,\n        title VARCHAR(160) NOT NULL,\n        content LONGTEXT NOT NULL,\n        file_name VARCHAR(255) NULL,\n        file_path VARCHAR(255) NULL,\n        mime_type VARCHAR(120) NULL,\n        file_size INT NULL,\n        created_by INT NOT NULL,\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n        FULLTEXT KEY ft_notes (title, content),\n        CONSTRAINT fk_notes_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS quotes (\n        id INT AUTO_INCREMENT PRIMARY KEY,\n        content TEXT NOT NULL,\n        created_by INT NOT NULL,\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n        CONSTRAINT fk_quotes_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS notices (\n        id INT AUTO_INCREMENT PRIMARY KEY,\n        title VARCHAR(160) NOT NULL,\n        content TEXT NOT NULL,\n        created_by INT NOT NULL,\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n        CONSTRAINT fk_notices_user FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE CASCADE\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
    "CREATE TABLE IF NOT EXISTS tasks (\n        id INT AUTO_INCREMENT PRIMARY KEY,\n        user_id INT NOT NULL,\n        content VARCHAR(255) NOT NULL,\n        is_done TINYINT(1) NOT NULL DEFAULT 0,\n        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,\n        CONSTRAINT fk_tasks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE\n    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4",
];

foreach ($sql as $q) {
    $pdo->exec($q);
}

echo '<!DOCTYPE html><meta charset="utf-8"><title>DB Init</title><body style="font-family:Arial,Helvetica,sans-serif;padding:20px">';
echo '<h2>Database initialized.</h2>';
echo '<p>All required tables are created (if not existing) in database: <b>' . sanitize($GLOBALS['DB_NAME']) . '</b>.</p>';
echo '<p><a href="index.php">Back to Home</a></p>';
echo '</body>';
?>


