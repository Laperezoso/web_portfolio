<?php
declare(strict_types=1);

require_once __DIR__ . '/../cms/db.php';

// 1. Connect without database to create schema if needed
$dsn = sprintf('mysql:host=%s;charset=%s', DB_HOST, DB_CHARSET);
$pdo = new PDO($dsn, DB_USER, DB_PASS, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$schemaSql = file_get_contents(__DIR__ . '/schema.sql');
if ($schemaSql === false) {
    fwrite(STDERR, "Failed to read schema.sql\n");
    exit(1);
}

// Execute statements separated by semicolons
foreach (array_filter(array_map('trim', explode(';', $schemaSql))) as $stmt) {
    if ($stmt !== '') {
        $pdo->exec($stmt);
    }
}

$db = get_db();

// 2. Import portfolio.json if admin_users is empty
$portfolioFile = __DIR__ . '/../data/portfolio.json';
if (file_exists($portfolioFile)) {
    $data = json_decode(file_get_contents($portfolioFile) ?: '{}', true);
    if (is_array($data)) {
        $adminCount = (int)$db->query('SELECT COUNT(*) FROM admin_users')->fetchColumn();
        if ($adminCount === 0 && !empty($data['admin'])) {
            $stmt = $db->prepare('INSERT INTO admin_users (username, password_hash) VALUES (?, ?)');
            $stmt->execute([
                $data['admin']['username'] ?? 'admin',
                $data['admin']['password_hash'] ?? '',
            ]);
        }

        $sectionCount = (int)$db->query('SELECT COUNT(*) FROM portfolio_sections')->fetchColumn();
        if ($sectionCount === 0) {
            $stmt = $db->prepare('INSERT INTO portfolio_sections (section_key, section_data) VALUES (?, ?)');
            foreach ($data as $key => $value) {
                if (in_array($key, ['admin', 'skills', 'projects'], true)) {
                    continue;
                }
                $stmt->execute([$key, json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)]);
            }
        }

        $skillsCount = (int)$db->query('SELECT COUNT(*) FROM skills')->fetchColumn();
        if ($skillsCount === 0 && !empty($data['skills']) && is_array($data['skills'])) {
            $stmt = $db->prepare('INSERT INTO skills (name, description, sort_order) VALUES (?, ?, ?)');
            foreach (array_values($data['skills']) as $idx => $skill) {
                $stmt->execute([
                    $skill['name'] ?? '',
                    $skill['description'] ?? '',
                    $idx,
                ]);
            }
        }

        $projectsCount = (int)$db->query('SELECT COUNT(*) FROM projects')->fetchColumn();
        if ($projectsCount === 0 && !empty($data['projects']) && is_array($data['projects'])) {
            $projStmt = $db->prepare('INSERT INTO projects (title, badge, description, sort_order) VALUES (?, ?, ?, ?)');
            $imgStmt  = $db->prepare('INSERT INTO project_images (project_id, src, alt, caption, sort_order) VALUES (?, ?, ?, ?, ?)');
            foreach (array_values($data['projects']) as $pIdx => $project) {
                $projStmt->execute([
                    $project['title'] ?? '',
                    $project['badge'] ?? '',
                    $project['description'] ?? '',
                    $pIdx,
                ]);
                $projectId = (int)$db->lastInsertId();
                if (!empty($project['images']) && is_array($project['images'])) {
                    foreach (array_values($project['images']) as $iIdx => $img) {
                        $imgStmt->execute([
                            $projectId,
                            $img['src'] ?? '',
                            $img['alt'] ?? '',
                            $img['caption'] ?? '',
                            $iIdx,
                        ]);
                    }
                }
            }
        }
    }
}

// 3. Import messages.json if messages table is empty
$messagesFile = __DIR__ . '/../data/messages.json';
if (file_exists($messagesFile)) {
    $messages = json_decode(file_get_contents($messagesFile) ?: '[]', true);
    if (is_array($messages) && count($messages) > 0) {
        $msgCount = (int)$db->query('SELECT COUNT(*) FROM messages')->fetchColumn();
        if ($msgCount === 0) {
            $stmt = $db->prepare(
                'INSERT INTO messages (message_uid, name, email, subject, message, is_read, created_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            foreach ($messages as $m) {
                $stmt->execute([
                    $m['id'] ?? bin2hex(random_bytes(8)),
                    $m['name'] ?? '',
                    $m['email'] ?? '',
                    $m['subject'] ?? '',
                    $m['message'] ?? '',
                    !empty($m['read']) ? 1 : 0,
                    $m['created_at'] ?? date('Y-m-d H:i:s'),
                ]);
            }
        }
    }
}

echo "Database migration completed successfully.\n";
