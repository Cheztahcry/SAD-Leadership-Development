<?php

require_once __DIR__ . '/functions.php';
$active = $active ?? '';
$subtitle = $subtitle ?? 'Welcome to ' . CHURCH_NAME;
$nav = [
  'home'       => ['index.php', 'Home', '<path d="M3 11l9-8 9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>'],
  'register'   => ['register.php', 'Register', '<circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-7 7-7s7 3 7 7M19 8v6M16 11h6"/>'],
];
if (is_admin()) $nav['admin'] = ['admin.php', 'Admin Dashboard', '<rect x="3" y="3" width="8" height="8" rx="1"/><rect x="13" y="3" width="8" height="5" rx="1"/><rect x="13" y="11" width="8" height="10" rx="1"/><rect x="3" y="14" width="8" height="7" rx="1"/>'];
$nav['leadership'] = ['leadership.php', 'Leadership Development', '<path d="M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7z"/><path d="M9 12l2 2 4-4"/>'];
if (empty($_SESSION['feedback_csrf'])) $_SESSION['feedback_csrf'] = bin2hex(random_bytes(32));
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= h($page_title ?? 'Home') ?> · <?= h(CHURCH_NAME) ?></title>
  <link rel="icon" href="assets/church-logo.png">
  <link rel="stylesheet" href="assets/style.css">
</head>

<body class="<?= h($bodyClass ?? '') ?>">
  <div class="app">
    <aside class="sidebar" id="sidebar">
      <a class="brand" href="index.php">
        <img src="assets/church-logo.png" alt="Church logo">
        <span><strong>Solwin Harvest</strong><small>Ministry Inc.</small></span>
      </a>
      <nav>
        <?php foreach ($nav as $key => [$href, $label, $icon]): ?>
          <a href="<?= $href ?>" class="<?= $active === $key ? 'active' : '' ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><?= $icon ?></svg>
            <?= h($label) ?>
          </a>
        <?php endforeach; ?>
        <button class="feedback-nav-button" type="button" id="openFeedback"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z"/></svg>Feedback</button>
      </nav>

      <div class="side-foot">
        <?php if (is_admin()): ?>
          <div class="who"><span class="avatar">A</span><span><strong>Administrator</strong><small>Signed in</small></span></div>
          <a class="btn ghost small" href="admin-login.php?logout=1">Sign out</a>
        <?php else: ?>
          <p>Church staff?</p>
          <a class="btn gold small" href="admin-login.php">Admin Sign-In</a>
        <?php endif; ?>
      </div>
    </aside>
    <div class="scrim" id="scrim"></div>

    <div class="main">
      <header class="topbar">
        <button class="menu-btn" id="menuBtn" aria-label="Open menu"><span></span><span></span><span></span></button>
        <div class="titles">
          <h1><?= h($page_title ?? 'Home') ?></h1>
          <p><?= h($subtitle) ?></p>
        </div>
      </header>
      <main class="content">
        <?php if ($flash && $flash[0] === 'modal' && empty($suppressFlash)): ?>
          <dialog class="action-notice" id="actionNotice" aria-labelledby="actionNoticeTitle">
            <small class="eyebrow">Success</small>
            <h2 id="actionNoticeTitle"><?= h($flash[1]) ?></h2>
            <button type="button" class="btn" id="closeActionNotice">Close</button>
          </dialog>
          <script>
            (function() {
              var notice = document.getElementById('actionNotice');
              notice.showModal();
              document.getElementById('closeActionNotice').addEventListener('click', function() { notice.close(); });
              notice.addEventListener('click', function(event) { if (event.target === notice) notice.close(); });
            })();
          </script>
        <?php elseif ($flash && empty($suppressFlash)): ?><div class="alert <?= h($flash[0]) ?>"><?= h($flash[1]) ?></div><?php endif; ?>
