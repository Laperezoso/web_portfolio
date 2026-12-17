<?php
declare(strict_types=1);

require_once __DIR__ . '/cms/helpers.php';

$data = load_portfolio();
$site = $data['site'] ?? [];
$hero = $data['hero'] ?? [];
$about = $data['about'] ?? [];
$skills = $data['skills'] ?? [];
$projects = $data['projects'] ?? [];
$contact = $data['contact'] ?? [];

$contactFlash = '';
$contactError = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'send_message') {
    if (!verify_csrf()) {
        $contactError = 'Security check failed. Please refresh and try again.';
    } else {
        $cName = trim((string)($_POST['name'] ?? ''));
        $cEmail = trim((string)($_POST['email'] ?? ''));
        $cMsg = trim((string)($_POST['message'] ?? ''));
        if ($cName === '' || !filter_var($cEmail, FILTER_VALIDATE_EMAIL) || $cMsg === '') {
            $contactError = 'Please provide a valid name, email, and message.';
        } else {
            $messages = load_messages();
            array_unshift($messages, [
                'name' => $cName,
                'email' => $cEmail,
                'message' => $cMsg,
                'date' => date('Y-m-d H:i:s'),
            ]);
            save_messages($messages);
            $contactFlash = 'Thank you! Your message has been sent.';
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
  <title><?= e($site['title'] ?? 'Portfolio') ?></title>
  <link rel="stylesheet" href="style.css?v=<?= filemtime(__DIR__ . '/style.css') ?>">
</head>
<body>
  <a class="skip-link" href="#main">Skip to content</a>

  <header class="site-header">
    <div class="container header-inner">
      <a class="brand" href="#home"><?= e($site['brand'] ?? 'RH') ?></a>
      <button type="button" class="nav-toggle" aria-label="Toggle navigation" aria-expanded="false" aria-controls="primary-nav">&#9776;</button>
      <nav id="primary-nav" aria-label="Primary">
        <ul class="nav-list">
          <li><a href="#home">Home</a></li>
          <li><a href="#about">About</a></li>
          <li><a href="#skills">Skills</a></li>
          <li><a href="#projects">Portfolio</a></li>
          <li><a href="#contact">Contact</a></li>
        </ul>
      </nav>
    </div>
  </header>

  <main id="main">
    <section id="home" class="hero">
      <div class="container hero-inner">
        <p class="hero-kicker"><?= e($hero['kicker'] ?? '') ?></p>
        <h1 class="hero-title"><?= e($hero['name'] ?? '') ?></h1>
        <p class="hero-subtitle"><?= e($hero['subtitle'] ?? '') ?></p>
        <a class="btn btn-outline" href="#projects"><?= e($hero['cta_text'] ?? 'View Portfolio') ?></a>
      </div>
    </section>

    <section id="about" class="section">
      <div class="container about-grid">
        <div class="about-photo-wrap">
          <img class="profile-photo" src="<?= e($about['photo'] ?? 'images/profile.jpg') ?>" alt="<?= e($about['photo_alt'] ?? '') ?>">
        </div>
        <div class="about-text">
          <h2 class="section-title-left">About Me</h2>
          <?php foreach ($about['paragraphs'] ?? [] as $para): ?>
            <p><?= e($para) ?></p>
          <?php endforeach; ?>
          <div class="btn-group">
            <a class="btn btn-solid" href="#projects">Portfolio</a>
            <a class="btn btn-outline" href="#contact">Contact Me</a>
            <?php if (!empty($about['cv_path'])): ?>
              <a class="btn btn-outline" href="<?= e($about['cv_path']) ?>" download>Download CV</a>
            <?php endif; ?>
          </div>
        </div>
      </div>
    </section>

    <section id="skills" class="section">
      <div class="container">
        <h2 class="section-title">Skills</h2>
        <ul class="skill-grid">
          <?php foreach (array_values($skills) as $idx => $skill): ?>
            <li class="skill-card">
              <div class="skill-card-top">
                <span class="skill-num"><?= sprintf('%02d', $idx + 1) ?></span>
                <span class="skill-badge">CORE</span>
              </div>
              <h3><?= e($skill['name'] ?? '') ?></h3>
              <p><?= e($skill['description'] ?? '') ?></p>
            </li>
          <?php endforeach; ?>
        </ul>
      </div>
    </section>

    <section id="projects" class="section">
      <div class="container">
        <h2 class="section-title">Portfolio</h2>

        <?php foreach ($projects as $project): ?>
          <article class="project-card">
            <?php if (!empty($project['badge'])): ?>
              <div class="project-header">
                <h3><?= e($project['title'] ?? '') ?></h3>
                <span class="badge"><?= e($project['badge']) ?></span>
              </div>
            <?php else: ?>
              <h3><?= e($project['title'] ?? '') ?></h3>
            <?php endif; ?>
            <p><?= e($project['description'] ?? '') ?></p>
            <?php if (!empty($project['github_url']) || !empty($project['demo_url'])): ?>
              <div class="project-links" style="margin-bottom:0.75rem;display:flex;gap:1rem;flex-wrap:wrap;">
                <?php if (!empty($project['github_url'])): ?>
                  <a href="<?= e($project['github_url']) ?>" target="_blank" rel="noopener noreferrer">GitHub &rarr;</a>
                <?php endif; ?>
                <?php if (!empty($project['demo_url'])): ?>
                  <a href="<?= e($project['demo_url']) ?>" target="_blank" rel="noopener noreferrer">Live Demo &rarr;</a>
                <?php endif; ?>
              </div>
            <?php endif; ?>
            <?php if (!empty($project['images'])): ?>
              <div class="project-gallery">
                <?php foreach ($project['images'] as $img): ?>
                  <figure>
                    <img src="<?= e($img['src'] ?? '') ?>" alt="<?= e($img['alt'] ?? '') ?>" loading="lazy">
                    <?php if (!empty($img['caption'])): ?>
                      <figcaption><?= e($img['caption']) ?></figcaption>
                    <?php endif; ?>
                  </figure>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
            <?php if (!empty($project['files'])): ?>
              <div class="project-files" style="margin-top: 1rem;">
                <strong>Files:</strong>
                <?php foreach ($project['files'] as $fIdx => $file): ?>
                  <?php if ($fIdx > 0): ?> &middot; <?php endif; ?>
                  <a href="<?= e($file['path'] ?? '') ?>" download><?= e($file['name'] ?? 'Download') ?></a>
                <?php endforeach; ?>
              </div>
            <?php endif; ?>
          </article>
        <?php endforeach; ?>
      </div>
    </section>

    <section id="contact" class="section">
      <div class="container contact-box">
        <p class="contact-kicker">GET IN TOUCH</p>
        <h2 class="contact-headline">Let's build <span>something great.</span></h2>
        <p>
          Email: <a href="mailto:<?= e($contact['email'] ?? '') ?>"><?= e($contact['email'] ?? '') ?></a>
          <?php if (!empty($contact['github'])): ?>
            &nbsp;|&nbsp; GitHub: <a href="<?= e($contact['github']) ?>" target="_blank" rel="noopener noreferrer"><?= e($contact['github']) ?></a>
          <?php endif; ?>
        </p>
        <?php if ($contactFlash !== ''): ?>
          <p class="form-feedback form-success"><?= e($contactFlash) ?></p>
        <?php endif; ?>
        <?php if ($contactError !== ''): ?>
          <p class="form-feedback form-error"><?= e($contactError) ?></p>
        <?php endif; ?>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container">
      <p>&copy; <span id="year"></span> <?= e($site['footer_name'] ?? '') ?></p>
    </div>
  </footer>

  <div id="lightbox" class="lightbox" role="dialog" aria-modal="true" aria-label="Image preview" hidden>
    <button type="button" class="lightbox-close" aria-label="Close">&times;</button>
    <button type="button" class="lightbox-nav lightbox-prev" aria-label="Previous image">&#10094;</button>
    <img id="lightbox-img" src="" alt="">
    <button type="button" class="lightbox-nav lightbox-next" aria-label="Next image">&#10095;</button>
  </div>

  <script>
    document.getElementById("year").textContent = new Date().getFullYear();

    (function () {
      const toggle = document.querySelector(".nav-toggle");
      const nav = document.getElementById("primary-nav");
      if (toggle && nav) {
        toggle.addEventListener("click", () => {
          const expanded = toggle.getAttribute("aria-expanded") === "true";
          toggle.setAttribute("aria-expanded", String(!expanded));
          nav.classList.toggle("is-open", !expanded);
        });
        nav.querySelectorAll("a").forEach((link) => {
          link.addEventListener("click", () => {
            toggle.setAttribute("aria-expanded", "false");
            nav.classList.remove("is-open");
          });
        });
      }
    })();

    (function () {
      const lightbox = document.getElementById("lightbox");
      const lightboxImg = document.getElementById("lightbox-img");
      const closeBtn = lightbox.querySelector(".lightbox-close");
      const prevBtn = lightbox.querySelector(".lightbox-prev");
      const nextBtn = lightbox.querySelector(".lightbox-next");
      const images = Array.from(document.querySelectorAll(".profile-photo, .project-gallery img"));
      let currentIndex = 0;

      function showImage(index) {
        currentIndex = (index + images.length) % images.length;
        const img = images[currentIndex];
        lightboxImg.src = img.src;
        lightboxImg.alt = img.alt;
      }

      function openLightbox(index) {
        showImage(index);
        lightbox.hidden = false;
        closeBtn.focus();
      }

      function closeLightbox() {
        lightbox.hidden = true;
        lightboxImg.src = "";
      }

      images.forEach((img, index) => {
        img.tabIndex = 0;
        img.addEventListener("click", () => openLightbox(index));
        img.addEventListener("keydown", (e) => {
          if (e.key === "Enter" || e.key === " ") {
            e.preventDefault();
            openLightbox(index);
          }
        });
      });

      closeBtn.addEventListener("click", closeLightbox);
      prevBtn.addEventListener("click", () => showImage(currentIndex - 1));
      nextBtn.addEventListener("click", () => showImage(currentIndex + 1));

      lightbox.addEventListener("click", (e) => {
        if (e.target === lightbox) closeLightbox();
      });

      document.addEventListener("keydown", (e) => {
        if (lightbox.hidden) return;
        if (e.key === "Escape") closeLightbox();
        if (e.key === "ArrowLeft") showImage(currentIndex - 1);
        if (e.key === "ArrowRight") showImage(currentIndex + 1);
      });
    })();

    (function () {
      const targets = document.querySelectorAll(".section .container > h2, .about-grid, .skill-card, .project-card, .contact-form");
      if (!("IntersectionObserver" in window)) return;
      targets.forEach((el) => el.classList.add("reveal"));
      const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
          entry.target.classList.toggle("is-visible", entry.isIntersecting);
        });
      }, { threshold: 0.12 });
      targets.forEach((el) => observer.observe(el));
    })();

    (function () {
      const chips = document.querySelectorAll(".topic-chip");
      const subjectInput = document.querySelector('input[name="subject"]');
      if (chips.length && subjectInput) {
        chips.forEach((chip) => {
          chip.addEventListener("click", () => {
            chips.forEach((c) => c.classList.remove("is-active"));
            chip.classList.add("is-active");
            subjectInput.value = chip.dataset.topic || "";
          });
        });
      }
    })();
  </script>

  <button type="button" id="open-contact-modal" class="floating-cta" aria-label="Let's build together">
    <img src="<?= e($about['photo'] ?? 'images/profile.jpg') ?>" alt="" width="28" height="28">
    <span>LET'S BUILD TOGETHER &rarr;</span>
  </button>

  <div id="contact-modal" class="contact-modal" hidden role="dialog" aria-modal="true" aria-labelledby="contact-modal-title">
    <div class="contact-modal-card">
      <button type="button" id="close-contact-modal" class="contact-modal-close" aria-label="Close">&times;</button>
      <p class="contact-kicker">CONTACT</p>
      <h2 id="contact-modal-title" class="contact-headline" style="font-size:1.75rem;">Let's build <span>together.</span></h2>
      <form method="post" action="#contact" class="contact-form">
        <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
        <input type="hidden" name="action" value="send_message">
        <div class="form-row">
          <input type="text" name="name" placeholder="Your Name" required>
          <input type="email" name="email" placeholder="Your Email" required>
        </div>
        <input type="text" name="subject" placeholder="Subject (optional)" value="Project">
        <textarea name="message" rows="4" placeholder="Your Message" required></textarea>
        <button type="submit" class="btn btn-solid">Send Message</button>
      </form>
    </div>
  </div>

  <script>
    (function () {
      const openBtn = document.getElementById("open-contact-modal");
      const closeBtn = document.getElementById("close-contact-modal");
      const modal = document.getElementById("contact-modal");
      if (!openBtn || !closeBtn || !modal) return;
      const close = () => { modal.hidden = true; };
      openBtn.addEventListener("click", () => { modal.hidden = false; });
      closeBtn.addEventListener("click", close);
      modal.addEventListener("click", (e) => { if (e.target === modal) close(); });
      document.addEventListener("keydown", (e) => { if (e.key === "Escape" && !modal.hidden) close(); });
    })();
  </script>
</body>
</html>
