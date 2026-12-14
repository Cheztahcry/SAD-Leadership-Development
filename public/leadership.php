<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool
    {
        // Temporarily enabled while admin login/signup UI is deferred
        return (bool)($_SESSION['is_admin'] ?? $_SESSION['admin_id'] ?? true);
    }
}

$page_title = 'Leadership Development';
$active     = 'leadership';
$subtitle   = is_admin()
    ? 'Leadership Development student register, batches, and class sessions'
    : 'View the scheduled Leadership Development classes';

include __DIR__ . '/includes/header.php';
?>

<section class="dashboard-folder-home" id="leadership-folders" aria-labelledby="leadershipFolderTitle">
  <div class="folder-section-heading">
    <div>
      <small>LEADERSHIP DEVELOPMENT</small>
      <h2 id="leadershipFolderTitle">Leadership Development folders</h2>
      <p>Choose a folder to view and manage its records.</p>
    </div>
  </div>
  <nav class="ld-folders" aria-label="Leadership Development folders">
    <?php if (is_admin()): ?>
      <a class="ld-folder folder-enroll" href="#enroll-student">
        <span class="ld-folder-icon">＋</span>
        <strong>Enroll a Student</strong>
        <small>Add a student and assign a batch</small>
        <span class="ld-folder-meta">Enrollment</span>
        <span class="ld-folder-arrow" aria-hidden="true">→</span>
      </a>
      <a class="ld-folder folder-manage" href="#ld-setup">
        <span class="ld-folder-icon">⚙</span>
        <strong>Batches, Facilitators &amp; Lessons</strong>
        <small>Manage batches, teachers, network leaders, and lessons</small>
        <span class="ld-folder-meta" id="folderBatchCount">0 batches</span>
        <span class="ld-folder-arrow" aria-hidden="true">→</span>
      </a>
      <a class="ld-folder folder-manage" href="class-sessions.php">
        <span class="ld-folder-icon">▦</span>
        <strong>Class Session Management</strong>
        <small>Create sessions and record class attendance</small>
        <span class="ld-folder-meta">Sessions</span>
        <span class="ld-folder-arrow" aria-hidden="true">→</span>
      </a>
    <?php endif; ?>
    <a class="ld-folder folder-register" href="#student-register">
      <span class="ld-folder-icon">▤</span>
      <strong>Register of Students for Leadership Development</strong>
      <small>Browse students and their assigned batches</small>
      <span class="ld-folder-meta" id="folderStudentCount">0 students</span>
      <span class="ld-folder-arrow" aria-hidden="true">→</span>
    </a>
    <a class="ld-folder folder-schedule" href="#scheduled-sessions">
      <span class="ld-folder-icon">✓</span>
      <strong>Scheduled Class Sessions</strong>
      <small>Find lesson schedule, teacher, and batch</small>
      <span class="ld-folder-meta" id="folderSessionCount">0 sessions</span>
      <span class="ld-folder-arrow" aria-hidden="true">→</span>
    </a>
  </nav>
</section>

<div class="dashboard-folder-toolbar" id="leadershipFolderToolbar" hidden>
  <a class="btn ghost small" href="#leadership-folders">← All folders</a>
  <span id="activeLeadershipFolderName"></span>
</div>

<?php if (is_admin()): ?>
  <section class="admin-grid">
    <div class="card" id="enroll-student" data-folder-name="Enroll a Student">
      <h2>Enroll a Student</h2>
      <p class="hint enrollment-intro">Select one or more registered users to assign to the selected batch.</p>
      <form id="enroll-student-form" class="enrollment-form">
        <div class="enrollment-selection-panel">
          <div class="field enrollment-search-field">
            <label for="member-list-search">Search registered users</label>
            <input type="search" id="member-list-search" placeholder="Type a name to search" autocomplete="off">
            <small class="hint" id="selected-member-count" aria-live="polite">0 users selected</small>
          </div>
          <div class="enrollment-list-tools">
            <label><input type="checkbox" id="select-visible-members"> Select all visible</label>
            <span id="registeredMemberCount">0 registered users</span>
          </div>
          <div class="enrollment-member-list" id="enrollment-member-list">
            <p class="empty-note" id="enrollmentMembersEmpty">No registered members are available.</p>
          </div>
        </div>
        <aside class="enrollment-assignment-panel">
          <span class="enrollment-step">BATCH ASSIGNMENT</span>
          <h3>Choose a batch</h3>
          <p>Select an open batch to assign to all checked users.</p>
          <div class="field">
            <label for="batch-id">Batch</label>
            <select id="batch-id" name="batch_id" required>
              <option value="">Choose a batch</option>
            </select>
          </div>
          <button class="btn" id="enroll-student-submit" type="submit" disabled>Assign Batch</button>
        </aside>
      </form>
      <p class="hint" id="noMembersHint" hidden>Register a member first before enrolling them in Leadership Development.</p>
    </div>

    <div class="card" id="ld-setup" data-folder-name="Batches, Facilitators & Lessons">
      <div class="toolbar">
        <div>
          <small>PROGRAM SETUP</small>
          <h2>Batches, Facilitators &amp; Lessons</h2>
        </div>
      </div>

      <!-- Batches -->
      <div class="setup-block" style="margin-bottom: 24px;">
        <h3>Batches &amp; Enrollment Windows</h3>
        <form id="batchForm" class="filter-bar" style="margin-bottom: 12px;">
          <input type="hidden" id="batchEditId" value="0">
          <div class="field">
            <label for="batchNameInput">Batch Name</label>
            <input type="text" id="batchNameInput" placeholder="e.g., Batch 3 - 2026" required maxlength="100">
          </div>
          <div class="field">
            <label for="batchLevelInput">LD Level</label>
            <input type="number" id="batchLevelInput" min="1" max="10" value="1" required>
          </div>
          <div class="field">
            <label for="batchOpenInput">Enrollment Window</label>
            <select id="batchOpenInput">
              <option value="1">Open</option>
              <option value="0">Closed</option>
            </select>
          </div>
          <button class="btn small" type="submit" id="batchSubmitBtn">Add Batch</button>
          <button class="btn ghost small" type="button" id="batchCancelBtn" hidden>Cancel</button>
        </form>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Batch Name</th>
                <th>LD Level</th>
                <th>Enrollment Status</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="batchesTbody">
              <tr><td colspan="4" class="empty-note">Loading batches...</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Teachers & Network Leaders -->
      <div class="row2" style="margin-bottom: 24px;">
        <div class="setup-block">
          <h3>Teachers</h3>
          <form id="teacherForm" class="filter-bar" style="margin-bottom: 12px;">
            <input type="hidden" id="teacherEditId" value="0">
            <div class="field">
              <label for="teacherFirstName">First Name</label>
              <input type="text" id="teacherFirstName" required maxlength="50">
            </div>
            <div class="field">
              <label for="teacherLastName">Last Name</label>
              <input type="text" id="teacherLastName" required maxlength="50">
            </div>
            <button class="btn small" type="submit" id="teacherSubmitBtn">Add</button>
            <button class="btn ghost small" type="button" id="teacherCancelBtn" hidden>Cancel</button>
          </form>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="teachersTbody">
                <tr><td colspan="2" class="empty-note">Loading teachers...</td></tr>
              </tbody>
            </table>
          </div>
        </div>

        <div class="setup-block">
          <h3>Network Leaders</h3>
          <form id="leaderForm" class="filter-bar" style="margin-bottom: 12px;">
            <input type="hidden" id="leaderEditId" value="0">
            <div class="field">
              <label for="leaderFirstName">First Name</label>
              <input type="text" id="leaderFirstName" required maxlength="50">
            </div>
            <div class="field">
              <label for="leaderLastName">Last Name</label>
              <input type="text" id="leaderLastName" required maxlength="50">
            </div>
            <button class="btn small" type="submit" id="leaderSubmitBtn">Add</button>
            <button class="btn ghost small" type="button" id="leaderCancelBtn" hidden>Cancel</button>
          </form>
          <div class="table-wrap">
            <table>
              <thead>
                <tr>
                  <th>Name</th>
                  <th>Actions</th>
                </tr>
              </thead>
              <tbody id="leadersTbody">
                <tr><td colspan="2" class="empty-note">Loading network leaders...</td></tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- 10-Lesson Curriculum -->
      <div class="setup-block">
        <h3>Curriculum Lessons (1 – 10)</h3>
        <form id="lessonForm" class="filter-bar" style="margin-bottom: 12px;">
          <input type="hidden" id="lessonEditId" value="0">
          <div class="field">
            <label for="lessonNoInput">Lesson #</label>
            <input type="number" id="lessonNoInput" min="1" max="10" required>
          </div>
          <div class="field">
            <label for="lessonTitleInput">Lesson Title</label>
            <input type="text" id="lessonTitleInput" placeholder="e.g., Foundations of Faith" required maxlength="100">
          </div>
          <button class="btn small" type="submit" id="lessonSubmitBtn">Add Lesson</button>
          <button class="btn ghost small" type="button" id="lessonCancelBtn" hidden>Cancel</button>
        </form>
        <div class="table-wrap">
          <table>
            <thead>
              <tr>
                <th>Lesson #</th>
                <th>Title</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody id="lessonsTbody">
              <tr><td colspan="3" class="empty-note">Loading lessons...</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <div class="card" id="class-session-management" data-folder-name="Class Session Management">
      <h2>Class Session Management</h2>
      <p class="hint">Create sessions and record attendance for the enrolled students in each batch.</p>
      <a class="btn" href="class-sessions.php">Manage Class Sessions</a>
    </div>
  </section>
<?php endif; ?>

<section class="card register-card" id="student-register" data-folder-name="Register of Students for Leadership Development">
  <div class="toolbar">
    <h2>Register of Students for Leadership Development</h2>
    <span class="tag new" id="studentRegisterCount">0 enrolled</span>
  </div>
  <form class="filter-bar" id="student-register-filter">
    <div class="field">
      <label for="student-search">Search students<?= is_admin() ? '' : ' or batches' ?></label>
      <input id="student-search" type="search" name="q" placeholder="Enter student name or batch">
    </div>
    <?php if (is_admin()): ?>
      <div class="field">
        <label for="batch-filter">Batch</label>
        <select id="batch-filter" name="batch">
          <option value="0">All batches</option>
        </select>
      </div>
    <?php endif; ?>
    <button class="btn small" type="submit">Search</button>
  </form>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Student</th>
          <th>Batch</th>
          <?php if (is_admin()): ?>
            <th>Date Enrolled</th>
            <th>Lessons Completed</th>
            <th>Status</th>
            <th>Graduation Date</th>
            <th>Actions</th>
          <?php endif; ?>
        </tr>
      </thead>
      <tbody id="studentRegisterTbody">
        <tr id="student-search-empty">
          <td colspan="<?= is_admin() ? '7' : '2' ?>" class="empty-note">No Leadership Development students match this search.</td>
        </tr>
      </tbody>
    </table>
  </div>
</section>

<section class="card session-list" id="scheduled-sessions" data-folder-name="Scheduled Class Sessions">
  <div class="toolbar">
    <h2>Scheduled Class Sessions</h2>
    <span class="tag" id="session-result-count">0 sessions</span>
  </div>
  <form class="filter-bar session-filter" id="session-filter-form">
    <div class="field">
      <label for="session-search">Find a session</label>
      <input id="session-search" type="search" name="session_q" placeholder="Batch number, teacher, or lesson number">
    </div>
    <button class="btn small" type="submit">Search sessions</button>
    <button class="btn ghost small" type="button" id="sessionSearchClear" hidden>Clear</button>
  </form>
  <div class="table-wrap" id="scheduledSessionsTableWrap">
    <table>
      <thead>
        <tr>
          <th>Lesson</th>
          <th>Teacher</th>
          <th>Batch</th>
          <th>Class Date</th>
          <th>Delivery Mode</th>
          <th>Room Type</th>
        </tr>
      </thead>
      <tbody id="scheduledSessionsTbody">
        <tr id="session-search-empty">
          <td colspan="6" class="empty-note">No class sessions have been scheduled yet.</td>
        </tr>
      </tbody>
    </table>
  </div>
</section>

<script src="/js/admin.js?v=<?= file_exists(__DIR__ . '/js/admin.js') ? filemtime(__DIR__ . '/js/admin.js') : time() ?>"></script>
<script src="/js/leadership.js?v=<?= file_exists(__DIR__ . '/js/leadership.js') ? filemtime(__DIR__ . '/js/leadership.js') : time() ?>"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>