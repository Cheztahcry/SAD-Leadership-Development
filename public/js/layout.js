(function () {
  var feedbackBackdrop = document.getElementById('feedbackBackdrop');
  var feedbackForm = document.getElementById('feedbackForm');
  var openFeedback = document.getElementById('openFeedback');
  var closeFeedback = document.getElementById('closeFeedback');
  var feedbackMessage = document.getElementById('feedbackMessage');
  var feedbackWordCount = document.getElementById('feedbackWordCount');
  var feedbackStatus = document.getElementById('feedbackStatus');
  var feedbackSubmit = document.getElementById('feedbackSubmit');
  var lastFocusedElement = null;

  function ensureAppDialog() {
    var dialog = document.getElementById('appNoticeDialog');
    if (dialog) return dialog;
    dialog = document.createElement('dialog');
    dialog.id = 'appNoticeDialog';
    dialog.className = 'app-notice-dialog';
    dialog.innerHTML = '<h2 class="app-notice-title"></h2><p class="app-notice-message"></p><div class="app-notice-actions"><button type="button" class="btn ghost app-notice-cancel">Cancel</button><button type="button" class="btn app-notice-confirm">OK</button></div>';
    document.body.appendChild(dialog);
    return dialog;
  }

  function openAppDialog(message, title, confirmMode, confirmLabel) {
    var dialog = ensureAppDialog();
    var cancelButton = dialog.querySelector('.app-notice-cancel');
    var confirmButton = dialog.querySelector('.app-notice-confirm');
    dialog.querySelector('.app-notice-title').textContent = title || 'Notice';
    dialog.querySelector('.app-notice-message').textContent = message || '';
    cancelButton.hidden = !confirmMode;
    confirmButton.textContent = confirmLabel || 'OK';
    if (typeof dialog.showModal !== 'function') {
      return Promise.resolve(confirmMode ? window.confirm(message) : (window.alert(message), true));
    }
    return new Promise(function (resolve) {
      function onClose() {
        dialog.removeEventListener('close', onClose);
        resolve(dialog.returnValue === 'confirm');
      }
      dialog.addEventListener('close', onClose);
      cancelButton.onclick = function () { dialog.close('cancel'); };
      confirmButton.onclick = function () { dialog.close('confirm'); };
      dialog.showModal();
    });
  }

  window.showAppModal = function (message, title) {
    return openAppDialog(message, title, false, 'OK');
  };
  window.confirmAppModal = function (message, title, confirmLabel) {
    return openAppDialog(message, title, true, confirmLabel || 'Delete');
  };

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
      window.setTimeout(function () {
        feedbackForm.querySelector('[name="surname"]').focus();
      }, 0);
    } else if (lastFocusedElement) {
      lastFocusedElement.focus();
    }
  }

  if (openFeedback) openFeedback.addEventListener('click', function () { toggleFeedback(true); });
  if (closeFeedback) closeFeedback.addEventListener('click', function () { toggleFeedback(false); });
  if (feedbackBackdrop) {
    feedbackBackdrop.addEventListener('click', function (event) {
      if (event.target === feedbackBackdrop) toggleFeedback(false);
    });
  }
  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape' && feedbackBackdrop && !feedbackBackdrop.hidden) toggleFeedback(false);
  });
  if (feedbackMessage) {
    feedbackMessage.addEventListener('input', function () {
      var words = countWords(feedbackMessage.value);
      feedbackWordCount.textContent = words + ' / 500 words';
      feedbackWordCount.classList.toggle('over-limit', words > 500);
    });
  }
  if (feedbackForm) {
    feedbackForm.addEventListener('submit', async function (event) {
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
        var response = await fetch('/api.php/feedback/create', {
          method: 'POST',
          body: new FormData(feedbackForm),
          headers: { Accept: 'application/json' }
        });
        var result = await response.json();
        if (!response.ok || !result.success) throw new Error(result.message || 'Unable to send feedback.');
        feedbackForm.reset();
        feedbackWordCount.textContent = '0 / 500 words';
        feedbackWordCount.classList.remove('over-limit');
        feedbackStatus.textContent = result.message;
        feedbackStatus.className = 'feedback-status success';
        window.dispatchEvent(new CustomEvent('feedback:created'));
        
      } catch (error) {
        feedbackStatus.textContent = error.message || 'Unable to send feedback. Please try again.';
        feedbackStatus.className = 'feedback-status error';
      } finally {
        feedbackSubmit.disabled = false;
        feedbackSubmit.textContent = 'Send Feedback';
      }
    });
  }

  var b = document.getElementById('menuBtn'),
    s = document.getElementById('scrim'),
    body = document.body;

  function toggle(open) {
    body.classList.toggle('nav-open', open);
  }
  if (b) b.addEventListener('click', function () { toggle(!body.classList.contains('nav-open')); });
  if (s) s.addEventListener('click', function () { toggle(false); });

  var search = document.getElementById('globalSearch');
  if (search) {
    search.addEventListener('keydown', function (event) {
      if (event.key !== 'Enter' || !search.value.trim()) return;
      var query = search.value.trim().toLowerCase();
      var targets = Array.prototype.slice.call(document.querySelectorAll('main section, main article, main .card'));
      var match = targets.find(function (item) {
        return item.textContent.toLowerCase().includes(query);
      });
      if (match) {
        event.preventDefault();
        match.scrollIntoView({ behavior: 'smooth', block: 'center' });
        match.setAttribute('tabindex', '-1');
        match.focus({ preventScroll: true });
        return;
      }
      var link = Array.prototype.slice.call(document.querySelectorAll('.sidebar nav a, .quick-access a')).find(function (item) {
        return item.textContent.toLowerCase().includes(query);
      });
      if (link) window.location.href = link.href;
    });
  }

  function showToast(message) {
    var container = document.getElementById('toastContainer');
    var toast = document.createElement('div');
    toast.className = 'toast toast-error';
    toast.innerHTML =
      '<span class="toast-icon">!</span><div><strong>Invalid character</strong><small>' +
      message +
      '</small></div><button type="button" aria-label="Close notification">&times;</button>';
    container.appendChild(toast);
    toast.querySelector('button').addEventListener('click', function () { toast.remove(); });
    setTimeout(function () {
      toast.classList.add('toast-hide');
      setTimeout(function () { toast.remove(); }, 250);
    }, 4000);
  }

  document
    .querySelectorAll('input[name="surname"], input[name="last_name"], input[name="firstname"], input[name="middle_name"], input[name="network_leader"], input[name="name"], input[id="student-name"]')
    .forEach(function (input) {
      input.setAttribute('pattern', "[A-Za-zÀ-ÖØ-öø-ÿñÑ .'-]+");
      input.setAttribute('title', 'Only letters, spaces, apostrophes, periods, and hyphens are allowed');

      input.addEventListener('beforeinput', function (event) {
        if (!event.data) return;
        if (!/^[A-Za-zÀ-ÖØ-öø-ÿñÑ .'-]+$/u.test(event.data)) {
          event.preventDefault();
          showToast('Only letters, spaces, apostrophes, periods, and hyphens are allowed.');
        }
      });

      input.addEventListener('paste', function (event) {
        var text = (event.clipboardData || window.clipboardData).getData('text');
        if (!/^[A-Za-zÀ-ÖØ-öø-ÿñÑ .'-]*$/u.test(text)) {
          event.preventDefault();
          showToast('Pasted text contains unsupported characters.');
        }
      });

      input.addEventListener('invalid', function () {
        showToast('Please enter a valid name using letters only.');
      });

      input.addEventListener('input', function () {
        var cleaned = input.value.replace(/[^A-Za-zÀ-ÖØ-öø-ÿñÑ .'-]/gu, '');
        if (cleaned !== input.value) {
          input.value = cleaned;
          input.setAttribute('aria-invalid', 'true');
          showToast('Numbers and unsupported symbols are not allowed in name fields.');
          setTimeout(function () {
            input.removeAttribute('aria-invalid');
          }, 1500);
        }
      });
    });
})();