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
        <label class="field"><span>Surname</span><input type="text" name="surname" required maxlength="80" autocomplete="family-name"></label>
        <label class="field"><span>Last name</span><input type="text" name="last_name" required maxlength="80" autocomplete="additional-name"></label>
      </div>
      <label class="field"><span>Feedback type</span><select name="type" required><option value="">Select one</option><option value="Suggestion">Suggestion</option><option value="Complaint">Complaint</option><option value="Feedback">Feedback</option><option value="Request">Request</option></select></label>
      <label class="field"><span>Section</span><select name="section" required><option value="">Select a section</option><option value="Home Page">Home Page</option><option value="Registration Page">Registration Page</option><option value="Leadership Development Page">Leadership Development Page</option></select></label>
      <label class="field"><span>Message</span><textarea name="message" id="feedbackMessage" rows="5" required placeholder="Write your suggestion, complaint, or feedback (up to 500 words)."></textarea><small class="feedback-word-count" id="feedbackWordCount">0 / 500 words</small></label>
      <label class="field"><span>Photo attachment <small>(optional, JPG, PNG, or WebP, up to 5 MB)</small></span><input type="file" name="photo" accept="image/jpeg,image/png,image/webp"></label>
      <p class="feedback-status" id="feedbackStatus" role="status" aria-live="polite"></p>
      <button type="submit" class="btn feedback-submit" id="feedbackSubmit">Send Feedback</button>
    </form>
  </section>
</div>
<script src="/js/app.js"></script>
<script src="/js/layout.js?v=<?= filemtime(__DIR__ . '/../js/layout.js') ?>"></script>
</body>

</html>