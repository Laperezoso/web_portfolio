<?php
declare(strict_types=1);

require_once __DIR__ . '/db.php';

define('UPLOAD_DIR', __DIR__ . '/../images/uploads');
define('FILE_UPLOAD_DIR', __DIR__ . '/../files/uploads');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function load_portfolio(): array
{
    $db = get_db();
    $data = [];

    $admin = $db->query('SELECT username, password_hash FROM admin_users ORDER BY id ASC LIMIT 1')->fetch();
    if ($admin) {
        $data['admin'] = [
            'username'      => $admin['username'],
            'password_hash' => $admin['password_hash'],
        ];
    }

    $sections = $db->query('SELECT section_key, section_data FROM portfolio_sections')->fetchAll();
    foreach ($sections as $row) {
        $decoded = json_decode($row['section_data'], true);
        if (is_array($decoded)) {
            $data[$row['section_key']] = $decoded;
        }
    }

    $skills = $db->query('SELECT name, description FROM skills ORDER BY sort_order ASC, id ASC')->fetchAll();
    $data['skills'] = $skills ?: [];

    $projects = $db->query('SELECT id, title, badge, description FROM projects ORDER BY sort_order ASC, id ASC')->fetchAll();
    $imgStmt  = $db->prepare('SELECT src, alt, caption FROM project_images WHERE project_id = ? ORDER BY sort_order ASC, id ASC');

    $data['projects'] = [];
    foreach ($projects as $project) {
        $imgStmt->execute([$project['id']]);
        $images = $imgStmt->fetchAll() ?: [];
        $data['projects'][] = [
            'title'       => $project['title'],
            'badge'       => $project['badge'],
            'description' => $project['description'],
            'images'      => $images,
        ];
    }

    return $data;
}

function save_portfolio(array $data): bool
{
    $db = get_db();
    $db->beginTransaction();
    try {
        if (!empty($data['admin']) && is_array($data['admin'])) {
            $db->exec('DELETE FROM admin_users');
            $stmt = $db->prepare('INSERT INTO admin_users (username, password_hash) VALUES (?, ?)');
            $stmt->execute([
                $data['admin']['username'] ?? 'admin',
                $data['admin']['password_hash'] ?? '',
            ]);
        }

        $sectionStmt = $db->prepare(
            'INSERT INTO portfolio_sections (section_key, section_data)
             VALUES (?, ?)
             ON DUPLICATE KEY UPDATE section_data = VALUES(section_data)'
        );
        foreach ($data as $key => $value) {
            if (in_array($key, ['admin', 'skills', 'projects'], true)) {
                continue;
            }
            $sectionStmt->execute([
                (string)$key,
                json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            ]);
        }

        $db->exec('DELETE FROM skills');
        if (!empty($data['skills']) && is_array($data['skills'])) {
            $skillStmt = $db->prepare('INSERT INTO skills (name, description, sort_order) VALUES (?, ?, ?)');
            foreach (array_values($data['skills']) as $idx => $skill) {
                $skillStmt->execute([
                    $skill['name'] ?? '',
                    $skill['description'] ?? '',
                    $idx,
                ]);
            }
        }

        $db->exec('DELETE FROM projects');
        if (!empty($data['projects']) && is_array($data['projects'])) {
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

        $db->commit();
        return true;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return false;
    }
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): bool
{
    $token = $_POST['csrf_token'] ?? '';
    return is_string($token) && hash_equals($_SESSION['csrf_token'] ?? '', $token);
}

function is_logged_in(): bool
{
    return !empty($_SESSION['cms_logged_in']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: admin.php');
        exit;
    }
}

function handle_image_upload(array $file): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($file['tmp_name']);
    if (!isset($allowed[$mime])) {
        return null;
    }

    if (!is_dir(UPLOAD_DIR)) {
        mkdir(UPLOAD_DIR, 0755, true);
    }

    $ext = $allowed[$mime];
    $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = UPLOAD_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }

    return 'images/uploads/' . $filename;
}

function normalize_files_array(array $files): array
{
    $normalized = [];
    if (!isset($files['name']) || !is_array($files['name'])) {
        return $normalized;
    }
    $count = count($files['name']);
    for ($i = 0; $i < $count; $i++) {
        $normalized[] = [
            'name'     => $files['name'][$i] ?? '',
            'type'     => $files['type'][$i] ?? '',
            'tmp_name' => $files['tmp_name'][$i] ?? '',
            'error'    => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
            'size'     => $files['size'][$i] ?? 0,
        ];
    }
    return $normalized;
}

function handle_multiple_image_uploads(array $files): array
{
    $paths = [];
    foreach (normalize_files_array($files) as $file) {
        $path = handle_image_upload($file);
        if ($path !== null) {
            $paths[] = $path;
        }
    }
    return $paths;
}

function handle_file_upload(array $file): ?array
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowedExts = ['pdf', 'zip', 'txt', 'md', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'json'];
    $origName = basename((string)($file['name'] ?? 'file'));
    $ext = strtolower(pathinfo($origName, PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExts, true)) {
        return null;
    }

    if (!is_dir(FILE_UPLOAD_DIR)) {
        mkdir(FILE_UPLOAD_DIR, 0755, true);
    }

    $safeBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', pathinfo($origName, PATHINFO_FILENAME));
    $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '_' . $safeBase . '.' . $ext;
    $dest = FILE_UPLOAD_DIR . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $dest)) {
        return null;
    }

    return [
        'name' => $origName,
        'path' => 'files/uploads/' . $filename,
    ];
}

function handle_multiple_file_uploads(array $files): array
{
    $uploaded = [];
    foreach (normalize_files_array($files) as $file) {
        $item = handle_file_upload($file);
        if ($item !== null) {
            $uploaded[] = $item;
        }
    }
    return $uploaded;
}

function load_messages(): array
{
    $db = get_db();
    $rows = $db->query(
        'SELECT message_uid AS id, name, email, subject, message, is_read, created_at
         FROM messages
         ORDER BY created_at DESC, id DESC'
    )->fetchAll();

    return array_map(static function (array $row): array {
        return [
            'id'         => $row['id'],
            'name'       => $row['name'],
            'email'      => $row['email'],
            'subject'    => $row['subject'],
            'message'    => $row['message'],
            'read'       => (bool)$row['is_read'],
            'created_at' => $row['created_at'],
        ];
    }, $rows ?: []);
}

function save_messages(array $messages): bool
{
    $db = get_db();
    $db->beginTransaction();
    try {
        $db->exec('DELETE FROM messages');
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
        $db->commit();
        return true;
    } catch (Throwable $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        return false;
    }
}

function move_array_item(array &$items, int $index, string $direction): bool
{
    $target = $direction === 'up' ? $index - 1 : $index + 1;
    if (!isset($items[$index]) || !isset($items[$target])) {
        return false;
    }
    $tmp = $items[$index];
    $items[$index] = $items[$target];
    $items[$target] = $tmp;
    return true;
}
