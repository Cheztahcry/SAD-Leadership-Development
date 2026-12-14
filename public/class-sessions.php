<?php
<<<<<<< HEAD
require_once dirname(__DIR__) . '/vendor/autoload.php';
use Handlers\AccountHandler;
=======
require_once __DIR__ . '/includes/functions.php';
require_admin();
$teachers = load_data('teachers');
$lessons = load_data('lessons');
$batches = load_data('batches');
$developmentLevels = ['LD1', 'LD2', 'LD3', 'LD4'];
$levelBatchIds = [];
foreach ($batches as $index => $batch) if (isset($developmentLevels[$index])) $levelBatchIds[$developmentLevels[$index]] = (int)$batch['id'];
$levelForBatch = function (int $batchId) use ($batches, $developmentLevels): string {
    foreach ($batches as $index => $batch) if ((int)($batch['id'] ?? 0) === $batchId) return $developmentLevels[$index] ?? '—';
    return '—';
};
$sessions = load_data('class_sessions');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        $lessonId = (int)($_POST['lesson_id'] ?? 0);
        $selectedLevel = clean($_POST['level'] ?? '');
        $batchId = $levelBatchIds[$selectedLevel] ?? 0;
        $date = $_POST['class_date'] ?? '';
        $mode = $_POST['delivery_mode'] ?? '';
        $roomType = $_POST['room_type'] ?? '';
        $roomTypes = ['Annex', 'Worship Hall', "Pastors Office", 'Extension Building'];
        $valid = fn($rows, $id) => in_array($id, array_map(fn($r) => (int)$r['id'], $rows), true);
        if (!$valid($teachers, $teacherId) || !$valid($lessons, $lessonId) || !$valid($batches, $batchId) || !valid_date($date) || !in_array($mode, ['Onsite', 'Online'], true) || !in_array($roomType, $roomTypes, true)) flash('err', 'Choose a valid teacher, lesson, Leadership Development Level, class date, class type, and room type.');
        else {
            $sessions[] = ['id' => new_id($sessions), 'teacher_id' => $teacherId, 'lesson_id' => $lessonId, 'batch_id' => $batchId, 'class_date' => $date, 'delivery_mode' => $mode, 'room_type' => $roomType];
            save_data('class_sessions', $sessions);
            flash('modal', 'Session Created');
        }
    } elseif ($action === 'delete') {
        $id = (int)($_POST['id'] ?? 0);
        $sessions = array_values(array_filter($sessions, fn($s) => (int)$s['id'] !== $id));
        save_data('class_sessions', $sessions);
        $attendance = load_data('class_attendance');
        unset($attendance[(string)$id]);
        save_data('class_attendance', $attendance);
        flash('ok', 'Class session and its attendance record deleted.');
    }
    header('Location: class-sessions.php#session-register');
    exit;
}
usort($sessions, fn($a, $b) => strcmp($a['class_date'], $b['class_date']));
>>>>>>> origin/Frontend
$page_title = 'Class Session Management';
$bodyClass  = 'class-sessions-page';
$active     = 'leadership';
$subtitle   = 'Admin only · Schedule classes and manage attendance';
include __DIR__ . '/includes/header.php';
?>
<section class="dashboard-folder-home" id="class-session-folders" aria-labelledby="classSessionFolderTitle">
    <div class="folder-section-heading">
        <div>
            <small>LEADERSHIP DEVELOPMENT</small>
            <h2 id="classSessionFolderTitle">Class Session folders</h2>
            <p>Choose a folder to view one part of class session management.</p>
        </div>
    </div>
    <a class="btn ghost small class-session-back-link" href="leadership.php#leadership-folders">← Back to Leadership folders</a>
    <div class="dashboard-folder-grid">
<<<<<<< HEAD
        <a class="dashboard-folder folder-events" href="#session-register">
            <span class="folder-tab"></span>
            <span class="folder-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4m8-4v4M3 10h18"/>
                </svg>
            </span>
            <strong>Session Register</strong>
            <span>Review sessions and take attendance</span>
            <small><span class="js-session-count">0 sessions</span> <b aria-hidden="true">→</b></small>
        </a>
        <a class="dashboard-folder folder-attendance" href="#create-session">
            <span class="folder-tab"></span>
            <span class="folder-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 5v14M5 12h14"/>
                </svg>
            </span>
            <strong>Create Class Session</strong>
            <span>Schedule a lesson for a batch</span>
            <small>Session setup <b aria-hidden="true">→</b></small>
        </a>
=======
        <a class="dashboard-folder folder-events" href="#session-register"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4m8-4v4M3 10h18"/></svg></span><strong>Session Register</strong><span>Review sessions and take attendance</span><small><?= count($sessions) ?> sessions <b aria-hidden="true">→</b></small></a>
        <a class="dashboard-folder folder-attendance" href="#create-session"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg></span><strong>Create Class Session</strong><span>Schedule a lesson for a development level</span><small>Session setup <b aria-hidden="true">→</b></small></a>
>>>>>>> origin/Frontend
    </div>
</section>

<div class="dashboard-folder-toolbar" id="classSessionFolderToolbar" hidden>
    <a class="btn ghost small" href="#class-session-folders">← All folders</a>
    <span id="activeClassSessionFolderName"></span>
</div>

<section class="ld-folders" aria-label="Leadership Development folders">
<<<<<<< HEAD
    <a class="ld-folder folder-enroll" href="leadership.php#enroll-student">
        <span class="ld-folder-icon">＋</span>
        <strong>Enroll a Student</strong>
        <small>Add a student and assign a batch</small>
        <span class="ld-folder-meta">Enrollment</span>
        <span class="ld-folder-arrow" aria-hidden="true">→</span>
    </a>
    <a class="ld-folder folder-manage active" href="#create-session">
        <span class="ld-folder-icon">▦</span>
        <strong>Class Session Management</strong>
        <small>Create sessions and record class attendance</small>
        <span class="ld-folder-meta">Manage classes</span>
        <span class="ld-folder-arrow" aria-hidden="true">→</span>
    </a>
    <a class="ld-folder folder-register" href="leadership.php#student-register">
        <span class="ld-folder-icon">▤</span>
        <strong>Register of Students for Leadership Development</strong>
        <small>Browse students and their assigned batches</small>
        <span class="ld-folder-meta">Student register</span>
        <span class="ld-folder-arrow" aria-hidden="true">→</span>
    </a>
    <a class="ld-folder folder-schedule" href="#session-register">
        <span class="ld-folder-icon">✓</span>
        <strong>Scheduled Class Sessions</strong>
        <small>View scheduled lessons, teachers, and batches</small>
        <span class="ld-folder-meta js-session-count">0 sessions</span>
        <span class="ld-folder-arrow" aria-hidden="true">→</span>
    </a>
=======
    <a class="ld-folder folder-enroll" href="leadership.php#enroll-student"><span class="ld-folder-icon">＋</span><strong>Enroll a Student</strong><small>Add a student and assign a development level</small><span class="ld-folder-meta">Enrollment</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
    <a class="ld-folder folder-manage active" href="#create-session"><span class="ld-folder-icon">▦</span><strong>Class Session Management</strong><small>Create sessions and record class attendance</small><span class="ld-folder-meta">Manage classes</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
    <a class="ld-folder folder-register" href="leadership.php#student-register"><span class="ld-folder-icon">▤</span><strong>Register of Students for Leadership Development</strong><small>Browse students and their development levels</small><span class="ld-folder-meta">Student register</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
    <a class="ld-folder folder-schedule" href="#session-register"><span class="ld-folder-icon">✓</span><strong>Scheduled Class Sessions</strong><small>View scheduled lessons, teachers, and development levels</small><span class="ld-folder-meta"><?= count($sessions) ?> sessions</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
>>>>>>> origin/Frontend
</section>

<section class="session-management-layout">
    <div class="card class-session-folder-content" id="create-session" data-folder-name="Create Class Session">
<<<<<<< HEAD
        <h2 id="sessionFormHeading">Create Class Session</h2>
        <form id="classSessionForm" method="post">
            <input type="hidden" id="sessionClassId" name="class_id" value="0">
            <div class="field">
                <label for="teacher">Teacher</label>
                <select id="teacher" name="teacher_id" required>
                    <option value="">Loading teachers...</option>
                </select>
            </div>
            <div class="field">
                <label for="lesson">Lesson</label>
                <select id="lesson" name="lesson_id" required>
                    <option value="">Loading lessons...</option>
                </select>
            </div>
            <div class="field">
                <label for="batch">Batch</label>
                <select id="batch" name="batch_id" required>
                    <option value="">Loading batches...</option>
                </select>
            </div>
            <div class="field">
                <label for="class-date">Class Date</label>
                <input id="class-date" type="date" name="class_date" required>
            </div>
            <div class="field">
                <label for="delivery">Delivery Mode</label>
                <select id="delivery" name="delivery_mode" required>
                    <option value="Onsite">Onsite</option>
                    <option value="Online">Online</option>
                </select>
            </div>
            <div class="field">
                <label for="room-type">Room Type</label>
                <select id="room-type" name="room_type" required>
=======
        <h2>Create Class Session</h2>
        <form method="post"><input type="hidden" name="action" value="create">
            <div class="field"><label for="teacher">Teacher</label><select id="teacher" name="teacher_id" required><?php foreach ($teachers as $row): ?><option value="<?= (int)$row['id'] ?>"><?= h($row['name']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="lesson">Lesson</label><select id="lesson" name="lesson_id" required><?php foreach ($lessons as $row): ?><option value="<?= (int)$row['id'] ?>"><?= h($row['title']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="development-level">Leadership Development Level</label><select id="development-level" name="level" required><?php foreach ($levelBatchIds as $level => $id): ?><option value="<?= h($level) ?>"><?= h($level) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="class-date">Class Date</label><input id="class-date" type="date" name="class_date" required></div>
            <div class="field"><label for="delivery">Class Type</label><select id="delivery" name="delivery_mode" required>
                    <option>Onsite</option>
                    <option>Online</option>
                </select></div>
            <div class="field"><label for="room-type">Room Type</label><select id="room-type" name="room_type" required>
>>>>>>> origin/Frontend
                    <option value="">Select a room type</option>
                    <option value="Annex">Annex</option>
                    <option value="Worship Hall">Worship Hall</option>
                    <option value="Pastors Office">Pastors Office</option>
                    <option value="Extension Building">Extension Building</option>
                </select>
            </div>
            <div class="form-actions">
                <button class="btn" id="sessionSubmitBtn" type="submit">Create Session</button>
                <button class="btn ghost" id="cancelEditSessionBtn" type="button" hidden>Cancel Edit</button>
            </div>
        </form>
    </div>

    <div class="card class-session-folder-content" id="session-register" data-folder-name="Session Register">
        <h2>Session Register</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Lesson</th>
                        <th>Teacher</th>
                        <th>Leadership Development Level</th>
                        <th>Date</th>
                        <th>Mode</th>
                        <th>Room Type</th>
                        <th>Attendance</th>
                        <th>Actions</th>
                    </tr>
                </thead>
<<<<<<< HEAD
                <tbody id="classSessionsTbody">
                    <tr>
                        <td colspan="8" class="empty-note">Loading class sessions...</td>
                    </tr>
                </tbody>
=======
                <tbody>
                    <?php foreach ($sessions as $session): ?><tr>
                            <td><?= h(catalog_name('lessons', (int)$session['lesson_id'])) ?></td>
                            <td><?= h(catalog_name('teachers', (int)$session['teacher_id'])) ?></td>
                            <td><?= h($levelForBatch((int)$session['batch_id'])) ?></td>
                            <td><?= h(date('M j, Y', strtotime($session['class_date']))) ?></td>
                            <td><?= h($session['delivery_mode']) ?></td>
                            <td><?= h($session['room_type'] ?? '—') ?></td>
                            <td><a class="btn small" href="class-attendance.php?id=<?= (int)$session['id'] ?>">Take attendance</a></td>
                            <td>
                                <form method="post" class="delete-session-form"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$session['id'] ?>"><button class="btn small danger" type="submit">Delete</button></form>
                            </td>
                        </tr><?php endforeach; ?>
                    <?php if (!$sessions): ?><tr>
                            <td colspan="8" class="empty-note">No class sessions yet.</td>
                        </tr><?php endif; ?></tbody>
>>>>>>> origin/Frontend
            </table>
        </div>
    </div>
</section>
<<<<<<< HEAD
<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="js/class_sessions.js"></script>
=======
<dialog class="action-notice session-delete-dialog" id="sessionDeleteDialog" aria-labelledby="sessionDeleteTitle">
    <small class="eyebrow">Confirm deletion</small>
    <h2 id="sessionDeleteTitle">Are you sure you want to delete this session?</h2>
    <div class="session-delete-actions"><button type="button" class="btn ghost" id="cancelSessionDelete">Cancel</button><button type="button" class="btn danger" id="confirmSessionDelete">Delete Session</button></div>
</dialog>
<script>
  (function() {
    var deleteDialog = document.getElementById('sessionDeleteDialog');
    var deleteForm = null;
    document.querySelectorAll('.delete-session-form').forEach(function(form) {
      form.addEventListener('submit', function(event) {
        event.preventDefault();
        deleteForm = form;
        deleteDialog.showModal();
      });
    });
    document.getElementById('cancelSessionDelete').addEventListener('click', function() {
      deleteForm = null;
      deleteDialog.close();
    });
    document.getElementById('confirmSessionDelete').addEventListener('click', function() {
      if (deleteForm) HTMLFormElement.prototype.submit.call(deleteForm);
    });
    deleteDialog.addEventListener('click', function(event) {
      if (event.target === deleteDialog) { deleteForm = null; deleteDialog.close(); }
    });

    var folderHome = document.getElementById('class-session-folders');
    var toolbar = document.getElementById('classSessionFolderToolbar');
    var folderName = document.getElementById('activeClassSessionFolderName');
    var contents = Array.prototype.slice.call(document.querySelectorAll('.class-session-folder-content'));
    var links = Array.prototype.slice.call(folderHome.querySelectorAll('.dashboard-folder'));

    function showFolder(id, smooth) {
      var target = contents.find(function(section) { return section.id === id; });
      if (!target) {
        contents.forEach(function(section) { section.hidden = true; });
        links.forEach(function(link) { link.classList.remove('active'); });
        folderHome.hidden = false;
        toolbar.hidden = true;
        if (smooth) folderHome.scrollIntoView({ behavior: 'smooth', block: 'start' });
        return;
      }
      folderHome.hidden = true;
      toolbar.hidden = false;
      folderName.textContent = target.dataset.folderName;
      contents.forEach(function(section) { section.hidden = section !== target; });
      links.forEach(function(link) { link.classList.toggle('active', link.hash === '#' + id); });
      if (smooth) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    links.forEach(function(link) {
      link.addEventListener('click', function(event) {
        event.preventDefault();
        history.pushState(null, '', link.hash);
        showFolder(link.hash.slice(1), true);
      });
    });
    toolbar.querySelector('a').addEventListener('click', function(event) {
      event.preventDefault();
      history.pushState(null, '', '#class-session-folders');
      showFolder('class-session-folders', true);
    });
    window.addEventListener('popstate', function() { showFolder(window.location.hash.slice(1), false); });
    showFolder(window.location.hash.slice(1), false);
  })();
</script>
    <?php include __DIR__ . '/includes/footer.php'; ?>
>>>>>>> origin/Frontend
