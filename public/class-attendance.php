<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
<<<<<<< HEAD

$classId = (int)($_GET['id'] ?? $_GET['class_id'] ?? 0);
if ($classId < 1) {
    http_response_code(400);
    exit('Invalid class session ID.');
=======
$batches = load_data('batches');
$developmentLevels = ['LD1', 'LD2', 'LD3', 'LD4'];
$sessionLevel = '—';
foreach ($batches as $index => $batch) if ((int)($batch['id'] ?? 0) === (int)$session['batch_id']) { $sessionLevel = $developmentLevels[$index] ?? '—'; break; }
$students = array_values(array_filter(load_data('leadership_students'), fn($s) => (int)$s['batch_id'] === (int)$session['batch_id']));
$attendance = load_data('class_attendance');
$present = array_map('intval', $attendance[(string)$id] ?? []);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $validIds = array_map(fn($s) => (int)$s['id'], $students);
    $present = array_values(array_unique(array_intersect(array_map('intval', $_POST['present'] ?? []), $validIds)));
    $attendance[(string)$id] = $present;
    save_data('class_attendance', $attendance);
    flash('modal', 'Attendance Saved');
    header('Location: class-attendance.php?id=' . $id);
    exit;
>>>>>>> origin/Frontend
}

$page_title = 'Session Attendance';
$active     = 'leadership';
$subtitle   = 'Admin only · Record class attendance';
include __DIR__ . '/includes/header.php';
?>
<<<<<<< HEAD
<section class="card" id="classAttendanceCard" data-class-id="<?= $classId ?>">
    <div class="toolbar">
        <div>
            <small id="sessionBatchBadge">LOADING SESSION...</small>
            <h2 id="sessionHeading">Session Attendance</h2>
=======
<section class="card">
    <h2><?= h(catalog_name('lessons', (int)$session['lesson_id'])) ?> attendance</h2>
    <p class="hint"><?= h(catalog_name('teachers', (int)$session['teacher_id'])) ?> · <?= h($sessionLevel) ?> · <?= h(date('F j, Y', strtotime($session['class_date']))) ?> · <?= h($session['delivery_mode']) ?> · <?= h($session['room_type'] ?? '—') ?></p>
    <p class="hint">Attendance contributes to each student's completion count for the 10 required lessons.</p>
    <form method="post"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="check-list">
            <?php foreach ($students as $student): ?><label><input type="checkbox" name="present[]" value="<?= (int)$student['id'] ?>" <?= in_array((int)$student['id'], $present, true) ? 'checked' : '' ?>><?= h($student['name']) ?></label><?php endforeach; ?>
>>>>>>> origin/Frontend
        </div>
        <span class="tag new" id="attendancePresentCount">0 / 0 present</span>
    </div>

    <p class="hint" id="sessionMeta">Loading session details...</p>
    <p class="hint">Attendance contributes to each student's completion count for the 10 required lessons (including online make-up sessions).</p>

    <form id="classAttendanceForm">
        <input type="hidden" name="class_id" id="attendanceClassId" value="<?= $classId ?>">

        <div class="filter-bar" style="margin-bottom: 12px;">
            <button type="button" class="btn ghost small" id="markAllPresentBtn">Mark All Present</button>
            <button type="button" class="btn ghost small" id="clearAllPresentBtn">Uncheck All</button>
        </div>

        <div class="check-list" id="attendanceRosterList">
            <p class="empty-note">Loading enrolled students...</p>
        </div>

        <div class="attendance-actions" style="margin-top: 16px;">
            <button class="btn" id="saveAttendanceBtn" type="submit" disabled>Save Attendance</button>
            <a class="btn ghost" href="class-sessions.php#session-register">Back to Sessions</a>
        </div>
    </form>
</section>

<script src="/js/class_attendance.js?v=<?= filemtime(__DIR__ . '/js/class_attendance.js') ?>"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>