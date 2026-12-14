<?php
require_once __DIR__ . '/includes/functions.php';
$students = load_data('leadership_students');
$batches = load_data('batches');
$registeredMembers = load_data('members');
usort($registeredMembers, fn($a, $b) => strcasecmp($a['surname'] . $a['firstname'], $b['surname'] . $b['firstname']));
$enrollmentTokenKey = 'leadership_enroll_csrf';
if (empty($_SESSION[$enrollmentTokenKey])) $_SESSION[$enrollmentTokenKey] = bin2hex(random_bytes(32));
$query = clean($_GET['q'] ?? '');
$sessionQuery = clean($_GET['session_q'] ?? '');
$batchFilter = is_admin() ? (int)($_GET['batch'] ?? 0) : 0;

if (is_admin() && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enroll') {
    $csrfToken = (string)($_POST['csrf_token'] ?? '');
    $selectedIds = array_values(array_unique(array_filter(array_map('intval', $_POST['member_ids'] ?? []), fn($id) => $id > 0)));
    $batchId = (int)($_POST['batch_id'] ?? 0);
    $validBatch = in_array($batchId, array_map(fn($b) => (int)$b['id'], $batches), true);
    if (!hash_equals((string)$_SESSION[$enrollmentTokenKey], $csrfToken)) flash('err', 'Your session expired. Please refresh the page and try again.');
    elseif (!$selectedIds) flash('err', 'Select at least one registered member.');
    elseif (!$validBatch) flash('err', 'Choose a valid batch.');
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
                $message = $enrolledCount . ' student(s) enrolled';
                if ($updatedCount) $message .= ' and ' . $updatedCount . ' existing enrollment(s) assigned to the selected batch';
                flash('ok', $message . '.');
            } else {
                flash('err', 'No valid member names were found in the selection.');
            }
        }
    }
    header('Location: leadership.php#enroll-student');
    exit;
}

$studentByMemberId = [];
foreach ($students as $student) {
    if (!empty($student['member_id'])) $studentByMemberId[(int)$student['member_id']] = $student;
    elseif (!empty($student['name'])) $studentByMemberId['name:' . norm((string)$student['name'])] = $student;
}

$filtered = array_values(array_filter($students, fn($student) => !$batchFilter || (int)$student['batch_id'] === $batchFilter));
usort($filtered, fn($a, $b) => strcasecmp($a['name'], $b['name']));
$sessions = load_data('class_sessions');
usort($sessions, fn($a, $b) => strcmp($a['class_date'], $b['class_date']));
$filteredSessions = $sessions;
$page_title = 'Leadership Development';
$active = 'leadership';
$subtitle = is_admin() ? 'Leadership Development student register and class sessions' : 'View the scheduled Leadership Development classes';
include __DIR__ . '/includes/header.php';
?>

<section class="dashboard-folder-home" id="leadership-folders" aria-labelledby="leadershipFolderTitle">
  <div class="folder-section-heading"><div><small>LEADERSHIP DEVELOPMENT</small><h2 id="leadershipFolderTitle">Leadership Development folders</h2><p>Choose a folder to view and manage its records.</p></div></div>
  <nav class="ld-folders" aria-label="Leadership Development folders">
  <?php if (is_admin()): ?>
    <a class="ld-folder folder-enroll" href="#enroll-student"><span class="ld-folder-icon">＋</span><strong>Enroll a Student</strong><small>Add a student and assign a batch</small><span class="ld-folder-meta">Enrollment</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
    <a class="ld-folder folder-manage" href="class-sessions.php"><span class="ld-folder-icon">▦</span><strong>Class Session Management</strong><small>Create sessions and record class attendance</small><span class="ld-folder-meta">Sessions</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
  <?php endif; ?>
  <a class="ld-folder folder-register" href="#student-register"><span class="ld-folder-icon">▤</span><strong>Register of Students for Leadership Development</strong><small>Browse students and their assigned batches</small><span class="ld-folder-meta"><?= count($students) ?> students</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
  <a class="ld-folder folder-schedule" href="#scheduled-sessions"><span class="ld-folder-icon">✓</span><strong>Scheduled Class Sessions</strong><small>Find lesson schedule, teacher, and batch</small><span class="ld-folder-meta"><?= count($filteredSessions) ?> sessions</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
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
        <form method="post" id="enroll-student-form" class="enrollment-form"><input type="hidden" name="action" value="enroll"><input type="hidden" name="csrf_token" value="<?= h($_SESSION[$enrollmentTokenKey]) ?>">
          <div class="enrollment-selection-panel">
            <div class="field enrollment-search-field"><label for="member-list-search">Search registered users</label><input type="search" id="member-list-search" placeholder="Type a name to search" autocomplete="off"><small class="hint" id="selected-member-count" aria-live="polite">0 users selected</small></div>
            <div class="enrollment-list-tools"><label><input type="checkbox" id="select-visible-members"> Select all visible</label><span><?= count($registeredMembers) ?> registered users</span></div>
            <div class="enrollment-member-list" id="enrollment-member-list">
              <?php foreach ($registeredMembers as $member): $memberId = (int)$member['id']; $memberName = clean(implode(' ', array_filter([$member['firstname'] ?? '', $member['middle_name'] ?? '', $member['surname'] ?? '']))); $existingEnrollment = $studentByMemberId[$memberId] ?? $studentByMemberId['name:' . norm($memberName)] ?? null; ?>
                <label class="enrollment-member-row" data-member-name="<?= h(norm($memberName)) ?>"><input type="checkbox" name="member_ids[]" value="<?= $memberId ?>"><span class="enrollment-member-name"><?= h($memberName) ?></span><small><?= $existingEnrollment ? 'Currently ' . h(catalog_name('batches', (int)$existingEnrollment['batch_id'])) : 'Not enrolled' ?></small></label>
              <?php endforeach; ?>
              <?php if (!$registeredMembers): ?><p class="empty-note">No registered members are available.</p><?php endif; ?>
            </div>
          </div>
          <aside class="enrollment-assignment-panel">
            <span class="enrollment-step">BATCH ASSIGNMENT</span>
            <h3>Choose a batch</h3>
            <p>Select the batch to assign to all checked users. Existing enrollments will be updated.</p>
            <div class="field"><label for="batch-id">Batch</label><select id="batch-id" name="batch_id" required><option value="">Choose a batch</option><?php foreach ($batches as $batch): ?><option value="<?= (int)$batch['id'] ?>"><?= h($batch['name']) ?></option><?php endforeach; ?></select></div>
            <button class="btn" id="enroll-student-submit" type="submit" disabled>Assign Batch</button>
          </aside>
        </form>
        <?php if (!$registeredMembers): ?><p class="hint">Register a member first before enrolling them in Leadership Development.</p><?php endif; ?>
    </div>
    <div class="card" id="class-session-management" data-folder-name="Class Session Management">
      <h2>Class Session Management</h2>
      <p class="hint">Create sessions and record attendance for the enrolled students in each batch.</p><a class="btn" href="class-sessions.php">Manage Class Sessions</a>
    </div>
  </section>

<?php endif; ?>
<section class="card register-card" id="student-register" data-folder-name="Register of Students for Leadership Development">
  <div class="toolbar">
    <h2>Register of Students for Leadership Development</h2><span class="tag new"><?= count($students) ?> enrolled</span>
  </div>
  <form class="filter-bar" id="student-register-filter" method="get" action="leadership.php#student-register">
    <div class="field"><label for="student-search">Search students<?= is_admin() ? '' : ' or batches' ?></label><input id="student-search" type="search" name="q" value="<?= h($query) ?>" placeholder="Enter student name or batch"></div>
    <?php if (is_admin()): ?><div class="field"><label for="batch-filter">Batch</label><select id="batch-filter" name="batch">
        <option value="0">All batches</option><?php foreach ($batches as $batch): ?><option value="<?= (int)$batch['id'] ?>" <?= $batchFilter === (int)$batch['id'] ? 'selected' : '' ?>><?= h($batch['name']) ?></option><?php endforeach; ?>
      </select></div><?php endif; ?>
    <button class="btn small" type="submit">Search</button>
  </form>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Student</th>
          <th>Batch</th><?php if (is_admin()): ?><th>Date Enrolled</th>
            <th>Lessons Completed</th><?php endif; ?>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($filtered as $student): $lessonsDone = [];
          foreach (load_data('class_sessions') as $session) if ((int)$session['batch_id'] === (int)$student['batch_id'] && in_array((int)$student['id'], array_map('intval', load_data('class_attendance')[(string)$session['id']] ?? []), true)) $lessonsDone[] = (int)$session['lesson_id'];
          $countDone = count(array_unique($lessonsDone)); ?>
          <tr data-student-register-row data-student-search="<?= h($student['name'] . ' ' . catalog_name('batches', (int)$student['batch_id'])) ?>">
            <td><?= h($student['name']) ?></td>
            <td><span class="batch"><?= h(catalog_name('batches', (int)$student['batch_id'])) ?></span></td><?php if (is_admin()): ?><td><?= h(date('M j, Y', strtotime($student['enrolled']))) ?></td>
              <td><span class="tag <?= $countDone >= 10 ? 'new' : '' ?>"><?= $countDone ?> / 10</span></td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <?php if ($filtered): ?><tr id="student-search-empty" hidden><td colspan="<?= is_admin() ? '4' : '2' ?>" class="empty-note">No Leadership Development students match this search.</td></tr><?php endif; ?>
        <?php if (!$filtered): ?><tr>
            <td colspan="<?= is_admin() ? '4' : '2' ?>" class="empty-note">No Leadership Development students match this search.</td>
          </tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<section class="card session-list" id="scheduled-sessions" data-folder-name="Scheduled Class Sessions">
  <div class="toolbar">
    <h2>Scheduled Class Sessions</h2><span class="tag" id="session-result-count"><?= count($filteredSessions) ?> sessions</span>
  </div>
  <form class="filter-bar session-filter" method="get" action="leadership.php#scheduled-sessions">
    <div class="field"><label for="session-search">Find a session</label><input id="session-search" type="search" name="session_q" value="<?= h($sessionQuery) ?>" placeholder="Batch number, teacher, or lesson number"></div>
    <button class="btn small" type="submit">Search sessions</button>
    <?php if ($sessionQuery !== ''): ?><a class="btn ghost small" href="leadership.php#scheduled-sessions">Clear</a><?php endif; ?>
  </form>
  <?php if ($filteredSessions): ?><div class="table-wrap">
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
        <tbody><?php foreach ($filteredSessions as $session): $sessionSearchText = implode(' ', [catalog_name('lessons', (int)$session['lesson_id']), catalog_name('teachers', (int)$session['teacher_id']), catalog_name('batches', (int)$session['batch_id']), date('M j, Y', strtotime($session['class_date'])), (string)$session['delivery_mode'], (string)($session['room_type'] ?? '')]); ?><tr data-session-search-row data-session-search="<?= h($sessionSearchText) ?>">
              <td><?= h(catalog_name('lessons', (int)$session['lesson_id'])) ?></td>
              <td><?= h(catalog_name('teachers', (int)$session['teacher_id'])) ?></td>
              <td><span class="batch"><?= h(catalog_name('batches', (int)$session['batch_id'])) ?></span></td>
              <td><?= h(date('M j, Y', strtotime($session['class_date']))) ?></td>
              <td><?= h($session['delivery_mode']) ?></td>
              <td><?= h($session['room_type'] ?? '—') ?></td>
            </tr><?php endforeach; ?><?php if ($filteredSessions): ?><tr id="session-search-empty" hidden><td colspan="6" class="empty-note">No scheduled sessions match your search.</td></tr><?php endif; ?></tbody>
      </table>
    </div><?php elseif ($sessions): ?><p class="empty-note">No scheduled sessions match “<?= h($sessionQuery) ?>”.</p><?php else: ?><p class="empty-note">No class sessions have been scheduled yet.</p><?php endif; ?>
</section>
<script>
  (function() {
    var studentSearch = document.getElementById('student-search');
    var studentRows = Array.prototype.slice.call(document.querySelectorAll('[data-student-register-row]'));
    var studentSearchEmpty = document.getElementById('student-search-empty');
    if (studentSearch) {
      function filterStudentRows() {
        var query = studentSearch.value.trim().toLocaleLowerCase();
        var visibleCount = 0;
        studentRows.forEach(function(row) {
          var matches = row.dataset.studentSearch.toLocaleLowerCase().includes(query);
          row.hidden = !matches;
          if (matches) visibleCount++;
        });
        if (studentSearchEmpty) studentSearchEmpty.hidden = visibleCount > 0;
      }
      studentSearch.addEventListener('input', filterStudentRows);
      filterStudentRows();
    }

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
      var batchSelect = document.getElementById('batch-id');
      var enrollButton = document.getElementById('enroll-student-submit');
      var memberSearch = document.getElementById('member-list-search');
      var memberList = document.getElementById('enrollment-member-list');
      var selectVisible = document.getElementById('select-visible-members');
      var selectedCount = document.getElementById('selected-member-count');
      var memberRows = Array.prototype.slice.call(memberList.querySelectorAll('.enrollment-member-row'));

      function updateEnrollmentControls() {
        var selected = memberList.querySelectorAll('input[name="member_ids[]"]:checked').length;
        var visibleRows = memberRows.filter(function(row) { return !row.hidden; });
        var checkedVisible = visibleRows.filter(function(row) { return row.querySelector('input').checked; }).length;
        selectedCount.textContent = selected + (selected === 1 ? ' user selected' : ' users selected');
        selectVisible.checked = visibleRows.length > 0 && checkedVisible === visibleRows.length;
        selectVisible.indeterminate = checkedVisible > 0 && checkedVisible < visibleRows.length;
        enrollButton.disabled = selected === 0 || batchSelect.value === '';
      }

      memberSearch.addEventListener('input', function() {
        var query = memberSearch.value.trim().toLocaleLowerCase();
        memberRows.forEach(function(row) { row.hidden = !row.dataset.memberName.toLocaleLowerCase().includes(query); });
        updateEnrollmentControls();
      });
      memberList.addEventListener('change', updateEnrollmentControls);
      batchSelect.addEventListener('change', updateEnrollmentControls);
      selectVisible.addEventListener('change', function() {
        memberRows.forEach(function(row) {
          if (!row.hidden) row.querySelector('input').checked = selectVisible.checked;
        });
        updateEnrollmentControls();
      });
      updateEnrollmentControls();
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
