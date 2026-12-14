</main>
<footer class="foot">&copy; <?= date('Y') ?> <?= h(CHURCH_NAME) ?> <span aria-hidden="true">·</span> Member and Leadership Development Portal</footer>
</div>
</div>
<div class="toast-container" id="toastContainer" aria-live="polite" aria-atomic="true"></div>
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
  (function() {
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
    function showFeedbackForm() {
      feedbackThankYou.hidden = true;
      feedbackForm.hidden = false;
      feedbackTitle.textContent = 'Send Feedback';
      feedbackDescription.textContent = 'Tell us about a suggestion, complaint, request, or other feedback.';
    }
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

    var b = document.getElementById('menuBtn'),
      s = document.getElementById('scrim'),
      body = document.body;

    function toggle(open) {
      body.classList.toggle('nav-open', open);
    }
    if (b) b.addEventListener('click', function() {
      toggle(!body.classList.contains('nav-open'));
    });
    if (s) s.addEventListener('click', function() {
      toggle(false);
    });

    var search = document.getElementById('globalSearch');
    if (search) search.addEventListener('keydown', function(event) {
      if (event.key !== 'Enter' || !search.value.trim()) return;
      var query = search.value.trim().toLowerCase();
      var targets = Array.prototype.slice.call(document.querySelectorAll('main section, main article, main .card'));
      var match = targets.find(function(item) {
        return item.textContent.toLowerCase().includes(query);
      });
      if (match) {
        event.preventDefault();
        match.scrollIntoView({
          behavior: 'smooth',
          block: 'center'
        });
        match.setAttribute('tabindex', '-1');
        match.focus({
          preventScroll: true
        });
        return;
      }
      var link = Array.prototype.slice.call(document.querySelectorAll('.sidebar nav a, .quick-access a')).find(function(item) {
        return item.textContent.toLowerCase().includes(query);
      });
      if (link) window.location.href = link.href;
    });

    function showToast(message, title) {
      var container = document.getElementById('toastContainer');
      var toast = document.createElement('div');
      toast.className = 'toast toast-error';
      toast.innerHTML = '<span class="toast-icon">!</span><div><strong>' + (title || 'Invalid character') + '</strong><small>' + message + '</small></div><button type="button" aria-label="Close notification">&times;</button>';
      container.appendChild(toast);
      toast.querySelector('button').addEventListener('click', function() {
        toast.remove();
      });
      setTimeout(function() {
        toast.classList.add('toast-hide');
        setTimeout(function() {
          toast.remove();
        }, 250);
      }, 4000);
    }

  document.querySelectorAll('input[name="surname"], input[name="firstname"], input[name="middle_name"], input[name="network_leader"], input[name="name"], input[id="student-name"]').forEach(function(input) {
      input.setAttribute('pattern', "[A-Za-zÀ-ÖØ-öø-ÿñÑ .'-]+");
      input.setAttribute('title', 'Only letters, spaces, apostrophes, periods, and hyphens are allowed');

      input.addEventListener('beforeinput', function(event) {
        if (!event.data) return;
        if (!/^[A-Za-zÀ-ÖØ-öø-ÿñÑ .'-]+$/u.test(event.data)) {
          event.preventDefault();
          showToast('Only letters, spaces, apostrophes, periods, and hyphens are allowed.');
        }
      });

      input.addEventListener('paste', function(event) {
        var text = (event.clipboardData || window.clipboardData).getData('text');
        if (!/^[A-Za-zÀ-ÖØ-öø-ÿñÑ .'-]*$/u.test(text)) {
          event.preventDefault();
          showToast('Pasted text contains unsupported characters.');
        }
      });

      input.addEventListener('invalid', function() {
        showToast('Please enter a valid name using letters only.');
      });

      input.addEventListener('input', function() {
        var cleaned = input.value.replace(/[^A-Za-zÀ-ÖØ-öø-ÿñÑ .'-]/gu, '');
        if (cleaned !== input.value) {
          input.value = cleaned;
          input.setAttribute('aria-invalid', 'true');
          showToast('Numbers and unsupported symbols are not allowed in name fields.');
          setTimeout(function() {
            input.removeAttribute('aria-invalid');
          }, 1500);
        }
      });
    });

    var phoneInput = document.getElementById('phone');
    if (phoneInput) {
      phoneInput.addEventListener('beforeinput', function(event) {
        if (event.data && /[^0-9]/.test(event.data)) {
          event.preventDefault();
          showToast('Phone number must contain numbers only.', 'Invalid phone number');
        }
      });
      phoneInput.addEventListener('paste', function(event) {
        var pasted = (event.clipboardData || window.clipboardData).getData('text');
        if (/[^0-9]/.test(pasted)) {
          event.preventDefault();
          showToast('Phone number must contain numbers only.', 'Invalid phone number');
        }
      });
      phoneInput.addEventListener('invalid', function() {
        if (phoneInput.validity.patternMismatch) showToast('Enter exactly 11 digits, using numbers only.', 'Invalid phone number');
      });
    }
  })();
</script>
</body>

</html>
