<?php
declare(strict_types=1);

require_once __DIR__ . '/cms/helpers.php';

$data = load_portfolio();
$messages = load_messages();
$flash = '';
$error = '';

// Handle Logout
if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: admin.php');
    exit;
}

// Handle Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'login') {
    $username = trim((string)($_POST['username'] ?? ''));
    $password = (string)($_POST['password'] ?? '');
    $admin = $data['admin'] ?? [];

    if (
        $username === ($admin['username'] ?? '') &&
        password_verify($password, $admin['password_hash'] ?? '')
    ) {
        session_regenerate_id(true);
        $_SESSION['cms_logged_in'] = true;
        header('Location: admin.php');
        exit;
    } else {
        $error = 'Invalid username or password.';
    }
}

// Handle Authenticated Actions
if (is_logged_in() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'save_general') {
            $data['site']['title'] = trim((string)($_POST['site_title'] ?? ''));
            $data['site']['brand'] = trim((string)($_POST['site_brand'] ?? ''));
            $data['site']['footer_name'] = trim((string)($_POST['footer_name'] ?? ''));

            $data['hero']['kicker'] = trim((string)($_POST['hero_kicker'] ?? ''));
            $data['hero']['name'] = trim((string)($_POST['hero_name'] ?? ''));
            $data['hero']['subtitle'] = trim((string)($_POST['hero_subtitle'] ?? ''));
            $data['hero']['cta_text'] = trim((string)($_POST['hero_cta_text'] ?? ''));

            $data['about']['photo_alt'] = trim((string)($_POST['about_photo_alt'] ?? ''));
            $photoPath = trim((string)($_POST['about_photo'] ?? ''));
            if (!empty($_FILES['about_photo_file']['name'])) {
                $uploaded = handle_image_upload($_FILES['about_photo_file']);
                if ($uploaded !== null) {
                    $photoPath = $uploaded;
                } else {
                    $error = 'Profile photo upload failed. Allowed: JPG, PNG, WEBP, GIF.';
                }
            }
            if ($photoPath !== '') {
                $data['about']['photo'] = $photoPath;
            }

            $rawParas = trim((string)($_POST['about_paragraphs'] ?? ''));
            $paras = array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $rawParas) ?: [])));
            $data['about']['paragraphs'] = $paras;

            $cvPath = trim((string)($_POST['cv_path'] ?? ''));
            if (!empty($_FILES['cv_file']['name'])) {
                $uploadedCv = handle_file_upload($_FILES['cv_file']);
                if ($uploadedCv !== null) {
                    $cvPath = $uploadedCv['path'];
                } else {
                    $error = 'CV upload failed. Allowed: PDF, DOC, DOCX.';
                }
            }
            $data['about']['cv_path'] = $cvPath;

            $data['contact']['email'] = trim((string)($_POST['contact_email'] ?? ''));
            $data['contact']['github'] = trim((string)($_POST['contact_github'] ?? ''));

            if ($error === '' && save_portfolio($data)) {
                $flash = 'General, About, and Contact settings saved.';
            }
        } elseif ($action === 'add_skill') {
            $name = trim((string)($_POST['skill_name'] ?? ''));
            $desc = trim((string)($_POST['skill_desc'] ?? ''));
            if ($name !== '') {
                $data['skills'][] = ['name' => $name, 'description' => $desc];
                save_portfolio($data);
                $flash = 'Skill added.';
            }
        } elseif ($action === 'delete_skill') {
            $idx = (int)($_POST['skill_index'] ?? -1);
            if (isset($data['skills'][$idx])) {
                array_splice($data['skills'], $idx, 1);
                save_portfolio($data);
                $flash = 'Skill removed.';
            }
        } elseif ($action === 'move_skill') {
            $idx = (int)($_POST['skill_index'] ?? -1);
            $dir = (string)($_POST['direction'] ?? 'up');
            if (move_array_item($data['skills'], $idx, $dir)) {
                save_portfolio($data);
                $flash = 'Skill order updated.';
            }
        } elseif ($action === 'add_project') {
            $title = trim((string)($_POST['project_title'] ?? ''));
            $badge = trim((string)($_POST['project_badge'] ?? ''));
            $desc = trim((string)($_POST['project_desc'] ?? ''));
            if ($title !== '') {
                $images = [];
                if (!empty($_FILES['project_images']['name'][0])) {
                    $altBase = trim((string)($_POST['project_image_alt'] ?? $title));
                    $caption = trim((string)($_POST['project_image_caption'] ?? ''));
                    foreach (handle_multiple_image_uploads($_FILES['project_images']) as $uploaded) {
                        $images[] = [
                            'src' => $uploaded,
                            'alt' => $altBase !== '' ? $altBase : $title,
                            'caption' => $caption,
                        ];
                    }
                }
                $files = [];
                if (!empty($_FILES['project_files']['name'][0])) {
                    $files = handle_multiple_file_uploads($_FILES['project_files']);
                }
                $data['projects'][] = [
                    'title' => $title,
                    'badge' => $badge,
                    'description' => $desc,
                    'github_url' => trim((string)($_POST['project_github'] ?? '')),
                    'demo_url' => trim((string)($_POST['project_demo'] ?? '')),
                    'images' => $images,
                    'files' => $files,
                ];
                save_portfolio($data);
                $flash = 'Project added.';
            }
        } elseif ($action === 'update_project') {
            $idx = (int)($_POST['project_index'] ?? -1);
            if (isset($data['projects'][$idx])) {
                $data['projects'][$idx]['title'] = trim((string)($_POST['project_title'] ?? ''));
                $data['projects'][$idx]['badge'] = trim((string)($_POST['project_badge'] ?? ''));
                $data['projects'][$idx]['description'] = trim((string)($_POST['project_desc'] ?? ''));
                $data['projects'][$idx]['github_url'] = trim((string)($_POST['project_github'] ?? ''));
                $data['projects'][$idx]['demo_url'] = trim((string)($_POST['project_demo'] ?? ''));
                save_portfolio($data);
                $flash = 'Project updated.';
            }
        } elseif ($action === 'move_project') {
            $idx = (int)($_POST['project_index'] ?? -1);
            $dir = (string)($_POST['direction'] ?? 'up');
            if (move_array_item($data['projects'], $idx, $dir)) {
                save_portfolio($data);
                $flash = 'Project order updated.';
            }
        } elseif ($action === 'delete_project') {
            $idx = (int)($_POST['project_index'] ?? -1);
            if (isset($data['projects'][$idx])) {
                array_splice($data['projects'], $idx, 1);
                save_portfolio($data);
                $flash = 'Project deleted.';
            }
        } elseif ($action === 'add_project_image') {
            $idx = (int)($_POST['project_index'] ?? -1);
            if (isset($data['projects'][$idx]) && !empty($_FILES['project_images']['name'][0])) {
                $uploadedList = handle_multiple_image_uploads($_FILES['project_images']);
                if (!empty($uploadedList)) {
                    $alt = trim((string)($_POST['image_alt'] ?? $data['projects'][$idx]['title']));
                    $caption = trim((string)($_POST['image_caption'] ?? ''));
                    foreach ($uploadedList as $uploaded) {
                        $data['projects'][$idx]['images'][] = [
                            'src' => $uploaded,
                            'alt' => $alt !== '' ? $alt : $data['projects'][$idx]['title'],
                            'caption' => $caption,
                        ];
                    }
                    save_portfolio($data);
                    $flash = count($uploadedList) . ' image(s) added to project.';
                } else {
                    $error = 'Image upload failed. Allowed: JPG, PNG, WEBP, GIF.';
                }
            }
        } elseif ($action === 'delete_project_image') {
            $pIdx = (int)($_POST['project_index'] ?? -1);
            $iIdx = (int)($_POST['image_index'] ?? -1);
            if (isset($data['projects'][$pIdx]['images'][$iIdx])) {
                array_splice($data['projects'][$pIdx]['images'], $iIdx, 1);
                save_portfolio($data);
                $flash = 'Image removed from project.';
            }
        } elseif ($action === 'add_project_file') {
            $idx = (int)($_POST['project_index'] ?? -1);
            if (isset($data['projects'][$idx]) && !empty($_FILES['project_files']['name'][0])) {
                $uploadedFiles = handle_multiple_file_uploads($_FILES['project_files']);
                if (!empty($uploadedFiles)) {
                    if (!isset($data['projects'][$idx]['files']) || !is_array($data['projects'][$idx]['files'])) {
                        $data['projects'][$idx]['files'] = [];
                    }
                    foreach ($uploadedFiles as $f) {
                        $data['projects'][$idx]['files'][] = $f;
                    }
                    save_portfolio($data);
                    $flash = count($uploadedFiles) . ' file(s) attached to project.';
                } else {
                    $error = 'File upload failed. Allowed: PDF, ZIP, TXT, MD, DOC/DOCX, XLS/XLSX, PPT/PPTX, CSV, JSON.';
                }
            }
        } elseif ($action === 'delete_project_file') {
            $pIdx = (int)($_POST['project_index'] ?? -1);
            $fIdx = (int)($_POST['file_index'] ?? -1);
            if (isset($data['projects'][$pIdx]['files'][$fIdx])) {
                array_splice($data['projects'][$pIdx]['files'], $fIdx, 1);
                save_portfolio($data);
                $flash = 'File removed from project.';
            }
        } elseif ($action === 'delete_message') {
            $mIdx = (int)($_POST['message_index'] ?? -1);
            if (isset($messages[$mIdx])) {
                array_splice($messages, $mIdx, 1);
                save_messages($messages);
                $flash = 'Message deleted.';
            }
        } elseif ($action === 'change_password') {
            $current = (string)($_POST['current_password'] ?? '');
            $newPass = (string)($_POST['new_password'] ?? '');
            if (!password_verify($current, $data['admin']['password_hash'] ?? '')) {
                $error = 'Current password is incorrect.';
            } elseif (strlen($newPass) < 6) {
                $error = 'New password must be at least 6 characters.';
            } else {
                $data['admin']['password_hash'] = password_hash($newPass, PASSWORD_DEFAULT);
                save_portfolio($data);
                $flash = 'Password updated successfully.';
            }
        }
    }
}

$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Portfolio CMS — Admin</title>
  <style>
    :root {
      --bg: #222222;
      --bg-deep: #181818;
      --surface: #2b2b2b;
      --text: #f3f4f6;
      --muted: #b3b3b3;
      --border: #363636;
      --accent: #f5b400;
      --accent-hover: #ffd043;
      --danger: #e05252;
      --success: #3fb950;
    }
    * { box-sizing: border-box; }
    body {
      margin: 0;
      font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
      background: var(--bg);
      color: var(--text);
      line-height: 1.5;
    }
    a { color: var(--accent); text-decoration: none; }
    a:hover { color: var(--accent-hover); }
    .topbar {
      background: var(--bg-deep);
      border-bottom: 1px solid var(--border);
      padding: 1rem 1.5rem;
      display: flex;
      justify-content: space-between;
      align-items: center;
      flex-wrap: wrap;
      gap: 1rem;
    }
    .topbar h1 { margin: 0; font-size: 1.2rem; }
    .topbar-links { display: flex; gap: 1rem; align-items: center; }
    .container { max-width: 960px; margin: 2rem auto; padding: 0 1.25rem; }
    .card {
      background: var(--surface);
      border: 1px solid var(--border);
      border-radius: 8px;
      padding: 1.5rem;
      margin-bottom: 1.5rem;
    }
    .card h2 { margin-top: 0; font-size: 1.25rem; border-bottom: 1px solid var(--border); padding-bottom: 0.5rem; }
    .card h3 { margin-top: 1.25rem; font-size: 1.05rem; }
    label { display: block; font-size: 0.9rem; color: var(--muted); margin-bottom: 0.25rem; margin-top: 0.75rem; }
    input[type="text"], input[type="email"], input[type="password"], textarea {
      width: 100%;
      padding: 0.55rem 0.75rem;
      background: var(--bg-deep);
      border: 1px solid var(--border);
      border-radius: 5px;
      color: var(--text);
      font-family: inherit;
      font-size: 0.95rem;
    }
    textarea { min-height: 90px; resize: vertical; }
    .btn {
      display: inline-block;
      padding: 0.55rem 1.1rem;
      border-radius: 5px;
      border: 1px solid transparent;
      font-weight: 600;
      cursor: pointer;
      font-size: 0.9rem;
      margin-top: 1rem;
    }
    .btn-primary { background: var(--accent); color: #111; }
    .btn-primary:hover { background: var(--accent-hover); }
    .btn-danger { background: transparent; border-color: var(--danger); color: var(--danger); }
    .btn-danger:hover { background: var(--danger); color: #fff; }
    .btn-sm { padding: 0.35rem 0.75rem; font-size: 0.82rem; margin-top: 0.5rem; }
    .alert {
      padding: 0.75rem 1rem;
      border-radius: 6px;
      margin-bottom: 1.25rem;
      font-size: 0.95rem;
    }
    .alert-success { background: rgba(63, 185, 80, 0.15); border: 1px solid var(--success); color: #8be098; }
    .alert-error { background: rgba(224, 82, 82, 0.15); border: 1px solid var(--danger); color: #f59898; }
    .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 1rem; }
    .item-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 1rem;
      padding: 0.75rem 0;
      border-bottom: 1px solid var(--border);
    }
    .item-row:last-child { border-bottom: none; }
    .thumb-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
      gap: 0.75rem;
      margin-top: 0.75rem;
    }
    .thumb-card {
      background: var(--bg-deep);
      border: 1px solid var(--border);
      border-radius: 6px;
      padding: 0.5rem;
      text-align: center;
    }
    .thumb-card img { width: 100%; height: 90px; object-fit: cover; border-radius: 4px; display: block; }
    .login-box { max-width: 400px; margin: 5rem auto; }
  </style>
</head>
<body>
  <header class="topbar">
    <h1>Portfolio CMS</h1>
    <div class="topbar-links">
      <a href="index.php" target="_blank">View Live Site</a>
      <?php if (is_logged_in()): ?>
        <a href="admin.php?logout=1">Logout</a>
      <?php endif; ?>
    </div>
  </header>

  <main class="container">
    <?php if ($flash !== ''): ?>
      <div class="alert alert-success"><?= e($flash) ?></div>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
      <div class="alert alert-error"><?= e($error) ?></div>
    <?php endif; ?>

    <?php if (!is_logged_in()): ?>
      <div class="card login-box">
        <h2>Admin Login</h2>
        <form method="post">
          <input type="hidden" name="action" value="login">
          <label for="username">Username</label>
          <input type="text" id="username" name="username" required autocomplete="username">
          <label for="password">Password</label>
          <input type="password" id="password" name="password" required autocomplete="current-password">
          <button type="submit" class="btn btn-primary">Sign In</button>
        </form>
      </div>
    <?php else: ?>

      <!-- General, Hero, About, Contact -->
      <section class="card">
        <h2>General, Hero, About &amp; Contact</h2>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
          <input type="hidden" name="action" value="save_general">

          <div class="grid-2">
            <div>
              <label for="site_title">Site Title</label>
              <input type="text" id="site_title" name="site_title" value="<?= e($data['site']['title'] ?? '') ?>">
            </div>
            <div>
              <label for="site_brand">Header Brand</label>
              <input type="text" id="site_brand" name="site_brand" value="<?= e($data['site']['brand'] ?? '') ?>">
            </div>
          </div>

          <div class="grid-2">
            <div>
              <label for="hero_kicker">Hero Kicker</label>
              <input type="text" id="hero_kicker" name="hero_kicker" value="<?= e($data['hero']['kicker'] ?? '') ?>">
            </div>
            <div>
              <label for="hero_name">Hero Name</label>
              <input type="text" id="hero_name" name="hero_name" value="<?= e($data['hero']['name'] ?? '') ?>">
            </div>
          </div>

          <label for="hero_subtitle">Hero Subtitle</label>
          <input type="text" id="hero_subtitle" name="hero_subtitle" value="<?= e($data['hero']['subtitle'] ?? '') ?>">

          <div class="grid-2">
            <div>
              <label for="hero_cta_text">Hero Button Text</label>
              <input type="text" id="hero_cta_text" name="hero_cta_text" value="<?= e($data['hero']['cta_text'] ?? '') ?>">
            </div>
            <div>
              <label for="footer_name">Footer Name</label>
              <input type="text" id="footer_name" name="footer_name" value="<?= e($data['site']['footer_name'] ?? '') ?>">
            </div>
          </div>

          <div class="grid-2">
            <div>
              <label for="about_photo">Profile Photo Path</label>
              <input type="text" id="about_photo" name="about_photo" value="<?= e($data['about']['photo'] ?? '') ?>">
            </div>
            <div>
              <label for="about_photo_file">Or Upload New Profile Photo</label>
              <input type="file" id="about_photo_file" name="about_photo_file" accept="image/*">
            </div>
          </div>

          <label for="about_photo_alt">Profile Photo Alt Text</label>
          <input type="text" id="about_photo_alt" name="about_photo_alt" value="<?= e($data['about']['photo_alt'] ?? '') ?>">

          <label for="about_paragraphs">About Paragraphs (separate paragraphs with a blank line)</label>
          <textarea id="about_paragraphs" name="about_paragraphs"><?= e(implode("\n\n", $data['about']['paragraphs'] ?? [])) ?></textarea>

          <div class="grid-2">
            <div>
              <label for="cv_path">Resume / CV Path</label>
              <input type="text" id="cv_path" name="cv_path" value="<?= e($data['about']['cv_path'] ?? '') ?>">
            </div>
            <div>
              <label for="cv_file">Or Upload New CV (PDF)</label>
              <input type="file" id="cv_file" name="cv_file" accept=".pdf,.doc,.docx">
            </div>
          </div>

          <div class="grid-2">
            <div>
              <label for="contact_email">Contact Email</label>
              <input type="email" id="contact_email" name="contact_email" value="<?= e($data['contact']['email'] ?? '') ?>">
            </div>
            <div>
              <label for="contact_github">GitHub Profile URL</label>
              <input type="text" id="contact_github" name="contact_github" value="<?= e($data['contact']['github'] ?? '') ?>">
            </div>
          </div>

          <button type="submit" class="btn btn-primary">Save General Settings</button>
        </form>
      </section>

      <!-- Skills -->
      <section class="card">
        <h2>Skills</h2>
        <?php foreach ($data['skills'] ?? [] as $idx => $skill): ?>
          <div class="item-row">
            <div>
              <strong><?= e($skill['name']) ?></strong> — <span style="color:var(--muted)"><?= e($skill['description']) ?></span>
            </div>
            <div style="display:flex;gap:0.4rem;align-items:center;">
              <form method="post" style="margin:0">
                <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                <input type="hidden" name="action" value="move_skill">
                <input type="hidden" name="skill_index" value="<?= (int)$idx ?>">
                <input type="hidden" name="direction" value="up">
                <button type="submit" class="btn btn-sm" style="margin:0;background:var(--bg-deep);color:var(--text);border-color:var(--border);" <?= $idx === 0 ? 'disabled' : '' ?>>&#8593;</button>
              </form>
              <form method="post" style="margin:0">
                <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                <input type="hidden" name="action" value="move_skill">
                <input type="hidden" name="skill_index" value="<?= (int)$idx ?>">
                <input type="hidden" name="direction" value="down">
                <button type="submit" class="btn btn-sm" style="margin:0;background:var(--bg-deep);color:var(--text);border-color:var(--border);" <?= $idx === count($data['skills']) - 1 ? 'disabled' : '' ?>>&#8595;</button>
              </form>
              <form method="post" style="margin:0">
                <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                <input type="hidden" name="action" value="delete_skill">
                <input type="hidden" name="skill_index" value="<?= (int)$idx ?>">
                <button type="submit" class="btn btn-danger btn-sm" style="margin:0">Delete</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>

        <h3>Add New Skill</h3>
        <form method="post" class="grid-2">
          <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
          <input type="hidden" name="action" value="add_skill">
          <div>
            <label for="skill_name">Skill Name</label>
            <input type="text" id="skill_name" name="skill_name" required>
          </div>
          <div>
            <label for="skill_desc">Short Description</label>
            <input type="text" id="skill_desc" name="skill_desc" required>
          </div>
          <div>
            <button type="submit" class="btn btn-primary">Add Skill</button>
          </div>
        </form>
      </section>

      <!-- Projects -->
      <section class="card">
        <h2>Portfolio Projects</h2>
        <?php foreach ($data['projects'] ?? [] as $pIdx => $project): ?>
          <div class="card" style="background: var(--bg-deep);">
            <form method="post">
              <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
              <input type="hidden" name="action" value="update_project">
              <input type="hidden" name="project_index" value="<?= (int)$pIdx ?>">

              <div class="grid-2">
                <div>
                  <label>Project Title</label>
                  <input type="text" name="project_title" value="<?= e($project['title']) ?>" required>
                </div>
                <div>
                  <label>Badge (optional, e.g. Prototype)</label>
                  <input type="text" name="project_badge" value="<?= e($project['badge'] ?? '') ?>">
                </div>
              </div>

              <label>Description</label>
              <textarea name="project_desc"><?= e($project['description'] ?? '') ?></textarea>

              <div class="grid-2">
                <div>
                  <label>GitHub URL (optional)</label>
                  <input type="text" name="project_github" value="<?= e($project['github_url'] ?? '') ?>" placeholder="https://github.com/...">
                </div>
                <div>
                  <label>Live Demo URL (optional)</label>
                  <input type="text" name="project_demo" value="<?= e($project['demo_url'] ?? '') ?>" placeholder="https://...">
                </div>
              </div>

              <button type="submit" class="btn btn-primary btn-sm">Update Project</button>
            </form>

            <form method="post" style="display:inline-block">
              <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
              <input type="hidden" name="action" value="move_project">
              <input type="hidden" name="project_index" value="<?= (int)$pIdx ?>">
              <input type="hidden" name="direction" value="up">
              <button type="submit" class="btn btn-sm" style="background:var(--bg);color:var(--text);border-color:var(--border);" <?= $pIdx === 0 ? 'disabled' : '' ?>>Move Up</button>
            </form>
            <form method="post" style="display:inline-block">
              <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
              <input type="hidden" name="action" value="move_project">
              <input type="hidden" name="project_index" value="<?= (int)$pIdx ?>">
              <input type="hidden" name="direction" value="down">
              <button type="submit" class="btn btn-sm" style="background:var(--bg);color:var(--text);border-color:var(--border);" <?= $pIdx === count($data['projects']) - 1 ? 'disabled' : '' ?>>Move Down</button>
            </form>

            <form method="post" style="display:inline-block" onsubmit="return confirm('Delete this project?');">
              <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
              <input type="hidden" name="action" value="delete_project">
              <input type="hidden" name="project_index" value="<?= (int)$pIdx ?>">
              <button type="submit" class="btn btn-danger btn-sm">Delete Project</button>
            </form>

            <?php if (!empty($project['images'])): ?>
              <div class="thumb-grid">
                <?php foreach ($project['images'] as $iIdx => $img): ?>
                  <div class="thumb-card">
                    <img src="<?= e($img['src']) ?>" alt="<?= e($img['alt'] ?? '') ?>">
                    <form method="post">
                      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                      <input type="hidden" name="action" value="delete_project_image">
                      <input type="hidden" name="project_index" value="<?= (int)$pIdx ?>">
                      <input type="hidden" name="image_index" value="<?= (int)$iIdx ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" style="margin-top:1rem;">
              <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
              <input type="hidden" name="action" value="add_project_image">
              <input type="hidden" name="project_index" value="<?= (int)$pIdx ?>">
              <div class="grid-2">
                <div>
                  <label>Add Gallery Images (multiple allowed)</label>
                  <input type="file" name="project_images[]" accept="image/*" multiple required>
                </div>
                <div>
                  <label>Image Alt Text</label>
                  <input type="text" name="image_alt" placeholder="Describe the image(s)">
                </div>
                <div>
                  <label>Caption (optional)</label>
                  <input type="text" name="image_caption" placeholder="Optional caption">
                </div>
              </div>
              <button type="submit" class="btn btn-primary btn-sm">Upload Images</button>
            </form>

            <?php if (!empty($project['files'])): ?>
              <div style="margin-top:1rem;">
                <strong style="font-size:0.9rem;color:var(--muted);">Attached Files:</strong>
                <?php foreach ($project['files'] as $fIdx => $file): ?>
                  <div class="item-row">
                    <a href="<?= e($file['path']) ?>" target="_blank" download><?= e($file['name']) ?></a>
                    <form method="post" style="margin:0">
                      <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                      <input type="hidden" name="action" value="delete_project_file">
                      <input type="hidden" name="project_index" value="<?= (int)$pIdx ?>">
                      <input type="hidden" name="file_index" value="<?= (int)$fIdx ?>">
                      <button type="submit" class="btn btn-danger btn-sm">Remove</button>
                    </form>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>

            <form method="post" enctype="multipart/form-data" style="margin-top:1rem;">
              <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
              <input type="hidden" name="action" value="add_project_file">
              <input type="hidden" name="project_index" value="<?= (int)$pIdx ?>">
              <label>Attach Files (PDF, ZIP, DOC, TXT, etc. — multiple allowed)</label>
              <input type="file" name="project_files[]" multiple required>
              <button type="submit" class="btn btn-primary btn-sm">Upload Files</button>
            </form>
          </div>
        <?php endforeach; ?>

        <h3>Add New Project</h3>
        <form method="post" enctype="multipart/form-data">
          <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
          <input type="hidden" name="action" value="add_project">
          <div class="grid-2">
            <div>
              <label for="new_proj_title">Project Title</label>
              <input type="text" id="new_proj_title" name="project_title" required>
            </div>
            <div>
              <label for="new_proj_badge">Badge (optional)</label>
              <input type="text" id="new_proj_badge" name="project_badge" placeholder="e.g. Prototype">
            </div>
          </div>
          <label for="new_proj_desc">Description</label>
          <textarea id="new_proj_desc" name="project_desc" required></textarea>
          <div class="grid-2">
            <div>
              <label for="new_proj_github">GitHub URL (optional)</label>
              <input type="text" id="new_proj_github" name="project_github" placeholder="https://github.com/...">
            </div>
            <div>
              <label for="new_proj_demo">Live Demo URL (optional)</label>
              <input type="text" id="new_proj_demo" name="project_demo" placeholder="https://...">
            </div>
          </div>
          <div class="grid-2">
            <div>
              <label for="new_proj_img">Project Images (multiple allowed)</label>
              <input type="file" id="new_proj_img" name="project_images[]" accept="image/*" multiple>
            </div>
            <div>
              <label for="new_proj_alt">Image Alt Text</label>
              <input type="text" id="new_proj_alt" name="project_image_alt">
            </div>
          </div>
          <label for="new_proj_files">Project Files (PDF, ZIP, DOC, TXT, etc. — multiple allowed)</label>
          <input type="file" id="new_proj_files" name="project_files[]" multiple>
          <button type="submit" class="btn btn-primary">Add Project</button>
        </form>
      </section>

      <!-- Inbox (Messages) -->
      <section class="card">
        <h2>Inbox (<?= count($messages) ?>)</h2>
        <?php if (empty($messages)): ?>
          <p style="color:var(--muted);">No messages yet.</p>
        <?php else: ?>
          <?php foreach ($messages as $mIdx => $msg): ?>
            <div class="card" style="background:var(--bg-deep);margin-bottom:0.75rem;">
              <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.5rem;">
                <div>
                  <strong><?= e($msg['name'] ?? 'Visitor') ?></strong>
                  &lt;<a href="mailto:<?= e($msg['email'] ?? '') ?>"><?= e($msg['email'] ?? '') ?></a>&gt;
                </div>
                <span style="font-size:0.82rem;color:var(--muted);"><?= e($msg['date'] ?? '') ?></span>
              </div>
              <p style="margin:0.5rem 0;white-space:pre-wrap;"><?= e($msg['message'] ?? '') ?></p>
              <form method="post" style="margin:0">
                <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
                <input type="hidden" name="action" value="delete_message">
                <input type="hidden" name="message_index" value="<?= (int)$mIdx ?>">
                <button type="submit" class="btn btn-danger btn-sm">Delete</button>
              </form>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </section>

      <!-- Change Password -->
      <section class="card">
        <h2>Admin Account</h2>
        <form method="post" class="grid-2">
          <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
          <input type="hidden" name="action" value="change_password">
          <div>
            <label for="current_password">Current Password</label>
            <input type="password" id="current_password" name="current_password" required>
          </div>
          <div>
            <label for="new_password">New Password (min 6 chars)</label>
            <input type="password" id="new_password" name="new_password" required minlength="6">
          </div>
          <div>
            <button type="submit" class="btn btn-primary">Update Password</button>
          </div>
        </form>
      </section>

    <?php endif; ?>
  </main>
</body>
</html>
