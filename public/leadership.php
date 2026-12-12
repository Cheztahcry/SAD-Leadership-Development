<?php
require_once __DIR__ . '/includes/functions.php';
$students = load_data('leadership_students');
$batches = load_data('batches');
$registeredMembers = load_data('members');
usort($registeredMembers, fn($a, $b) => strcasecmp($a['surname'] . $a['firstname'], $b['surname'] . $b['firstname']));
$query = clean($_GET['q'] ?? '');
$sessionQuery = clean($_GET['session_q'] ?? '');
$filterEnabled = isset($_GET['filter']);
$batchFilter = (is_admin() && !$filterEnabled) ? 0 : (int)($_GET['batch'] ?? 0);

if (is_admin() && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'enroll') {
    $memberId = (int)($_POST['member_id'] ?? 0);
    $registeredMember = null;
    foreach ($registeredMembers as $member) if ((int)$member['id'] === $memberId) { $registeredMember = $member; break; }
    $name = $registeredMember ? clean(implode(' ', array_filter([$registeredMember['firstname'] ?? '', $registeredMember['middle_name'] ?? '', $registeredMember['surname'] ?? '']))) : '';
    $batchId = (int)($_POST['batch_id'] ?? 0);
    $validBatch = in_array($batchId, array_map(fn($b) => (int)$b['id'], $batches), true);
    if (!$registeredMember) flash('err', 'Only registered members can be enrolled in Leadership Development.');
    elseif (!$validBatch) flash('err', 'Choose a valid batch.');
    elseif (!valid_person_name($name)) flash('err', 'Student names can only contain letters, spaces, apostrophes, periods, and hyphens.');
    else {
        $students[] = ['id' => new_id($students), 'member_id' => $memberId, 'name' => $name, 'batch_id' => $batchId, 'enrolled' => date('Y-m-d')];
        save_data('leadership_students', $students);
        flash('ok', 'Student enrolled in Leadership Development.');
    }
    header('Location: leadership.php');
    exit;
}

$filtered = array_values(array_filter($students, function ($student) use ($query, $batchFilter) {
  $nameMatches = !$query || stripos($student['name'], $query) !== false
    || (!is_admin() && stripos(catalog_name('batches', (int)$student['batch_id']), $query) !== false);
  return $nameMatches
    && (!$batchFilter || (int)$student['batch_id'] === $batchFilter);
}));
usort($filtered, fn($a, $b) => strcasecmp($a['name'], $b['name']));
$sessions = load_data('class_sessions');
usort($sessions, fn($a, $b) => strcmp($a['class_date'], $b['class_date']));
$filteredSessions = array_values(array_filter($sessions, function ($session) use ($sessionQuery) {
  if ($sessionQuery === '') return true;
  $searchable = [
    catalog_name('batches', (int)$session['batch_id']),
    catalog_name('teachers', (int)$session['teacher_id']),
    catalog_name('lessons', (int)$session['lesson_id']),
  ];
  foreach ($searchable as $value) if (stripos($value, $sessionQuery) !== false) return true;
  return false;
}));
$page_title = 'Leadership Development';
$active = 'leadership';
$subtitle = is_admin() ? 'Leadership Development student register and class sessions' : 'View the scheduled Leadership Development classes';
include __DIR__ . '/includes/header.php';
?>

<section class="ld-folders" aria-label="Leadership Development folders">
  <?php if (is_admin()): ?>
    <a class="ld-folder folder-enroll" href="#enroll-student"><span class="ld-folder-icon">＋</span><strong>Enroll a Student</strong><small>Add a student and assign a batch</small><span class="ld-folder-meta">Enrollment</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
    <a class="ld-folder folder-manage" href="class-sessions.php"><span class="ld-folder-icon">▦</span><strong>Class Session Management</strong><small>Create sessions and record class attendance</small><span class="ld-folder-meta">Sessions</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
  <?php endif; ?>
  <a class="ld-folder folder-register" href="#student-register"><span class="ld-folder-icon">▤</span><strong>Register of Students for Leadership Development</strong><small>Browse students and their assigned batches</small><span class="ld-folder-meta"><?= count($students) ?> students</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
  <a class="ld-folder folder-schedule" href="#scheduled-sessions"><span class="ld-folder-icon">✓</span><strong>Scheduled Class Sessions</strong><small>Find lesson schedule, teacher, and batch</small><span class="ld-folder-meta"><?= count($filteredSessions) ?> sessions</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
</section>
<?php if (is_admin()): ?>

  <section class="admin-grid">
    <div class="card" id="enroll-student">
      <h2>Enroll a Student</h2>


        <p class="hint">Pumili muna ng registered student. Pagkatapos, maaari nang piliin ang batch na kanyang papasukan.</p>
        <form method="post" id="enroll-student-form"><input type="hidden" name="action" value="enroll">
          <div class="field"><label for="student-name">1. Registered student</label><select id="student-name" name="member_id" required><option value="">Select a registered member</option><?php foreach ($registeredMembers as $member): ?><option value="<?= (int)$member['id'] ?>"><?= h(implode(' ', array_filter([$member['firstname'] ?? '', $member['middle_name'] ?? '', $member['surname'] ?? '']))) ?></option><?php endforeach; ?></select></div>
          <div class="field"><label for="batch-id">2. Batch</label><select id="batch-id" name="batch_id" required disabled aria-describedby="batch-select-hint"><option value="">Choose a student first</option><?php foreach ($batches as $batch): ?><option value="<?= (int)$batch['id'] ?>"><?= h($batch['name']) ?></option><?php endforeach; ?></select><small id="batch-select-hint" class="hint">Select a student to enable batch selection.</small></div>
          <button class="btn" id="enroll-student-submit" type="submit" disabled>Enroll Student</button>
        </form>
        <?php if (!$registeredMembers): ?><p class="hint">Register a member first before enrolling them in Leadership Development.</p><?php endif; ?>
    </div>
    <div class="card" id="class-session-management">
      <h2>Class Session Management</h2>
      <p class="hint">Create sessions and record attendance for the enrolled students in each batch.</p><a class="btn" href="class-sessions.php">Manage Class Sessions</a>
    </div>
  </section>

<?php endif; ?>
<section class="card register-card" id="student-register">
  <div class="toolbar">
    <h2>Register of Students for Leadership Development</h2><span class="tag new"><?= count($students) ?> enrolled</span>
  </div>
  <form class="filter-bar" method="get" action="leadership.php#student-register">
    <div class="field"><label for="student-search">Search students<?= is_admin() ? '' : ' or batches' ?></label><input id="student-search" type="search" name="q" value="<?= h($query) ?>" placeholder="Enter student name or batch"></div>
    <?php if (is_admin()): ?><label class="filter-toggle"><input type="checkbox" name="filter" value="1" <?= $filterEnabled ? 'checked' : '' ?> onchange="this.form.submit()"> Basic filter</label><?php endif; ?>
    <div class="field"><label for="batch-filter">Batch</label><select id="batch-filter" name="batch" <?= is_admin() && !$filterEnabled ? 'disabled' : '' ?>>
        <option value="0">All batches</option><?php foreach ($batches as $batch): ?><option value="<?= (int)$batch['id'] ?>" <?= $batchFilter === (int)$batch['id'] ? 'selected' : '' ?>><?= h($batch['name']) ?></option><?php endforeach; ?>
      </select></div>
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
          <tr>
            <td><?= h($student['name']) ?></td>
            <td><span class="batch"><?= h(catalog_name('batches', (int)$student['batch_id'])) ?></span></td><?php if (is_admin()): ?><td><?= h(date('M j, Y', strtotime($student['enrolled']))) ?></td>
              <td><span class="tag <?= $countDone >= 10 ? 'new' : '' ?>"><?= $countDone ?> / 10</span></td><?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <?php if (!$filtered): ?><tr>
            <td colspan="<?= is_admin() ? '4' : '2' ?>" class="empty-note">No Leadership Development students match this search.</td>
          </tr><?php endif; ?>
      </tbody>
    </table>
  </div>
</section>
<section class="card session-list" id="scheduled-sessions">
  <div class="toolbar">
    <h2>Scheduled Class Sessions</h2><span class="tag"><?= count($filteredSessions) ?> sessions</span>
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
        <tbody><?php foreach ($filteredSessions as $session): ?><tr>
              <td><?= h(catalog_name('lessons', (int)$session['lesson_id'])) ?></td>
              <td><?= h(catalog_name('teachers', (int)$session['teacher_id'])) ?></td>
              <td><span class="batch"><?= h(catalog_name('batches', (int)$session['batch_id'])) ?></span></td>
              <td><?= h(date('M j, Y', strtotime($session['class_date']))) ?></td>
              <td><?= h($session['delivery_mode']) ?></td>
              <td><?= h($session['room_type'] ?? '—') ?></td>
            </tr><?php endforeach; ?></tbody>
      </table>
    </div><?php elseif ($sessions): ?><p class="empty-note">No scheduled sessions match “<?= h($sessionQuery) ?>”.</p><?php else: ?><p class="empty-note">No class sessions have been scheduled yet.</p><?php endif; ?>
</section>
<script>
  (function() {
    var enrollForm = document.getElementById('enroll-student-form');
    if (enrollForm) {
      var memberSelect = document.getElementById('student-name');
      var batchSelect = document.getElementById('batch-id');
      var enrollButton = document.getElementById('enroll-student-submit');
      var batchHint = document.getElementById('batch-select-hint');

      function updateEnrollmentStep() {
        var hasMember = memberSelect.value !== '';
        batchSelect.disabled = !hasMember;
        if (!hasMember) batchSelect.value = '';
        batchHint.textContent = hasMember ? 'Choose the batch for this student.' : 'Select a student to enable batch selection.';
        enrollButton.disabled = !hasMember || batchSelect.value === '';
      }

      memberSelect.addEventListener('change', updateEnrollmentStep);
      batchSelect.addEventListener('change', updateEnrollmentStep);
      updateEnrollmentStep();
    }

    var folderNav = document.querySelector('.ld-folders');
    if (!folderNav) return;

    var adminGrid = document.querySelector('.admin-grid');
    var contentIds = ['enroll-student', 'class-session-management', 'student-register', 'scheduled-sessions'];
    var contents = contentIds.map(function(id) {
      return document.getElementById(id);
    }).filter(Boolean);
    document.body.classList.add('ld-folder-mode');

    function openFolder(link, smooth) {
      var target = document.getElementById(link.hash.slice(1));
      if (!target) return;
      contents.forEach(function(section) {
        section.hidden = true;
        section.classList.remove('is-open');
      });
      folderNav.querySelectorAll('.ld-folder').forEach(function(item) {
        item.classList.remove('active');
      });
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
      link.classList.add('active');
      if (smooth) target.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
      });
    }

    contents.forEach(function(section) {
      section.hidden = true;
    });
    if (adminGrid) adminGrid.hidden = true;
    folderNav.querySelectorAll('.ld-folder').forEach(function(link) {
      link.addEventListener('click', function(event) {
        if (!link.hash || link.pathname !== window.location.pathname) return;
        event.preventDefault();
        history.replaceState(null, '', link.hash);
        openFolder(link, true);
      });
    });

    if (window.location.hash) {
      var initialLink = Array.prototype.find.call(folderNav.querySelectorAll('.ld-folder'), function(link) {
        return link.hash === window.location.hash;
      });
      if (initialLink) openFolder(initialLink, false);
    }
  })();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
