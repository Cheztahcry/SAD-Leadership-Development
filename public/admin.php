<?php
require_once __DIR__ . '/includes/functions.php';

$eventPlaces = ['Annex', 'Worship Hall', 'Pastors Office', 'Extension Building'];
$memberCellLeaderOptions = ['LD 1', 'LD 2', 'LD 3', 'LD 4'];
$memberNetworkLeaderOptions = ['Network Leader 1', 'Network Leader 2', 'Network Leader 3'];
$communityOptions = ['Kid', 'Teen', 'Young Adult', 'Woman', 'Man'];

[$ym, $selected] = calendar_params();

if (empty($_SESSION['admin_member_csrf'])) {
    $_SESSION['admin_member_csrf'] = bin2hex(random_bytes(32));
}
if (empty($_SESSION['admin_feedback_csrf'])) {
    $_SESSION['admin_feedback_csrf'] = bin2hex(random_bytes(32));
}

$page_title = 'Welcome back, Administrator';
$active = 'admin';
$subtitle = "Here's what's happening in your ministry today.";
$bodyClass = 'admin-page';
include __DIR__ . '/includes/header.php';
?>
<div class="admin-welcome">
  <div>
    <span><?= h(date('l, F j')) ?></span>
  </div>
</div>

<section class="stats dashboard-stats" id="dashboardStats">
  <article class="stat">
    <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <circle cx="9" cy="8" r="4" />
        <path d="M2 21c0-4 3-7 7-7 2 0 4 1 5 2M18 8v6M15 11h6" />
      </svg></div>
    <div><span>Registered members</span><b id="statRegisteredMembers">0</b><small>Community directory</small></div>
  </article>
  <article class="stat">
    <div class="stat-icon gold"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <rect x="4" y="3" width="16" height="18" rx="2" />
        <path d="M8 8h8M8 12h8M8 16l2 2 4-4" />
      </svg></div>
    <div><span>Present today</span><b id="statPresentToday">0</b><small>Attendance in progress</small></div>
  </article>
  <article class="stat">
    <div class="stat-icon dark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <rect x="3" y="5" width="18" height="16" rx="2" />
        <path d="M8 3v4M16 3v4M3 10h18" />
      </svg></div>
    <div><span>Upcoming events</span><b id="statUpcomingEvents">0</b><small>Next on <?= h(date('F j', strtotime($selected))) ?></small></div>
  </article>
  <article class="stat">
    <div class="stat-icon soft"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <circle cx="12" cy="12" r="9" />
        <path d="M12 7v5l3 2" />
      </svg></div>
    <div><span>Attendance rate</span><b id="statAttendanceRate">0%</b><small><?= h(date('l, F j', strtotime($selected))) ?></small></div>
  </article>
</section>

<section class="dashboard-folder-home" id="dashboard-folders" aria-labelledby="dashboardFolderTitle">
  <div class="folder-section-heading">
    <div><small>ADMIN WORKSPACE</small>
      <h2 id="dashboardFolderTitle">Dashboard folders</h2>
      <p>Choose a folder to view and manage its records.</p>
    </div>
  </div>
  <div class="dashboard-folder-grid">
    <a class="dashboard-folder folder-pending" href="#pending-registrations"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="m5 12 4 4L19 6" />
        </svg></span><strong>Pending Registrations</strong><span>Review and approve new registrations</span><small><span id="folderPendingCount">0</span> awaiting review <b aria-hidden="true">→</b></small></a>
    <a class="dashboard-folder folder-members" href="#recent"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="9" cy="8" r="3" />
          <path d="M3 20v-1a6 6 0 0 1 12 0v1M18 8v6m-3-3h6" />
        </svg></span><strong>Recent Members</strong><span>Search and manage approved members</span><small><span id="folderMembersCount">0</span> members <b aria-hidden="true">→</b></small></a>
    <a class="dashboard-folder folder-enrollees" href="#recent-enrollees"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="4" y="3" width="16" height="18" rx="2" />
          <path d="M8 8h8M8 12h8M8 16h5" />
        </svg></span><strong>Recent Enrollees</strong><span>Find leadership students and batches</span><small><span id="folderEnrolleesCount">0</span> enrollees <b aria-hidden="true">→</b></small></a>
    <a class="dashboard-folder folder-events" href="#events"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="5" width="18" height="16" rx="2" />
          <path d="M8 3v4m8-4v4M3 10h18" />
        </svg></span><strong>Upcoming Events</strong><span>Review dates and manage events</span><small><span id="folderEventsCount">0</span> upcoming events <b aria-hidden="true">→</b></small></a>
    <a class="dashboard-folder folder-attendance" href="#attendance"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="4" y="3" width="16" height="18" rx="2" />
          <path d="m8 12 2.5 2.5L16 9" />
        </svg></span><strong>Attendance Checklist</strong><span>Record attendance for members</span><small><span id="folderPresentCount">0</span> present <b aria-hidden="true">→</b></small></a>
    <a class="dashboard-folder folder-feedback" href="#feedback"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z" />
        </svg></span><strong>Feedback</strong><span>Review suggestions, complaints, and requests</span><small><span id="folderFeedbackCount">0</span> submissions <b aria-hidden="true">→</b></small></a>
  </div>
</section>

<section class="card pending-registrations dashboard-folder-content" id="feedback" data-folder-name="Feedback">
  <div class="panel-heading">
    <div><small>USER MESSAGES</small>
      <h2>Feedback</h2>
    </div><span class="tag" id="feedbackBadgeCount">0 submissions</span>
  </div>
  <div class="table-wrap" id="feedbackTableWrap" hidden>
    <table class="pending-table">
      <thead>
        <tr>
          <th>Type</th>
          <th>Name</th>
          <th>Section</th>
          <th>Message</th>
          <th>Attachment</th>
          <th>Submitted</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody id="feedbackTbody"></tbody>
    </table>
  </div>
  <p class="empty-note" id="feedbackEmptyNote">Wala pang natatanggap na feedback.</p>
</section>

<div class="dashboard-folder-toolbar" id="dashboardFolderToolbar" hidden>
  <a class="btn ghost small" href="#dashboard-folders">← All folders</a>
  <span id="activeFolderName"></span>
</div>

<section class="card pending-registrations dashboard-folder-content" id="pending-registrations" data-folder-name="Pending Registrations">
  <div class="panel-heading">
    <div><small>REVIEW QUEUE</small>
      <h2>Pending Registrations</h2>
    </div>
    <span class="tag" id="pendingBadgeCount">0 awaiting review</span>
  </div>
  <div class="table-wrap pending-table-wrap" id="pendingTableWrap" hidden>
    <table class="pending-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Middle Name</th>
          <th>Last Name</th>
          <th>Birthday</th>
          <th>Cell Leader</th>
          <th>Network Leader</th>
          <th>Community</th>
          <th>Phone Number</th>
          <th>FB Messenger</th>
          <th>Email Address</th>
          <th>Submitted</th>
          <th>Review</th>
        </tr>
      </thead>
      <tbody id="pendingTbody"></tbody>
    </table>
  </div>
  <p class="empty-note" id="pendingEmptyNote">There are no registrations waiting for review.</p>
</section>

<section class="admin-grid dashboard-panels">
  <div class="card panel dashboard-folder-content" id="recent" data-folder-name="Recent Members">
    <div class="panel-heading">
      <div><small>MEMBERS</small>
        <h2>Recent Members</h2>
      </div>
    </div>

    <div class="member-search-line">
      <label class="panel-search member-main-search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="11" cy="11" r="6" />
          <path d="M16 16l4 4" />
        </svg>
        <span class="sr-only">Search all member details</span><input type="search" id="memberSearch" placeholder="Search name, birthday, phone, Messenger, email..." autocomplete="off">
      </label>
      <button type="button" class="btn ghost small" id="clearMemberSearch">Clear Search</button>
    </div>
    <div class="member-filter-grid">
      <label class="filter-control"><span>Community</span><select id="memberCommunity">
          <option value="">All communities</option><?php foreach ($communityOptions as $value): ?><option value="<?= h($value) ?>"><?= h($value) ?></option><?php endforeach; ?>
        </select></label>
      <label class="filter-control"><span>Cell Leader</span><select id="memberCellLeader">
          <option value="">All Cell Leaders</option><?php foreach ($memberCellLeaderOptions as $value): ?><option value="<?= h($value) ?>"><?= h($value) ?></option><?php endforeach; ?>
        </select></label>
      <label class="filter-control"><span>Network Leader</span><select id="memberNetworkLeader">
          <option value="">All Network Leaders</option><?php foreach ($memberNetworkLeaderOptions as $value): ?><option value="<?= h($value) ?>"><?= h($value) ?></option><?php endforeach; ?>
        </select></label>
      <label class="filter-control"><span>Birthday</span><input type="date" id="memberBirthday"></label>
      <label class="filter-control"><span>Gender</span><select id="memberGender">
          <option value="">All genders</option>
          <option value="M">Male</option>
          <option value="F">Female</option>
        </select></label>
      <label class="filter-control"><span>Sort by</span><select id="memberSort">
          <option value="registered">Registration Date</option>
          <option value="name">Name</option>
          <option value="birthday">Birthday</option>
          <option value="community">Community</option>
          <option value="cell_leader">Cell Leader</option>
          <option value="network_leader">Network Leader</option>
        </select></label>
      <label class="filter-control"><span>Order</span><select id="memberOrder">
          <option value="desc">DESC</option>
          <option value="asc">ASC</option>
        </select></label>
      <label class="filter-control"><span>Rows per page</span><select id="memberPerPage">
          <option value="10">10</option>
          <option value="25">25</option>
          <option value="50">50</option>
        </select></label>
      <button type="button" class="btn ghost small reset-filters" id="resetMemberFilters">Reset Filters</button>
    </div>
    <div class="member-results-summary"><strong id="memberResultCount" aria-live="polite">Loading approved members...</strong></div>
    <div class="table-wrap member-directory-wrap">
      <table class="member-directory-table">
        <thead>
          <tr>
            <th>First Name</th>
            <th>Middle Name</th>
            <th>Last Name</th>
            <th>Birthday</th>
            <th>Cell Leader</th>
            <th>Network Leader</th>
            <th>Community</th>
            <th>Phone Number</th>
            <th>Email Address</th>
            <th>Facebook Messenger</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody id="memberSearchResults">
          <tr>
            <td colspan="11">Loading approved members...</td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="member-table-actions">
      <div class="member-pagination"><label class="sr-only" for="memberPerPage">Rows per page</label><button type="button" class="btn ghost small" id="memberPrevious" disabled>Previous</button><span id="memberPageInfo">Page 1 of 1</span><button type="button" class="btn ghost small" id="memberNext" disabled>Next</button></div><button type="button" class="btn ghost small" id="exportMembers">Export to Excel (.csv)</button><button type="button" class="btn small member-print-button" id="printMembers"><span aria-hidden="true">⎙</span> Print Members</button>
    </div>
  </div>

  <section class="card panel dashboard-folder-content" id="edit-member" data-folder-name="Edit Member">
    <div class="panel-heading">
      <div><small>MEMBER DIRECTORY</small>
        <h2>Edit Member Information</h2>
      </div>
    </div>
    <div id="editMemberContainer">
      <p class="empty-note">Pumili ng member sa Recent Members para i-edit ang impormasyon.</p>
    </div>
  </section>

  <div class="card panel dashboard-folder-content" id="recent-enrollees" data-folder-name="Recent Enrollees">
    <div class="panel-heading">
      <div><small>LEADERSHIP DEVELOPMENT</small>
        <h2>Recent Enrollees</h2>
      </div>
      <a href="leadership.php">View register <span>&rsaquo;</span></a>
    </div>
    <div class="enrollee-search-row">
      <label class="panel-search">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
          <circle cx="11" cy="11" r="6" />
          <path d="M16 16l4 4" />
        </svg>
        <span class="sr-only">Search enrollee names</span><input type="search" id="enrolleeNameSearch" placeholder="Search first or last name...">
      </label>
      <label class="filter-control"><span>Batch</span><select id="enrolleeBatch">
          <option value="">All batches</option>
        </select></label>
    </div>
    <div id="enrolleeResultCount" class="member-results-summary" aria-live="polite">0 matching enrollees</div>
    <div class="table-wrap enrollee-directory-wrap">
      <table class="enrollee-directory-table">
        <thead>
          <tr>
            <th>First name</th>
            <th>Last name</th>
            <th>Batch</th>
          </tr>
        </thead>
        <tbody id="enrolleesTbody">
          <tr>
            <td colspan="3" class="empty-note">No Leadership Development enrollees yet.</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card panel event-panel dashboard-folder-content" id="events" data-folder-name="Upcoming Events">
    <div class="panel-heading">
      <div><small>MINISTRY SCHEDULE</small>
        <h2 id="eventPanelTitle">Upcoming Events</h2>
      </div>
      <button class="text-button" id="toggleEventForm" type="button">Add event +</button>
    </div>
    <div class="event-editor" id="eventEditor">
      <form id="eventForm">
        <input type="hidden" name="event_id" id="eventId" value="0">
        <div class="field"><label for="title">Event title</label><input type="text" id="title" name="event_title" required maxlength="80"></div>
        <div class="row2">
          <div class="field"><label for="edate">Date</label><input type="date" id="edate" name="event_date" required value="<?= h($selected) ?>"></div>
          <div class="field"><label for="etime">Time</label><input type="time" id="etime" name="event_time" value="09:00"></div>
        </div>
        <div class="field"><label for="place">Place</label><select id="place" name="location" required>
            <option value="">Select a place</option><?php foreach ($eventPlaces as $placeOption): ?><option value="<?= h($placeOption) ?>"><?= h($placeOption) ?></option><?php endforeach; ?>
          </select></div>
        <button class="btn" type="submit" id="eventSubmitBtn">Add Event</button>
        <button class="btn danger" type="button" id="cancelEventEdit" hidden>Cancel</button>
      </form>
    </div>

    <div class="event-list-modern" id="eventListModern" hidden></div>
    <p class="empty-note" id="eventsEmptyNote">No events this month.</p>
  </div>
</section>

<section class="card attendance-panel dashboard-folder-content" id="attendance" data-folder-name="Attendance Checklist">
  <div class="panel-heading">
    <div><small>MINISTRY SCHEDULE</small>
      <h2>Attendance Checklist</h2>
    </div>
    <div class="attendance-count"><strong id="attendancePresentCount">0</strong> / <span id="attendanceTotalCount">0</span> present</div>
  </div>
  <div class="selected-date"><small>SELECTED DATE</small><strong><?= h(date('l, F j', strtotime($selected))) ?></strong></div>
  <div class="att-layout dashboard-attendance">
    <div><?= render_calendar($ym, $selected, 'admin.php', [], '#attendance') ?></div>
    <div>
      <div id="selectedDateEvents"></div>
      <form id="attendanceChecklistForm">
        <input type="hidden" name="d" value="<?= h($selected) ?>">
        <div class="check-list dashboard-check-list" id="attendanceCheckList"></div>
        <p class="empty-note" id="attendanceEmptyNote">No registered members yet.</p>
        <button class="btn" type="submit" id="saveAttendanceBtn" hidden>Save attendance</button>
      </form>
    </div>
  </div>
</section>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="/js/admin.js?v=<?= file_exists(__DIR__ . '/js/admin.js') ? filemtime(__DIR__ . '/js/admin.js') : time() ?>" data-ym="<?= h($ym) ?>" data-selected="<?= h($selected) ?>"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>