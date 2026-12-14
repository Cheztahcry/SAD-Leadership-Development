<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';

use Handlers\AccountHandler;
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
    </div>
</section>

<div class="dashboard-folder-toolbar" id="classSessionFolderToolbar" hidden>
    <a class="btn ghost small" href="#class-session-folders">← All folders</a>
    <span id="activeClassSessionFolderName"></span>
</div>

<section class="ld-folders" aria-label="Leadership Development folders">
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
</section>

<section class="session-management-layout">
    <div class="card class-session-folder-content" id="create-session" data-folder-name="Create Class Session">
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
                        <th>Batch</th>
                        <th>Date</th>
                        <th>Mode</th>
                        <th>Room Type</th>
                        <th>Attendance</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody id="classSessionsTbody">
                    <tr>
                        <td colspan="8" class="empty-note">Loading class sessions...</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="js/class_sessions.js"></script>