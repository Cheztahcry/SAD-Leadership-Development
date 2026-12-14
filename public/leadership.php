<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/includes/functions.php';
<<<<<<< HEAD

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!function_exists('h')) {
    function h(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
=======
$students = load_data('leadership_students');
$batches = load_data('batches');
$developmentLevels = ['LD1', 'LD2', 'LD3', 'LD4'];
$levelBatchIds = [];
foreach ($batches as $index => $batch) if (isset($developmentLevels[$index])) $levelBatchIds[$developmentLevels[$index]] = (int)$batch['id'];
$levelForBatch = function (int $batchId) use ($batches, $developmentLevels): string {
    foreach ($batches as $index => $batch) if ((int)($batch['id'] ?? 0) === $batchId) return $developmentLevels[$index] ?? '—';
    return '—';
};
$registeredMembers = load_data('members');
usort($registeredMembers, fn($a, $b) => strcasecmp($a['surname'] . $a['firstname'], $b['surname'] . $b['firstname']));
$enrollmentFilterOptions = ['cell_leader' => cell_leader_options(), 'network_leader' => network_leader_options()];
$enrollmentTokenKey = 'leadership_enroll_csrf';
if (empty($_SESSION[$enrollmentTokenKey])) $_SESSION[$enrollmentTokenKey] = bin2hex(random_bytes(32));
$query = clean($_GET['q'] ?? '');
$sessionQuery = clean($_GET['session_q'] ?? '');
$levelFilter = is_admin() ? clean($_GET['level'] ?? '') : '';

if (is_admin() && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enroll') {
    $csrfToken = (string)($_POST['csrf_token'] ?? '');
    $selectedIds = array_values(array_unique(array_filter(array_map('intval', $_POST['member_ids'] ?? []), fn($id) => $id > 0)));
    $selectedLevel = clean($_POST['level'] ?? '');
    $batchId = $levelBatchIds[$selectedLevel] ?? 0;
    $validBatch = $batchId > 0;
    if (!hash_equals((string)$_SESSION[$enrollmentTokenKey], $csrfToken)) flash('err', 'Your session expired. Please refresh the page and try again.');
    elseif (!$selectedIds) flash('err', 'Select at least one registered member.');
    elseif (!$validBatch) flash('err', 'Choose a valid Leadership Development Level.');
    else {
        $memberMap = [];
        foreach ($registeredMembers as $member) $memberMap[(int)$member['id']] = $member;
        $invalidSelection = array_diff($selectedIds, array_keys($memberMap));
        $enrolledCount = 0;
        $updatedCount = 0;
        if ($invalidSelection) {
            flash('err', 'Some selected accounts are not registered members. No enrollments were changed.');
        } else {
            foreach ($selectedIds as $memberId) {
                $member = $memberMap[$memberId];
                $name = clean(implode(' ', array_filter([$member['firstname'] ?? '', $member['middle_name'] ?? '', $member['surname'] ?? ''])));
                if (!valid_person_name($name)) continue;
                $studentIndex = null;
                foreach ($students as $index => $student) {
                    $sameMember = (int)($student['member_id'] ?? 0) === $memberId;
                    $sameLegacyName = empty($student['member_id']) && norm((string)($student['name'] ?? '')) === norm($name);
                    if ($sameMember || $sameLegacyName) { $studentIndex = $index; break; }
                }
                if ($studentIndex === null) {
                    $students[] = ['id' => new_id($students), 'member_id' => $memberId, 'name' => $name, 'batch_id' => $batchId, 'enrolled' => date('Y-m-d')];
                    $enrolledCount++;
                } else {
                    $students[$studentIndex]['member_id'] = $memberId;
                    $students[$studentIndex]['name'] = $name;
                    $students[$studentIndex]['batch_id'] = $batchId;
                    $updatedCount++;
                }
            }
            if ($enrolledCount || $updatedCount) {
                save_data('leadership_students', $students);
                flash('modal', 'Assigned Successfully');
            } else {
                flash('err', 'No valid member names were found in the selection.');
            }
        }
>>>>>>> origin/Frontend
    }
}

if (!function_exists('is_admin')) {
    function is_admin(): bool
    {
        // Temporarily enabled while admin login/signup UI is deferred
        return (bool)($_SESSION['is_admin'] ?? $_SESSION['admin_id'] ?? true);
    }
}

<<<<<<< HEAD
=======
$filtered = array_values(array_filter($students, fn($student) => !$levelFilter || $levelForBatch((int)$student['batch_id']) === $levelFilter));
usort($filtered, fn($a, $b) => strcasecmp($a['name'], $b['name']));
$sessions = load_data('class_sessions');
usort($sessions, fn($a, $b) => strcmp($a['class_date'], $b['class_date']));
$filteredSessions = $sessions;
>>>>>>> origin/Frontend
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
<<<<<<< HEAD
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
=======
  <?php if (is_admin()): ?>
    <a class="ld-folder folder-enroll" href="#enroll-student"><span class="ld-folder-icon">＋</span><strong>Enroll a Student</strong><small>Add a student and assign a development level</small><span class="ld-folder-meta">Enrollment</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
    <a class="ld-folder folder-manage" href="class-sessions.php"><span class="ld-folder-icon">▦</span><strong>Class Session Management</strong><small>Create sessions and record class attendance</small><span class="ld-folder-meta">Sessions</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
  <?php endif; ?>
  <a class="ld-folder folder-register" href="#student-register"><span class="ld-folder-icon">▤</span><strong>Register of Students for Leadership Development</strong><small>Browse students and their development levels</small><span class="ld-folder-meta"><?= count($students) ?> students</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
  <a class="ld-folder folder-schedule" href="#scheduled-sessions"><span class="ld-folder-icon">✓</span><strong>Scheduled Class Sessions</strong><small>Find lesson schedule, teacher, and development level</small><span class="ld-folder-meta"><?= count($filteredSessions) ?> sessions</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
>>>>>>> origin/Frontend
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
<<<<<<< HEAD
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
=======
      <p class="hint enrollment-intro">Select one or more registered users and assign a Leadership Development Level.</p>
        <form method="post" id="enroll-student-form" class="enrollment-form"><input type="hidden" name="action" value="enroll"><input type="hidden" name="csrf_token" value="<?= h($_SESSION[$enrollmentTokenKey]) ?>">
          <div class="enrollment-selection-panel">
            <div class="field enrollment-search-field"><label for="member-list-search">Search registered users</label><input type="search" id="member-list-search" placeholder="Type a name to search" autocomplete="off"><small class="hint" id="selected-member-count" aria-live="polite">0 users selected</small></div>
            <div class="enrollment-member-filters">
              <?php foreach ($enrollmentFilterOptions as $field => $options): ?>
                <label class="field"><span><?= h(['cell_leader' => 'Cell Leader', 'network_leader' => 'Network Leader'][$field]) ?></span><select id="enrollment-filter-<?= h($field) ?>"><option value="">All</option><?php foreach ($options as $option): ?><option value="<?= h(norm($option)) ?>"><?= h($option) ?></option><?php endforeach; ?></select></label>
              <?php endforeach; ?>
              <label class="field"><span>Last name order</span><select id="enrollment-surname-order"><option value="asc">Asc</option><option value="desc">Desc</option></select></label>
              <label class="field"><span>Rows per page</span><select id="enrollment-page-size"><option value="10">10</option><option value="25">25</option><option value="50">50</option></select></label>
            </div>
            <div class="enrollment-list-tools"><label><input type="checkbox" id="select-visible-members"> Select all visible</label><span><?= count($registeredMembers) ?> registered users</span></div>
            <div class="enrollment-member-list" id="enrollment-member-list">
              <table class="enrollment-member-table">
                <thead><tr><th scope="col">Select</th><th scope="col">Student</th><th scope="col">Cell Leader</th><th scope="col">Network Leader</th><th scope="col">Current Level</th></tr></thead>
                <tbody>
              <?php foreach ($registeredMembers as $member): $memberId = (int)$member['id']; $memberName = clean(implode(' ', array_filter([$member['firstname'] ?? '', $member['middle_name'] ?? '', $member['surname'] ?? '']))); $existingEnrollment = $studentByMemberId[$memberId] ?? $studentByMemberId['name:' . norm($memberName)] ?? null; ?>
                <tr class="enrollment-member-row" data-member-name="<?= h(norm($memberName)) ?>" data-surname="<?= h(norm((string)($member['surname'] ?? ''))) ?>" data-firstname="<?= h(norm((string)($member['firstname'] ?? ''))) ?>" data-cell_leader="<?= h(norm((string)($member['cell_leader'] ?? ''))) ?>" data-network_leader="<?= h(norm((string)($member['network_leader'] ?? ''))) ?>">
                  <td><input type="checkbox" id="enroll-member-<?= $memberId ?>" name="member_ids[]" value="<?= $memberId ?>"><label class="sr-only" for="enroll-member-<?= $memberId ?>">Select <?= h($memberName) ?></label></td>
                  <td class="enrollment-member-name"><?= h($memberName) ?></td>
                  <td><?= h($member['cell_leader'] ?: '—') ?></td>
                  <td><?= h($member['network_leader'] ?: '—') ?></td>
                  <td><?= $existingEnrollment ? 'Currently ' . h($levelForBatch((int)$existingEnrollment['batch_id'])) : 'Not enrolled' ?></td>
                </tr>
              <?php endforeach; ?>
              <?php if (!$registeredMembers): ?><tr><td colspan="5" class="empty-note">No registered members are available.</td></tr><?php endif; ?>
                </tbody>
              </table>
            </div>
            <div class="enrollment-pagination-bar">
              <div class="enrollment-pagination-controls"><span id="enrollment-page-summary" aria-live="polite"></span><button class="btn ghost small" id="enrollment-previous-page" type="button">Previous Page</button><button class="btn ghost small" id="enrollment-next-page" type="button">Next</button></div>
            </div>
          </div>
          <aside class="enrollment-assignment-panel">
            <div class="field"><label for="development-level">Leadership Development Level</label><select id="development-level" name="level" required><option value="">Choose a level</option><?php foreach ($levelBatchIds as $level => $id): ?><option value="<?= h($level) ?>"><?= h($level) ?></option><?php endforeach; ?></select></div>
            <button class="btn" id="enroll-student-submit" type="submit" disabled>Assign Level</button>
          </aside>
        </form>
        <?php if (!$registeredMembers): ?><p class="hint">Register a member first before enrolling them in Leadership Development.</p><?php endif; ?>
>>>>>>> origin/Frontend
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
<<<<<<< HEAD
      <p class="hint">Create sessions and record attendance for the enrolled students in each batch.</p>
      <a class="btn" href="class-sessions.php">Manage Class Sessions</a>
=======
      <p class="hint">Create sessions and record attendance for students at each Leadership Development Level.</p><a class="btn" href="class-sessions.php">Manage Class Sessions</a>
>>>>>>> origin/Frontend
    </div>
  </section>
<?php endif; ?>

<section class="card register-card" id="student-register" data-folder-name="Register of Students for Leadership Development">
  <div class="toolbar">
    <h2>Register of Students for Leadership Development</h2>
    <span class="tag new" id="studentRegisterCount">0 enrolled</span>
  </div>
<<<<<<< HEAD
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
=======
  <form class="filter-bar" id="student-register-filter" method="get" action="leadership.php#student-register">
    <div class="field"><label for="student-search">Search students<?= is_admin() ? '' : ' or levels' ?></label><input id="student-search" type="search" name="q" value="<?= h($query) ?>" placeholder="Enter student name or level"></div>
    <?php if (is_admin()): ?><div class="field"><label for="level-filter">Leadership Development Level</label><select id="level-filter" name="level">
        <option value="">All levels</option><?php foreach ($developmentLevels as $level): if (!isset($levelBatchIds[$level])) continue; ?><option value="<?= h($level) ?>" <?= $levelFilter === $level ? 'selected' : '' ?>><?= h($level) ?></option><?php endforeach; ?>
      </select></div><?php endif; ?>
>>>>>>> origin/Frontend
    <button class="btn small" type="submit">Search</button>
  </form>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Student</th>
<<<<<<< HEAD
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
=======
          <th>Leadership Development Level</th><?php if (is_admin()): ?><th>Date Enrolled</th>
            <th>Lessons Completed</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($filtered as $student): $lessonsDone = [];
          foreach (load_data('class_sessions') as $session) if ((int)$session['batch_id'] === (int)$student['batch_id'] && in_array((int)$student['id'], array_map('intval', load_data('class_attendance')[(string)$session['id']] ?? []), true)) $lessonsDone[] = (int)$session['lesson_id'];
          $countDone = count(array_unique($lessonsDone)); ?>
          <tr data-student-register-row data-student-search="<?= h($student['name'] . ' ' . $levelForBatch((int)$student['batch_id'])) ?>">
            <td><?= h($student['name']) ?></td>
            <td><span class="batch"><?= h($levelForBatch((int)$student['batch_id'])) ?></span></td><?php if (is_admin()): ?><td><?= h(date('M j, Y', strtotime($student['enrolled']))) ?></td>
              <td><span class="tag <?= $countDone >= 10 ? 'new' : '' ?>"><?= $countDone ?> / 10</span></td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <?php if ($filtered): ?><tr id="student-search-empty" hidden><td colspan="<?= is_admin() ? '4' : '2' ?>" class="empty-note">No Leadership Development students match this search.</td></tr><?php endif; ?>
        <?php if (!$filtered): ?><tr>
            <td colspan="<?= is_admin() ? '4' : '2' ?>" class="empty-note">No Leadership Development students match this search.</td>
          </tr><?php endif; ?>
>>>>>>> origin/Frontend
      </tbody>
    </table>
  </div>
</section>

<section class="card session-list" id="scheduled-sessions" data-folder-name="Scheduled Class Sessions">
  <div class="toolbar">
    <h2>Scheduled Class Sessions</h2>
    <span class="tag" id="session-result-count">0 sessions</span>
  </div>
<<<<<<< HEAD
  <form class="filter-bar session-filter" id="session-filter-form">
    <div class="field">
      <label for="session-search">Find a session</label>
      <input id="session-search" type="search" name="session_q" placeholder="Batch number, teacher, or lesson number">
    </div>
=======
  <form class="filter-bar session-filter" method="get" action="leadership.php#scheduled-sessions">
    <div class="field"><label for="session-search">Find a session</label><input id="session-search" type="search" name="session_q" value="<?= h($sessionQuery) ?>" placeholder="Level, teacher, or lesson number"></div>
>>>>>>> origin/Frontend
    <button class="btn small" type="submit">Search sessions</button>
    <button class="btn ghost small" type="button" id="sessionSearchClear" hidden>Clear</button>
  </form>
<<<<<<< HEAD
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
=======
  <?php if ($filteredSessions): ?><div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Lesson</th>
            <th>Teacher</th>
            <th>Leadership Development Level</th>
            <th>Class Date</th>
            <th>Class Type</th>
            <th>Room Type</th>
          </tr>
        </thead>
        <tbody><?php foreach ($filteredSessions as $session): $sessionLevel = $levelForBatch((int)$session['batch_id']); $sessionSearchText = implode(' ', [catalog_name('lessons', (int)$session['lesson_id']), catalog_name('teachers', (int)$session['teacher_id']), $sessionLevel, date('M j, Y', strtotime($session['class_date'])), (string)$session['delivery_mode'], (string)($session['room_type'] ?? '')]); ?><tr data-session-search-row data-session-search="<?= h($sessionSearchText) ?>">
              <td><?= h(catalog_name('lessons', (int)$session['lesson_id'])) ?></td>
              <td><?= h(catalog_name('teachers', (int)$session['teacher_id'])) ?></td>
              <td><span class="batch"><?= h($sessionLevel) ?></span></td>
              <td><?= h(date('M j, Y', strtotime($session['class_date']))) ?></td>
              <td><?= h($session['delivery_mode']) ?></td>
              <td><?= h($session['room_type'] ?? '—') ?></td>
            </tr><?php endforeach; ?><?php if ($filteredSessions): ?><tr id="session-search-empty" hidden><td colspan="6" class="empty-note">No scheduled sessions match your search.</td></tr><?php endif; ?></tbody>
      </table>
    </div><?php elseif ($sessions): ?><p class="empty-note">No scheduled sessions match “<?= h($sessionQuery) ?>”.</p><?php else: ?><p class="empty-note">No class sessions have been scheduled yet.</p><?php endif; ?>
>>>>>>> origin/Frontend
</section>

<<<<<<< HEAD
<script src="/js/admin.js?v=<?= filemtime(__DIR__ . '/js/admin.js') ?>"></script>
<script src="/js/leadership.js?v=<?= filemtime(__DIR__ . '/js/leadership.js') ?>"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>
=======
    var sessionSearch = document.getElementById('session-search');
    var sessionRows = Array.prototype.slice.call(document.querySelectorAll('[data-session-search-row]'));
    var sessionSearchEmpty = document.getElementById('session-search-empty');
    var sessionResultCount = document.getElementById('session-result-count');
    if (sessionSearch) {
      function filterSessionRows() {
        var query = sessionSearch.value.trim().toLocaleLowerCase();
        var visibleCount = 0;
        sessionRows.forEach(function(row) {
          var matches = row.dataset.sessionSearch.toLocaleLowerCase().includes(query);
          row.hidden = !matches;
          if (matches) visibleCount++;
        });
        if (sessionSearchEmpty) sessionSearchEmpty.hidden = visibleCount > 0;
        if (sessionResultCount) sessionResultCount.textContent = visibleCount + (visibleCount === 1 ? ' session' : ' sessions');
      }
      sessionSearch.addEventListener('input', filterSessionRows);
      filterSessionRows();
    }

    var enrollForm = document.getElementById('enroll-student-form');
    if (enrollForm) {
      var levelSelect = document.getElementById('development-level');
      var enrollButton = document.getElementById('enroll-student-submit');
      var memberSearch = document.getElementById('member-list-search');
      var memberList = document.getElementById('enrollment-member-list');
      var selectVisible = document.getElementById('select-visible-members');
      var selectedCount = document.getElementById('selected-member-count');
      var surnameOrder = document.getElementById('enrollment-surname-order');
      var pageSizeSelect = document.getElementById('enrollment-page-size');
      var pageSummary = document.getElementById('enrollment-page-summary');
      var previousPage = document.getElementById('enrollment-previous-page');
      var nextPage = document.getElementById('enrollment-next-page');
      var memberRows = Array.prototype.slice.call(memberList.querySelectorAll('.enrollment-member-row'));
      var currentPage = 1;

      function updateEnrollmentControls() {
        var selected = memberList.querySelectorAll('input[name="member_ids[]"]:checked').length;
        var visibleRows = memberRows.filter(function(row) { return !row.hidden; });
        var checkedVisible = visibleRows.filter(function(row) { return row.querySelector('input').checked; }).length;
        selectedCount.textContent = selected + (selected === 1 ? ' user selected' : ' users selected');
        selectVisible.checked = visibleRows.length > 0 && checkedVisible === visibleRows.length;
        selectVisible.indeterminate = checkedVisible > 0 && checkedVisible < visibleRows.length;
        enrollButton.disabled = selected === 0 || levelSelect.value === '';
      }

      function filterEnrollmentMembers(resetPage) {
        if (resetPage) currentPage = 1;
        var query = memberSearch.value.trim().toLocaleLowerCase();
        var activeFilters = ['cell_leader', 'network_leader'].map(function(field) {
          return [field, document.getElementById('enrollment-filter-' + field).value];
        });
        var direction = surnameOrder.value === 'desc' ? -1 : 1;
        memberRows.sort(function(a, b) {
          return a.getAttribute('data-surname').localeCompare(b.getAttribute('data-surname'), undefined, { sensitivity: 'base' }) * direction;
        }).forEach(function(row) { row.parentNode.appendChild(row); });
        var filteredRows = [];
        memberRows.forEach(function(row) {
          var matchesQuery = !query || row.dataset.memberName.toLocaleLowerCase().includes(query);
          var matchesFilters = activeFilters.every(function(entry) { return !entry[1] || row.getAttribute('data-' + entry[0]) === entry[1]; });
          if (matchesQuery && matchesFilters) filteredRows.push(row);
        });
        var pageSize = parseInt(pageSizeSelect.value, 10);
        var pageCount = Math.max(1, Math.ceil(filteredRows.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        var start = (currentPage - 1) * pageSize;
        var end = Math.min(start + pageSize, filteredRows.length);
        memberRows.forEach(function(row) { row.hidden = true; });
        filteredRows.slice(start, end).forEach(function(row) { row.hidden = false; });
        pageSummary.textContent = filteredRows.length ? 'Showing ' + (start + 1) + '–' + end + ' of ' + filteredRows.length + ' · Page ' + currentPage + ' of ' + pageCount : 'No matching users';
        previousPage.disabled = currentPage <= 1;
        nextPage.disabled = currentPage >= pageCount;
        updateEnrollmentControls();
      }
      memberSearch.addEventListener('input', function() { filterEnrollmentMembers(true); });
      ['cell_leader', 'network_leader'].forEach(function(field) {
        document.getElementById('enrollment-filter-' + field).addEventListener('change', function() { filterEnrollmentMembers(true); });
      });
      memberList.addEventListener('change', updateEnrollmentControls);
      levelSelect.addEventListener('change', updateEnrollmentControls);
      surnameOrder.addEventListener('change', function() { filterEnrollmentMembers(true); });
      pageSizeSelect.addEventListener('change', function() { filterEnrollmentMembers(true); });
      previousPage.addEventListener('click', function() { currentPage--; filterEnrollmentMembers(false); });
      nextPage.addEventListener('click', function() { currentPage++; filterEnrollmentMembers(false); });
      selectVisible.addEventListener('change', function() {
        memberRows.forEach(function(row) {
          if (!row.hidden) row.querySelector('input').checked = selectVisible.checked;
        });
        updateEnrollmentControls();
      });
      filterEnrollmentMembers(false);
    }

    var folderNav = document.querySelector('.ld-folders');
    if (!folderNav) return;

    var folderHome = document.getElementById('leadership-folders');
    var folderToolbar = document.getElementById('leadershipFolderToolbar');
    var activeFolderName = document.getElementById('activeLeadershipFolderName');
    var adminGrid = document.querySelector('.admin-grid');
    var contentIds = ['enroll-student', 'class-session-management', 'student-register', 'scheduled-sessions'];
    var contents = contentIds.map(function(id) {
      return document.getElementById(id);
    }).filter(Boolean);
    document.body.classList.add('ld-folder-mode');

    function showFolder(folderId, smooth) {
      if (!folderId || folderId === 'leadership-folders') {
        contents.forEach(function(section) {
          section.hidden = true;
          section.classList.remove('is-open');
        });
        folderNav.querySelectorAll('.ld-folder').forEach(function(item) { item.classList.remove('active'); });
        if (folderHome) folderHome.hidden = false;
        if (folderToolbar) folderToolbar.hidden = true;
        if (adminGrid) adminGrid.hidden = true;
        if (smooth && folderHome) folderHome.scrollIntoView({ behavior: 'smooth', block: 'start' });
        return;
      }

      var target = document.getElementById(folderId);
      var activeLink = Array.prototype.find.call(folderNav.querySelectorAll('.ld-folder'), function(item) {
        return item.hash === '#' + folderId;
      });
      if (!target || !activeLink) {
        showFolder('leadership-folders', smooth);
        return;
      }
      contents.forEach(function(section) {
        section.hidden = true;
        section.classList.remove('is-open');
      });
      folderNav.querySelectorAll('.ld-folder').forEach(function(item) {
        item.classList.remove('active');
      });
      if (folderHome) folderHome.hidden = true;
      if (folderToolbar) folderToolbar.hidden = false;
      if (activeFolderName) activeFolderName.textContent = target.dataset.folderName || activeLink.textContent.trim();
      if (adminGrid) {
        var isAdminTarget = target.closest('.admin-grid') === adminGrid;
        adminGrid.hidden = !isAdminTarget;
        if (isAdminTarget) {
          adminGrid.querySelectorAll('.card').forEach(function(card) {
            card.hidden = card !== target;
          });
        } else {
          adminGrid.querySelectorAll('.card').forEach(function(card) {
            card.hidden = false;
          });
        }
      }
      target.hidden = false;
      target.classList.add('is-open');
      activeLink.classList.add('active');
      if (smooth) target.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
      });
    }

    folderNav.querySelectorAll('.ld-folder').forEach(function(link) {
      link.addEventListener('click', function(event) {
        if (!link.hash || link.pathname !== window.location.pathname) return;
        event.preventDefault();
        history.pushState(null, '', link.hash);
        showFolder(link.hash.slice(1), true);
      });
    });

    var allFoldersLink = folderToolbar.querySelector('a');
    allFoldersLink.addEventListener('click', function(event) {
      event.preventDefault();
      history.pushState(null, '', '#leadership-folders');
      showFolder('leadership-folders', true);
    });
    window.addEventListener('popstate', function() { showFolder(window.location.hash.slice(1), false); });
    showFolder(window.location.hash.slice(1), false);
  })();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
>>>>>>> origin/Frontend
