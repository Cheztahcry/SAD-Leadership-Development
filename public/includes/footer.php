</main>
<footer class="foot">&copy; <?= date('Y') ?> <?= h(CHURCH_NAME) ?> <span aria-hidden="true">·</span> Member and Leadership Development Portal</footer>
</div>
</div>
<div class="toast-container" id="toastContainer" aria-live="polite" aria-atomic="true"></div>
<script>
  (function() {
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
