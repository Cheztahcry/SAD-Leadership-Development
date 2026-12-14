<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/includes/functions.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$classId = (int)($_GET['id'] ?? $_GET['class_id'] ?? 0);
if ($classId < 1) {
    http_response_code(400);
    exit('Invalid class session ID.');
}

$page_title = 'Session Attendance';
$active     = 'leadership';
$subtitle   = 'Admin only · Record class attendance';
include __DIR__ . '/includes/header.php';
?>
<section class="card" id="classAttendanceCard" data-class-id="<?= $classId ?>">
    <div class="toolbar">
        <div>
            <small id="sessionBatchBadge">LOADING SESSION...</small>
            <h2 id="sessionHeading">Session Attendance</h2>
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

<script src="/js/class_attendance.js?v=<?= file_exists(__DIR__ . '/js/class_attendance.js') ? filemtime(__DIR__ . '/js/class_attendance.js') : time() ?>"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>