<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();
$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$session = null;
foreach (load_data('class_sessions') as $row) if ((int)$row['id'] === $id) $session = $row;
if (!$session) {
    http_response_code(404);
    exit('Class session not found.');
}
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
    flash('ok', 'Attendance saved for ' . count($present) . ' of ' . count($students) . ' students.');
    header('Location: class-attendance.php?id=' . $id);
    exit;
}
$page_title = 'Session Attendance';
$active = 'leadership';
$subtitle = 'Admin only · Record class attendance';
include __DIR__ . '/includes/header.php';
?>
<section class="card">
    <h2><?= h(catalog_name('lessons', (int)$session['lesson_id'])) ?> attendance</h2>
    <p class="hint"><?= h(catalog_name('teachers', (int)$session['teacher_id'])) ?> · <?= h($sessionLevel) ?> · <?= h(date('F j, Y', strtotime($session['class_date']))) ?> · <?= h($session['delivery_mode']) ?> · <?= h($session['room_type'] ?? '—') ?></p>
    <p class="hint">Attendance contributes to each student's completion count for the 10 required lessons.</p>
    <form method="post"><input type="hidden" name="id" value="<?= $id ?>">
        <div class="check-list">
            <?php foreach ($students as $student): ?><label><input type="checkbox" name="present[]" value="<?= (int)$student['id'] ?>" <?= in_array((int)$student['id'], $present, true) ? 'checked' : '' ?>><?= h($student['name']) ?></label><?php endforeach; ?>
        </div>
        <div class="attendance-actions">
            <?php if ($students): ?><button class="btn" type="submit">Save Attendance</button><?php else: ?><p class="empty-note">No students are enrolled in this batch.</p><?php endif; ?>
            <a class="btn ghost" href="class-sessions.php">Back to Sessions</a>
        </div>
    </form>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
