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
  <div class="feedback-backdrop" id="feedbackBackdrop" hidden>
    <section class="feedback-dialog" role="dialog" aria-modal="true" aria-labelledby="feedbackTitle" aria-describedby="feedbackDescription">
      <div class="feedback-dialog-heading">
        <div><small>WE VALUE YOUR VOICE</small><h2 id="feedbackTitle">Send Feedback</h2><p id="feedbackDescription">Tell us about a suggestion, complaint, request, or other feedback.</p></div>
        <button type="button" class="feedback-close" id="closeFeedback" aria-label="Close feedback form">&times;</button>
      </div>
      <form id="feedbackForm" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['feedback_csrf'] ?? '') ?>">
        <div class="feedback-name-grid">
          <label class="field"><span>Firstname</span><input type="text" name="firstname" required maxlength="80" autocomplete="given-name"></label>
          <label class="field"><span>Surname</span><input type="text" name="surname" required maxlength="80" autocomplete="family-name"></label>
        </div>
        <label class="field"><span>Email address</span><input type="email" name="email" required maxlength="254" autocomplete="email" placeholder="you@example.com"></label>
        <label class="field"><span>Feedback type</span><select name="type" required><option value="">Select one</option><option value="Suggestion">Suggestion</option><option value="Complaint">Complaint</option><option value="Feedback">Feedback</option><option value="Request">Request</option></select></label>
        <label class="field"><span>Section</span><select name="section" required><option value="">Select a section</option><option value="Home Page">Home Page</option><option value="Registration Page">Registration Page</option><option value="Leadership Development Page">Leadership Development Page</option></select></label>
        <label class="field"><span>Message</span><textarea name="message" id="feedbackMessage" rows="5" required placeholder="Write your suggestion, complaint, or feedback (up to 500 words)."></textarea><small class="feedback-word-count" id="feedbackWordCount">0 / 500 words</small></label>
        <label class="field"><span>Photo attachment <small>(optional, JPG, PNG, or WebP, up to 5 MB)</small></span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
        <p class="feedback-status" id="feedbackStatus" role="status" aria-live="polite"></p>
        <button type="submit" class="btn feedback-submit" id="feedbackSubmit">Send Feedback</button>
      </form>
      <div class="feedback-thank-you" id="feedbackThankYou" role="status" aria-live="polite" hidden>
        <p>Thank you for your feedback. The admin can contact you at the email address you provided with an update.</p>
        <button type="button" class="btn" id="writeAnotherFeedback">Write another feedback</button>
      </div>
    </section>
  </div>
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      var feedbackBackdrop = document.getElementById('feedbackBackdrop');
      var feedbackForm = document.getElementById('feedbackForm');
      var openFeedback = document.getElementById('openFeedback');
      var closeFeedback = document.getElementById('closeFeedback');
      var feedbackMessage = document.getElementById('feedbackMessage');
      var feedbackWordCount = document.getElementById('feedbackWordCount');
      var feedbackStatus = document.getElementById('feedbackStatus');
      var feedbackSubmit = document.getElementById('feedbackSubmit');
      var feedbackThankYou = document.getElementById('feedbackThankYou');
      var feedbackTitle = document.getElementById('feedbackTitle');
      var feedbackDescription = document.getElementById('feedbackDescription');
      var writeAnotherFeedback = document.getElementById('writeAnotherFeedback');
      var lastFocusedElement = null;

      function countWords(value) {
        var trimmed = value.trim();
        return trimmed ? trimmed.split(/\s+/).length : 0;
      }

      function showFeedbackForm() {
        feedbackThankYou.hidden = true;
        feedbackForm.hidden = false;
        feedbackTitle.textContent = 'Send Feedback';
        feedbackDescription.textContent = 'Tell us about a suggestion, complaint, request, or other feedback.';
      }

      function toggleFeedback(open) {
        feedbackBackdrop.hidden = !open;
        document.body.classList.toggle('feedback-open', open);
        if (open) {
          lastFocusedElement = document.activeElement;
          feedbackStatus.textContent = '';
          if (!feedbackThankYou.hidden) showFeedbackForm();
          window.setTimeout(function() { feedbackForm.querySelector('[name="firstname"]').focus(); }, 0);
        } else if (lastFocusedElement) {
          lastFocusedElement.focus();
        }
      }

      if (openFeedback) openFeedback.addEventListener('click', function() { toggleFeedback(true); });
      if (closeFeedback) closeFeedback.addEventListener('click', function() { toggleFeedback(false); });
      if (writeAnotherFeedback) writeAnotherFeedback.addEventListener('click', function() {
        feedbackForm.reset();
        feedbackWordCount.textContent = '0 / 500 words';
        feedbackWordCount.classList.remove('over-limit');
        feedbackStatus.textContent = '';
        showFeedbackForm();
        feedbackForm.querySelector('[name="firstname"]').focus();
      });
      if (feedbackBackdrop) feedbackBackdrop.addEventListener('click', function(event) {
        if (event.target === feedbackBackdrop) toggleFeedback(false);
      });
      document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape' && feedbackBackdrop && !feedbackBackdrop.hidden) toggleFeedback(false);
      });
      if (feedbackMessage) feedbackMessage.addEventListener('input', function() {
        var words = countWords(feedbackMessage.value);
        feedbackWordCount.textContent = words + ' / 500 words';
        feedbackWordCount.classList.toggle('over-limit', words > 500);
      });
      if (feedbackForm) feedbackForm.addEventListener('submit', async function(event) {
        event.preventDefault();
        var words = countWords(feedbackMessage.value);
        feedbackWordCount.textContent = words + ' / 500 words';
        feedbackWordCount.classList.toggle('over-limit', words > 500);
        if (words > 500) {
          feedbackStatus.textContent = 'Please keep your message within 500 words.';
          feedbackStatus.className = 'feedback-status error';
          feedbackMessage.focus();
          return;
        }
        feedbackSubmit.disabled = true;
        feedbackSubmit.textContent = 'Sending...';
        feedbackStatus.textContent = '';
        try {
          var response = await fetch('feedback.php', { method: 'POST', body: new FormData(feedbackForm), headers: { 'Accept': 'application/json' } });
          var result = await response.json();
          if (!response.ok || !result.success) throw new Error(result.message || 'Unable to send feedback.');
          feedbackForm.reset();
          feedbackWordCount.textContent = '0 / 500 words';
          feedbackWordCount.classList.remove('over-limit');
          feedbackTitle.textContent = 'Thank You!';
          feedbackDescription.textContent = 'Your feedback has been received.';
          feedbackForm.hidden = true;
          feedbackThankYou.hidden = false;
          writeAnotherFeedback.focus();
        } catch (error) {
          feedbackStatus.textContent = error.message || 'Unable to send feedback. Please try again.';
          feedbackStatus.className = 'feedback-status error';
        } finally {
          feedbackSubmit.disabled = false;
          feedbackSubmit.textContent = 'Send Feedback';
        }
      });
    });
  </script>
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
