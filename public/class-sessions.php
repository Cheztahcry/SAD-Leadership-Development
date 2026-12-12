<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();
$teachers = load_data('teachers');
$lessons = load_data('lessons');
$batches = load_data('batches');
$sessions = load_data('class_sessions');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'create') {
        $teacherId = (int)($_POST['teacher_id'] ?? 0);
        $lessonId = (int)($_POST['lesson_id'] ?? 0);
        $batchId = (int)($_POST['batch_id'] ?? 0);
        $date = $_POST['class_date'] ?? '';
        $mode = $_POST['delivery_mode'] ?? '';
        $roomType = $_POST['room_type'] ?? '';
        $roomTypes = ['Annex', 'Worship Hall', "Pastors Office", 'Extension Building'];
        $valid = fn($rows, $id) => in_array($id, array_map(fn($r) => (int)$r['id'], $rows), true);
        if (!$valid($teachers, $teacherId) || !$valid($lessons, $lessonId) || !$valid($batches, $batchId) || !valid_date($date) || !in_array($mode, ['Onsite', 'Online'], true) || !in_array($roomType, $roomTypes, true)) flash('err', 'Choose a valid teacher, lesson, batch, class date, delivery mode, and room type.');
        else {
            $sessions[] = ['id' => new_id($sessions), 'teacher_id' => $teacherId, 'lesson_id' => $lessonId, 'batch_id' => $batchId, 'class_date' => $date, 'delivery_mode' => $mode, 'room_type' => $roomType];
            save_data('class_sessions', $sessions);
            flash('ok', 'Class session created. Its attendance window is now available.');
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
    header('Location: class-sessions.php');
    exit;
}
usort($sessions, fn($a, $b) => strcmp($a['class_date'], $b['class_date']));
$page_title = 'Class Session Management';
$active = 'leadership';
$subtitle = 'Admin only · Schedule classes and manage attendance';
include __DIR__ . '/includes/header.php';
?>
<section class="ld-folders" aria-label="Leadership Development folders">
    <a class="ld-folder folder-enroll" href="leadership.php#enroll-student"><span class="ld-folder-icon">＋</span><strong>Enroll a Student</strong><small>Add a student and assign a batch</small><span class="ld-folder-meta">Enrollment</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
    <a class="ld-folder folder-manage active" href="#create-session"><span class="ld-folder-icon">▦</span><strong>Class Session Management</strong><small>Create sessions and record class attendance</small><span class="ld-folder-meta">Manage classes</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
    <a class="ld-folder folder-register" href="leadership.php#student-register"><span class="ld-folder-icon">▤</span><strong>Register of Students for Leadership Development</strong><small>Browse students and their assigned batches</small><span class="ld-folder-meta">Student register</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
    <a class="ld-folder folder-schedule" href="#session-register"><span class="ld-folder-icon">✓</span><strong>Scheduled Class Sessions</strong><small>View scheduled lessons, teachers, and batches</small><span class="ld-folder-meta"><?= count($sessions) ?> sessions</span><span class="ld-folder-arrow" aria-hidden="true">→</span></a>
</section>
<section class="session-management-layout">
    <div class="card" id="create-session">
        <h2>Create Class Session</h2>
        <form method="post"><input type="hidden" name="action" value="create">
            <div class="field"><label for="teacher">Teacher</label><select id="teacher" name="teacher_id" required><?php foreach ($teachers as $row): ?><option value="<?= (int)$row['id'] ?>"><?= h($row['name']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="lesson">Lesson</label><select id="lesson" name="lesson_id" required><?php foreach ($lessons as $row): ?><option value="<?= (int)$row['id'] ?>"><?= h($row['title']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="batch">Batch</label><select id="batch" name="batch_id" required><?php foreach ($batches as $row): ?><option value="<?= (int)$row['id'] ?>"><?= h($row['name']) ?></option><?php endforeach; ?></select></div>
            <div class="field"><label for="class-date">Class Date</label><input id="class-date" type="date" name="class_date" required></div>
            <div class="field"><label for="delivery">Delivery Mode</label><select id="delivery" name="delivery_mode" required>
                    <option>Onsite</option>
                    <option>Online</option>
                </select></div>
            <div class="field"><label for="room-type">Room Type</label><select id="room-type" name="room_type" required>
                    <option value="">Select a room type</option>
                    <option value="Annex">Annex</option>
                    <option value="Worship Hall">Worship Hall</option>
                    <option value="Pastors Office">Pastors Office</option>
                    <option value="Extension Building">Extension Building</option>
                </select></div>
            <button class="btn" type="submit">Create Session</button>
        </form>
    </div>
    <div class="card" id="session-register">
        <h2>Session Register</h2>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Lesson</th>
                        <th>Teacher</th>
                        <th>Batch</th>
                        <th>Date</th>
                        <th>Mode</th>
                        <th>Room Type</th>
                        <th>Attendance</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $session): ?><tr>
                            <td><?= h(catalog_name('lessons', (int)$session['lesson_id'])) ?></td>
                            <td><?= h(catalog_name('teachers', (int)$session['teacher_id'])) ?></td>
                            <td><?= h(catalog_name('batches', (int)$session['batch_id'])) ?></td>
                            <td><?= h(date('M j, Y', strtotime($session['class_date']))) ?></td>
                            <td><?= h($session['delivery_mode']) ?></td>
                            <td><?= h($session['room_type'] ?? '—') ?></td>
                            <td><a class="btn small" href="class-attendance.php?id=<?= (int)$session['id'] ?>">Take attendance</a></td>
                            <td>
                                <form method="post" onsubmit="return confirm('Delete this session and its attendance?')"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$session['id'] ?>"><button class="btn small danger" type="submit">Delete</button></form>
                            </td>
                        </tr><?php endforeach; ?>
                    <?php if (!$sessions): ?><tr>
                            <td colspan="8" class="empty-note">No class sessions yet.</td>
                        </tr><?php endif; ?></tbody>
            </table>
        </div>
    </div>
    <?php include __DIR__ . '/includes/footer.php'; ?>
