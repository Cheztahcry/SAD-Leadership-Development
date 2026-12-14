<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();
$eventPlaces = ['Annex', 'Worship Hall', 'Pastors Office', 'Extension Building'];
$memberCellLeaderOptions = cell_leader_options();
$memberNetworkLeaderOptions = network_leader_options();

if (($_GET['ajax'] ?? '') === 'member_search') {
  header('Content-Type: application/json; charset=utf-8');
  header('Cache-Control: no-store, private');
  $members = load_data('members');
  $query = norm(clean($_GET['q'] ?? ''));
  $community = norm(clean($_GET['community'] ?? ''));
  $cellLeader = norm(clean($_GET['cell_leader'] ?? ''));
  $networkLeader = norm(clean($_GET['network_leader'] ?? ''));
  $gender = strtoupper(clean($_GET['gender'] ?? ''));
  $birthday = trim($_GET['birthday'] ?? '');
  $sortOptions = ['name', 'birthday', 'community', 'cell_leader', 'network_leader', 'registered'];
  $sort = in_array($_GET['sort'] ?? '', $sortOptions, true) ? $_GET['sort'] : 'registered';
  $direction = strtolower($_GET['direction'] ?? 'desc') === 'asc' ? 1 : -1;
  $perPage = (int)($_GET['per_page'] ?? 10);
  if (!in_array($perPage, [10, 25, 50], true)) $perPage = 10;
  $page = max(1, (int)($_GET['page'] ?? 1));
  if ($birthday !== '' && !valid_date($birthday)) $birthday = '';

  $filteredMembers = array_values(array_filter($members, function ($member) use ($query, $community, $cellLeader, $networkLeader, $gender, $birthday) {
    if ($community !== '' && norm($member['community'] ?? '') !== $community) return false;
    if ($cellLeader !== '' && norm($member['cell_leader'] ?? '') !== $cellLeader) return false;
    if ($networkLeader !== '' && norm($member['network_leader'] ?? '') !== $networkLeader) return false;
    if ($gender !== '' && strtoupper($member['gender'] ?? '') !== $gender) return false;
    if ($birthday !== '' && ($member['birthday'] ?? '') !== $birthday) return false;
    if ($query === '') return true;

    $fullName = implode(' ', array_filter([$member['firstname'] ?? '', $member['middle_name'] ?? '', $member['surname'] ?? '']));
    $firstAndLast = implode(' ', array_filter([$member['firstname'] ?? '', $member['surname'] ?? '']));
    $searchable = [
      $fullName,
      $firstAndLast,
      $member['firstname'] ?? '',
      $member['middle_name'] ?? '',
      $member['surname'] ?? '',
      $member['birthday'] ?? '',
      !empty($member['birthday']) ? date('F j, Y', strtotime($member['birthday'])) : '',
      $member['cell_leader'] ?? '',
      $member['network_leader'] ?? '',
      $member['community'] ?? '',
      $member['phone'] ?? '',
      $member['messenger'] ?? '',
      $member['email'] ?? '',
    ];
    foreach ($searchable as $value) if (strpos(norm((string)$value), $query) !== false) return true;
    return false;
  }));

  $sortValue = function ($member) use ($sort) {
    if ($sort === 'name') return implode(' ', array_filter([$member['firstname'] ?? '', $member['middle_name'] ?? '', $member['surname'] ?? '']));
    return $member[$sort] ?? '';
  };
  usort($filteredMembers, fn($a, $b) => $direction * strnatcasecmp((string)$sortValue($a), (string)$sortValue($b)));
  if (($_GET['format'] ?? '') === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="recent-members.csv"');
    echo "\xEF\xBB\xBF";
    $output = fopen('php://output', 'w');
    $csvSafe = function ($value): string {
      $value = (string)$value;
      return preg_match('/^[\t\r ]*[=+\-@]/', $value) ? "'" . $value : $value;
    };
    fputcsv($output, ['First Name', 'Middle Name', 'Last Name', 'Birthday', 'Date of Registration', 'Cell Leader', 'Network Leader', 'Community', 'Phone Number', 'Email Address', 'Facebook Messenger']);
    foreach ($filteredMembers as $member) {
      fputcsv($output, array_map($csvSafe, [
        $member['firstname'] ?? '', $member['middle_name'] ?? '', $member['surname'] ?? '',
        $member['birthday'] ?? '', $member['registered'] ?? '', $member['cell_leader'] ?? '',
        $member['network_leader'] ?? '', $member['community'] ?? '', $member['phone'] ?? '',
        $member['email'] ?? '', $member['messenger'] ?? '',
      ]));
    }
    fclose($output);
    exit;
  }
  $total = count($filteredMembers);
  $pages = max(1, (int)ceil($total / $perPage));
  $page = min($page, $pages);
  $records = array_slice($filteredMembers, ($page - 1) * $perPage, $perPage);
  echo json_encode(['records' => $records, 'total' => $total, 'page' => $page, 'pages' => $pages, 'per_page' => $perPage], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
  exit;
}

[$ym, $selected] = calendar_params();
$back = fn($anchor = '') => header('Location: admin.php?m=' . substr($_POST['d'] ?? $selected, 0, 7) . '&d=' . urlencode($_POST['d'] ?? $selected) . $anchor);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $action = $_POST['action'] ?? '';
  $pd = $_POST['d'] ?? '';
  if (!valid_date($pd)) {
    $_POST['d'] = $selected;
  }

  if ($action === 'accept_registration' || $action === 'reject_registration') {
    $pendingRegistrations = load_data('pending_registrations');
    $pendingId = (int)($_POST['id'] ?? 0);
    $pendingIndex = null;
    foreach ($pendingRegistrations as $index => $application) {
      if ((int)($application['id'] ?? 0) === $pendingId) {
        $pendingIndex = $index;
        break;
      }
    }
    if ($pendingIndex === null) {
      flash('err', 'Registration request not found.');
    } elseif ($action === 'reject_registration') {
      array_splice($pendingRegistrations, $pendingIndex, 1);
      save_data('pending_registrations', array_values($pendingRegistrations));
      flash('ok', 'Registration request rejected.');
    } else {
      $application = $pendingRegistrations[$pendingIndex];
      if (member_name_exists($application['surname'] ?? '', $application['firstname'] ?? '')) {
        flash('err', 'This person is already in the approved member list. The request remains pending.');
      } else {
        unset($application['id']);
        $members = load_data('members');
        $application['id'] = new_id($members);
        $members[] = $application;
        save_data('members', $members);
        array_splice($pendingRegistrations, $pendingIndex, 1);
        save_data('pending_registrations', array_values($pendingRegistrations));
        flash('modal', 'Student registration approved.');
      }
    }
    header('Location: admin.php#pending-registrations');
    exit;
  }

  if ($action === 'update_member') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['admin_member_csrf']) || !hash_equals((string)$_SESSION['admin_member_csrf'], $token)) {
      flash('err', 'Your session expired. Please try again.');
      header('Location: admin.php#recent');
      exit;
    }
    $members = load_data('members');
    $id = (int)($_POST['id'] ?? 0);
    $updated = [
      'firstname' => clean((string)($_POST['firstname'] ?? '')),
      'middle_name' => clean((string)($_POST['middle_name'] ?? '')),
      'surname' => clean((string)($_POST['surname'] ?? '')),
      'birthday' => trim((string)($_POST['birthday'] ?? '')),
      'gender' => strtoupper(clean((string)($_POST['gender'] ?? ''))),
      'cell_leader' => clean((string)($_POST['cell_leader'] ?? '')),
      'network_leader' => clean((string)($_POST['network_leader'] ?? '')),
      'community' => clean((string)($_POST['community'] ?? '')),
      'phone' => clean((string)($_POST['phone'] ?? '')),
      'messenger' => trim((string)($_POST['messenger'] ?? '')),
      'email' => clean((string)($_POST['email'] ?? '')),
    ];
    $allowedCellLeaders = $memberCellLeaderOptions;
    $allowedNetworkLeaders = $memberNetworkLeaderOptions;
    $valid = $updated['firstname'] !== '' && $updated['surname'] !== '' && valid_person_name($updated['firstname']) && valid_person_name($updated['surname'])
      && ($updated['middle_name'] === '' || valid_person_name($updated['middle_name']))
      && valid_date($updated['birthday']) && in_array($updated['gender'], ['M', 'F'], true)
      && in_array($updated['cell_leader'], $allowedCellLeaders, true) && in_array($updated['network_leader'], $allowedNetworkLeaders, true)
      && $updated['community'] !== '' && $updated['phone'] !== ''
      && filter_var($updated['messenger'], FILTER_VALIDATE_URL) && preg_match('/^https?:\/\//i', $updated['messenger'])
      && filter_var($updated['email'], FILTER_VALIDATE_EMAIL);
    $found = false;
    foreach ($members as &$member) {
      if ((int)($member['id'] ?? 0) === $id) {
        $member = array_merge($member, $updated);
        $found = true;
        break;
      }
    }
    unset($member);
    if (!$found) flash('err', 'Member not found.');
    elseif (!$valid) flash('err', 'Please check the member details. Names, birthday, contact details, and Messenger link must be valid.');
    else {
      save_data('members', $members);
      $leadershipStudents = load_data('leadership_students');
      $memberName = clean(implode(' ', array_filter([$updated['firstname'], $updated['middle_name'], $updated['surname']])));
      foreach ($leadershipStudents as &$student) {
        if ((int)($student['member_id'] ?? 0) === $id) $student['name'] = $memberName;
      }
      unset($student);
      save_data('leadership_students', $leadershipStudents);
      flash('modal', 'Information Updated');
    }
    header('Location: admin.php#recent');
    exit;
  }

  if ($action === 'update_feedback_status') {
    $token = (string)($_POST['csrf_token'] ?? '');
    if (empty($_SESSION['admin_feedback_csrf']) || !hash_equals((string)$_SESSION['admin_feedback_csrf'], $token)) {
      flash('err', 'Your session expired. Please try again.');
    } else {
      $feedback = load_data('feedback');
      $feedbackId = (int)($_POST['id'] ?? 0);
      $status = ($_POST['status'] ?? '') === 'done' ? 'done' : 'unread';
      foreach ($feedback as &$entry) {
        if ((int)($entry['id'] ?? 0) === $feedbackId) {
          $entry['status'] = $status;
          break;
        }
      }
      unset($entry);
      save_data('feedback', $feedback);
      flash('ok', 'Feedback status updated.');
    }
    header('Location: admin.php#feedback');
    exit;
  }

  if ($action === 'save_event') {
    $title = clean($_POST['title'] ?? '');
    $date = $_POST['date'] ?? '';
    $time = $_POST['time'] ?? '';
    $place = clean($_POST['place'] ?? '');
    $description = trim(preg_replace('/\r\n?/', "\n", strip_tags((string)($_POST['description'] ?? ''))));
    $id = (int)($_POST['id'] ?? 0);
    if ($title === '' || !valid_date($date) || !in_array($place, $eventPlaces, true)) {
      flash('err', 'Event title, a valid date, and a valid place are required.');
    } else {
      $events = load_data('events');
      if ($id) {
        foreach ($events as &$e) if ($e['id'] === $id) {
          $e = compact('id', 'date', 'title', 'time', 'place', 'description');
        }
        unset($e);
        flash('modal', 'Event Updated');
      } else {
        $events[] = ['id' => new_id($events), 'date' => $date, 'title' => $title, 'time' => $time, 'place' => $place, 'description' => $description];
        flash('modal', 'Event Added');
      }
      save_data('events', $events);
      $_POST['d'] = $date;
    }
    $back('#events');
    exit;
  }
  if ($action === 'delete_event') {
    $id = (int)($_POST['id'] ?? 0);
    save_data('events', array_values(array_filter(load_data('events'), fn($e) => $e['id'] !== $id)));
    flash('ok', 'Event deleted.');
    $back('#events');
    exit;
  }
  if ($action === 'save_attendance') {
    $date = $_POST['d'];
    $valid = array_column(load_data('members'), 'id');
    $ids = array_values(array_intersect(array_map('intval', $_POST['present'] ?? []), $valid));
    $att = load_data('attendance');
    if ($ids) $att[$date] = $ids;
    else unset($att[$date]);
    save_data('attendance', $att);
    flash('modal', 'Attendance Saved');
    $back('#attendance');
    exit;
  }
}

$members = load_data('members');
$editingMember = null;
if (isset($_GET['edit_member'])) foreach ($members as $memberRow) if ((int)($memberRow['id'] ?? 0) === (int)$_GET['edit_member']) {
  $editingMember = $memberRow;
  break;
}
if (empty($_SESSION['admin_member_csrf'])) $_SESSION['admin_member_csrf'] = bin2hex(random_bytes(32));
$pendingRegistrations = load_data('pending_registrations');
usort($pendingRegistrations, fn($a, $b) => strcmp($b['registered'] ?? '', $a['registered'] ?? '') ?: ((int)($b['id'] ?? 0) <=> (int)($a['id'] ?? 0)));
$events = load_data('events');
$feedbackEntries = load_data('feedback');
usort($feedbackEntries, fn($a, $b) => strcmp($b['submitted'] ?? '', $a['submitted'] ?? '') ?: ((int)($b['id'] ?? 0) <=> (int)($a['id'] ?? 0)));
$unreadFeedbackCount = count(array_filter($feedbackEntries, fn($entry) => ($entry['status'] ?? 'unread') !== 'done'));
if (empty($_SESSION['admin_feedback_csrf'])) $_SESSION['admin_feedback_csrf'] = bin2hex(random_bytes(32));
$attendance = load_data('attendance');
$byDate = events_by_date($events);

$marks = [];
foreach ($byDate as $d => $l) $marks[$d]['events'] = count($l);
foreach ($attendance as $d => $ids) $marks[$d]['count'] = count($ids);

$ldStudents = load_data('leadership_students');
$ldBatches = load_data('batches');
$ldMembersById = [];
foreach (load_data('members') as $ldMember) $ldMembersById[(int)$ldMember['id']] = $ldMember;
$ldLevels = ['LD1', 'LD2', 'LD3', 'LD4'];
$recentEnrollees = array_map(function ($student) use ($ldMembersById, $ldBatches, $ldLevels) {
  $member = $ldMembersById[(int)($student['member_id'] ?? 0)] ?? null;
  if (!$member) foreach ($ldMembersById as $candidate) {
    $fullName = norm(implode(' ', array_filter([$candidate['firstname'] ?? '', $candidate['middle_name'] ?? '', $candidate['surname'] ?? ''])));
    if (norm((string)($student['name'] ?? '')) === $fullName || norm((string)($student['name'] ?? '')) === norm(($candidate['surname'] ?? '') . ' ' . ($candidate['firstname'] ?? ''))) { $member = $candidate; break; }
  }
  $parts = preg_split('/\s+/', trim((string)($student['name'] ?? '')), 2);
  $firstName = (string)($member['firstname'] ?? ($parts[1] ?? ($parts[0] ?? '')));
  $lastName = (string)($member['surname'] ?? (isset($parts[1]) ? $parts[0] : ''));
  $batchId = (int)($student['batch_id'] ?? 0);
  $batchIndex = null;
  foreach ($ldBatches as $index => $batch) if ((int)($batch['id'] ?? 0) === $batchId) { $batchIndex = $index; break; }
  return array_merge($student, [
    'first_name' => $firstName,
    'last_name' => $lastName,
    'cell_leader' => (string)($member['cell_leader'] ?? ''),
    'network_leader' => (string)($member['network_leader'] ?? ''),
    'ld_level' => $ldLevels[$batchIndex ?? -1] ?? '—',
  ]);
}, $ldStudents);
usort($recentEnrollees, fn($a, $b) => strcmp($b['enrolled'] ?? '', $a['enrolled'] ?? '') ?: (int)($b['id'] ?? 0) <=> (int)($a['id'] ?? 0));
$enrolleeFilterOptions = ['cell_leader' => $memberCellLeaderOptions, 'network_leader' => $memberNetworkLeaderOptions];
$enrolleeLevels = array_values(array_unique(array_column($recentEnrollees, 'ld_level')));

$presentToday = count($attendance[date('Y-m-d')] ?? []);
$upcomingCount = count(array_filter($events, fn($e) => $e['date'] >= date('Y-m-d')));
$presentSel = $attendance[$selected] ?? [];

$monthEvents = array_values(array_filter($events, fn($e) => substr($e['date'], 0, 7) === $ym));
usort($monthEvents, fn($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));

$editing = null;
if (isset($_GET['edit'])) foreach ($events as $e) if ($e['id'] === (int)$_GET['edit']) $editing = $e;

usort($members, fn($a, $b) => strcasecmp($a['surname'] . $a['firstname'], $b['surname'] . $b['firstname']));
$communityOptions = array_values(array_unique(array_merge(['Kid', 'Teen', 'Young Adult', 'Woman', 'Man'], array_filter(array_map(fn($member) => trim($member['community'] ?? ''), $members)))));
$cellLeaderOptions = $memberCellLeaderOptions;
$networkLeaderOptions = $memberNetworkLeaderOptions;
natcasesort($communityOptions);
$communityOptions = array_values($communityOptions);
$cellLeaderOptions = array_values($cellLeaderOptions);
$networkLeaderOptions = array_values($networkLeaderOptions);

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
    <div><span>Registered members</span><b><?= count($members) ?></b><small>Community directory</small></div>
  </article>
  <article class="stat">
    <div class="stat-icon gold"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <rect x="4" y="3" width="16" height="18" rx="2" />
        <path d="M8 8h8M8 12h8M8 16l2 2 4-4" />
      </svg></div>
    <div><span>Present today</span><b><?= $presentToday ?></b><small>Attendance in progress</small></div>
  </article>
  <article class="stat">
    <div class="stat-icon dark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <rect x="3" y="5" width="18" height="16" rx="2" />
        <path d="M8 3v4M16 3v4M3 10h18" />
      </svg></div>
    <div><span>Upcoming events</span><b><?= $upcomingCount ?></b><small>Next on <?= h(date('F j', strtotime($selected))) ?></small></div>
  </article>
  <article class="stat">
    <div class="stat-icon soft"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
        <circle cx="12" cy="12" r="9" />
        <path d="M12 7v5l3 2" />
      </svg></div>
    <div><span>Attendance rate</span><b><?= count($members) ? round((count($presentSel) / count($members)) * 100) : 0 ?>%</b><small><?= h(date('l, F j', strtotime($selected))) ?></small></div>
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
        </svg></span><strong>Pending Registrations</strong><span>Review and approve new registrations</span><small><?= count($pendingRegistrations) ?> awaiting review <b aria-hidden="true">→</b></small></a>
    <a class="dashboard-folder folder-members" href="#recent"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <circle cx="9" cy="8" r="3" />
          <path d="M3 20v-1a6 6 0 0 1 12 0v1M18 8v6m-3-3h6" />
        </svg></span><strong>Recent Members</strong><span>Search and manage approved members</span><small><?= count($members) ?> members <b aria-hidden="true">→</b></small></a>
    <a class="dashboard-folder folder-enrollees" href="#recent-enrollees"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="4" y="3" width="16" height="18" rx="2" />
          <path d="M8 8h8M8 12h8M8 16h5" />
        </svg></span><strong>Recent Enrollees</strong><span>Find leadership students and batches</span><small><?= count($recentEnrollees) ?> enrollees <b aria-hidden="true">→</b></small></a>
    <a class="dashboard-folder folder-events" href="#events"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="3" y="5" width="18" height="16" rx="2" />
          <path d="M8 3v4m8-4v4M3 10h18" />
        </svg></span><strong>Upcoming Events</strong><span>Review dates and manage events</span><small><?= $upcomingCount ?> upcoming events <b aria-hidden="true">→</b></small></a>
    <a class="dashboard-folder folder-attendance" href="#attendance"><span class="folder-tab"></span><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <rect x="4" y="3" width="16" height="18" rx="2" />
          <path d="m8 12 2.5 2.5L16 9" />
        </svg></span><strong>Attendance Checklist</strong><span>Record attendance for members</span><small><?= count($presentSel) ?> present <b aria-hidden="true">→</b></small></a>
    <a class="dashboard-folder folder-feedback" href="#feedback"><span class="folder-tab"></span><?php if ($unreadFeedbackCount): ?><span class="folder-notification-dot" role="img" aria-label="<?= $unreadFeedbackCount ?> unread feedback submissions"></span><?php endif; ?><span class="folder-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
          <path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8z" />
        </svg></span><strong>Feedback</strong><span>Review suggestions, complaints, and requests</span><small><?= count($feedbackEntries) ?> submissions <b aria-hidden="true">→</b></small></a>
  </div>
</section>


<div class="dashboard-folder-toolbar" id="dashboardFolderToolbar" hidden>
  <a class="btn ghost small" href="#dashboard-folders">Back to all folders</a>
  <span id="activeFolderName"></span>
</div>
<section class="card pending-registrations dashboard-folder-content" id="feedback" data-folder-name="Feedback">
  <div class="panel-heading">
    <div><small>USER MESSAGES</small>
      <h2>Feedback</h2>
    </div><span class="tag"><?= count($feedbackEntries) ?> submissions</span>
  </div>
  <?php if ($feedbackEntries): ?>
    <div class="table-wrap">
      <table class="pending-table">
        <thead>
          <tr>
            <th>Type</th>
            <th>Name</th>
            <th>Email</th>
            <th>Section</th>
            <th>Message</th>
            <th>Attachment</th>
            <th>Submitted</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($feedbackEntries as $entry): $isDone = ($entry['status'] ?? '') === 'done'; ?>
            <tr class="<?= $isDone ? 'feedback-done' : '' ?>">
              <td><span class="tag"><?= h($entry['type'] ?? 'Feedback') ?></span></td>
              <td><?= h(trim((isset($entry['firstname']) ? $entry['firstname'] : ($entry['surname'] ?? '')) . ' ' . (isset($entry['firstname']) ? ($entry['surname'] ?? '') : ($entry['last_name'] ?? '')))) ?></td>
              <td><?php if (!empty($entry['email'])): ?><a href="mailto:<?= h($entry['email']) ?>"><?= h($entry['email']) ?></a><?php else: ?>—<?php endif; ?></td>
              <td><?= h($entry['section'] ?? '') ?></td>
              <td class="feedback-message-cell"><?= nl2br(h($entry['message'] ?? '')) ?></td>
              <td><?php if (!empty($entry['photo'])): ?><a href="data/feedback-uploads/<?= rawurlencode(basename($entry['photo'])) ?>" target="_blank" rel="noopener noreferrer">View photo</a><?php else: ?>—<?php endif; ?></td>
              <td><?= !empty($entry['submitted']) ? h(date('M j, Y g:i A', strtotime($entry['submitted']))) : '—' ?></td>
              <td>
                <form method="post" action="admin.php#feedback" class="feedback-status-form"><input type="hidden" name="action" value="update_feedback_status"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['admin_feedback_csrf']) ?>"><input type="hidden" name="id" value="<?= (int)($entry['id'] ?? 0) ?>"><label><input type="checkbox" name="status" value="done" <?= $isDone ? 'checked' : '' ?> onchange="this.form.submit()"><span><?= $isDone ? 'Done / read' : 'Mark done / read' ?></span></label></form>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?><p class="empty-note">Wala pang natatanggap na feedback.</p><?php endif; ?>
</section>


<section class="card pending-registrations dashboard-folder-content" id="pending-registrations" data-folder-name="Pending Registrations">
  <div class="panel-heading">
    <div><small>REVIEW QUEUE</small>
      <h2>Pending Registrations</h2>
    </div>
    <span class="tag"><?= count($pendingRegistrations) ?> awaiting review</span>
  </div>
  <?php if ($pendingRegistrations): ?>
    <div class="table-wrap pending-table-wrap">
      <table class="pending-table">
        <thead>
          <tr>
            <th>Name</th>
            <th>Middle Name</th>
            <th>Last Name</th>
            <th>Birthday</th>
            <th>Date of Registration</th>
            <th>Cell Leader</th>
            <th>Network Leader</th>
            <th>Community</th>
            <th>Phone Number</th>
            <th>FB Messenger</th>
            <th>Email Address</th>
            <th>Review</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($pendingRegistrations as $application): ?>
            <tr>
              <td><?= h($application['firstname'] ?? '') ?></td>
              <td><?= h($application['middle_name'] ?? '') ?></td>
              <td><?= h($application['surname'] ?? '') ?></td>
              <td><?= !empty($application['birthday']) ? h(date('M j, Y', strtotime($application['birthday']))) : '—' ?></td>
              <td><?= !empty($application['registered']) ? h(date('M j, Y', strtotime($application['registered']))) : '—' ?></td>
              <td><?= h($application['cell_leader'] ?? '') ?></td>
              <td><?= h($application['network_leader'] ?? '') ?></td>
              <td><?= h($application['community'] ?? '') ?></td>
              <td><?= h($application['phone'] ?? '') ?></td>
              <td><?php if (!empty($application['messenger'])): ?><a href="<?= h($application['messenger']) ?>" target="_blank" rel="noopener noreferrer">Open link</a><?php endif; ?></td>
              <td><?php if (!empty($application['email'])): ?><a href="mailto:<?= h($application['email']) ?>"><?= h($application['email']) ?></a><?php endif; ?></td>
              <td>
                <div class="registration-actions">
                  <form method="post" action="admin.php#pending-registrations"><input type="hidden" name="action" value="accept_registration"><input type="hidden" name="id" value="<?= (int)$application['id'] ?>"><button class="btn small" type="submit">Accept</button></form>
                  <form method="post" action="admin.php#pending-registrations" class="reject-registration-form"><input type="hidden" name="action" value="reject_registration"><input type="hidden" name="id" value="<?= (int)$application['id'] ?>"><button class="btn small danger" type="submit">Reject</button></form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php else: ?><p class="empty-note">There are no registrations waiting for review.</p><?php endif; ?>
</section>

<dialog class="reject-confirm-dialog" id="rejectConfirmDialog" aria-labelledby="rejectConfirmTitle" aria-describedby="rejectConfirmMessage">
  <h2 id="rejectConfirmTitle">Reject registration?</h2>
  <p id="rejectConfirmMessage">Are you sure you want to reject this registration?</p>
  <div class="reject-confirm-actions">
    <button class="btn ghost" type="button" id="cancelReject">Cancel</button>
    <button class="btn danger" type="button" id="confirmReject">Yes, Reject</button>
  </div>
</dialog>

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
          <option value="">All Cell Leaders</option><?php foreach ($cellLeaderOptions as $value): ?><option value="<?= h($value) ?>"><?= h($value) ?></option><?php endforeach; ?>
        </select></label>
      <label class="filter-control"><span>Network Leader</span><select id="memberNetworkLeader">
          <option value="">All Network Leaders</option><?php foreach ($networkLeaderOptions as $value): ?><option value="<?= h($value) ?>"><?= h($value) ?></option><?php endforeach; ?>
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
            <th>Date of Registration</th>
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
            <td colspan="12">Loading approved members...</td>
          </tr>
        </tbody>
      </table>
    </div>
    <div class="member-table-actions">
      <div class="member-pagination"><label class="sr-only" for="memberPerPage">Rows per page</label><button type="button" class="btn ghost small" id="memberPrevious" disabled>Previous</button><span id="memberPageInfo">Page 1 of 1</span><button type="button" class="btn ghost small" id="memberNext" disabled>Next</button></div><button type="button" class="btn ghost small" id="exportMembers">Export to Excel</button><button type="button" class="btn small member-print-button" id="printMembers"><span aria-hidden="true">⎙</span> Print Members</button>
    </div>
  </div>

  <section class="card panel dashboard-folder-content" id="edit-member" data-folder-name="Edit Member">
    <div class="panel-heading">
      <div><small>MEMBER DIRECTORY</small>
        <h2>Edit Member Information</h2>
      </div>
    </div>
    <?php if ($editingMember): ?>
      <p class="member-edit-intro">Naka-display sa ibaba ang orihinal na impormasyong naka-save para sa member. Baguhin lamang ang kailangang itama.</p>
      <form method="post" action="admin.php#recent" class="member-edit-form">
        <input type="hidden" name="action" value="update_member"><input type="hidden" name="csrf_token" value="<?= h($_SESSION['admin_member_csrf']) ?>"><input type="hidden" name="id" value="<?= (int)$editingMember['id'] ?>">
        <?php foreach ([['firstname', 'First Name'], ['middle_name', 'Middle Name'], ['surname', 'Last Name'], ['birthday', 'Birthday']] as [$field, $label]): ?>
          <label class="field"><span><?= h($label) ?></span><input type="<?= $field === 'birthday' ? 'date' : 'text' ?>" name="<?= h($field) ?>" value="<?= h($editingMember[$field] ?? '') ?>" required></label>
        <?php endforeach; ?>
        <label class="field"><span>Cell Leader</span><select name="cell_leader" required>
            <option value="">Select a Cell Leader</option><?php foreach ($memberCellLeaderOptions as $leader): ?><option value="<?= h($leader) ?>" <?= ($editingMember['cell_leader'] ?? '') === $leader ? 'selected' : '' ?>><?= h($leader) ?></option><?php endforeach; ?>
          </select></label>
        <label class="field"><span>Network Leader</span><select name="network_leader" required>
            <option value="">Select a Network Leader</option><?php foreach ($memberNetworkLeaderOptions as $leader): ?><option value="<?= h($leader) ?>" <?= ($editingMember['network_leader'] ?? '') === $leader ? 'selected' : '' ?>><?= h($leader) ?></option><?php endforeach; ?>
          </select></label>
        <label class="field"><span>Community</span><select name="community" required>
            <option value="">Select a Community</option><?php foreach ($communityOptions as $community): ?><option value="<?= h($community) ?>" <?= ($editingMember['community'] ?? '') === $community ? 'selected' : '' ?>><?= h($community) ?></option><?php endforeach; ?>
          </select></label>
        <?php foreach ([['phone', 'Phone Number', 'tel'], ['email', 'Email Address', 'email'], ['messenger', 'Facebook Messenger Link', 'url']] as [$field, $label, $type]): ?>
          <label class="field"><span><?= h($label) ?></span><input type="<?= h($type) ?>" name="<?= h($field) ?>" value="<?= h($editingMember[$field] ?? '') ?>" <?= $field === 'messenger' ? 'maxlength="300"' : '' ?> required></label>
        <?php endforeach; ?>
        <label class="field"><span>Gender</span><select name="gender" required>
            <option value="M" <?= ($editingMember['gender'] ?? '') === 'M' ? 'selected' : '' ?>>Male</option>
            <option value="F" <?= ($editingMember['gender'] ?? '') === 'F' ? 'selected' : '' ?>>Female</option>
          </select></label>
        <div class="member-edit-actions"><button type="submit" class="btn">Save Changes</button><a class="btn ghost" href="admin.php#recent">Cancel</a></div>
      </form>
    <?php else: ?><p class="empty-note">Select a member from Recent Members to edit details.</p><?php endif; ?>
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
    </div>
    <div class="panel-filters enrollee-filters">
      <?php foreach (['cell_leader' => 'Cell Leader', 'network_leader' => 'Network Leader'] as $field => $label): ?>
        <label class="filter-control"><span><?= h($label) ?></span><select id="enrollee-<?= h($field) ?>">
            <option value="">All</option><?php foreach ($enrolleeFilterOptions[$field] as $option): ?><option value="<?= h($option) ?>"><?= h($option) ?></option><?php endforeach; ?>
          </select></label>
      <?php endforeach; ?>
      <label class="filter-control"><span>Leadership Development Level</span><select id="enrolleeLevel"><option value="">All levels</option><?php foreach ($enrolleeLevels as $level): ?><option value="<?= h($level) ?>"><?= h($level) ?></option><?php endforeach; ?></select></label>
      <label class="filter-control"><span>Sort by</span><select id="enrolleeSortField">
          <option value="first_name">First name</option><option value="last_name">Last name</option><option value="cell_leader">Cell Leader</option><option value="network_leader">Network Leader</option><option value="ld_level">Leadership Development Level</option>
        </select></label>
      <label class="filter-control"><span>Order</span><select id="enrolleeSortDirection"><option value="asc">Asc</option><option value="desc">Desc</option></select></label>
    </div>
    <div id="enrolleeResultCount" class="member-results-summary" aria-live="polite"></div>
    <div class="table-wrap enrollee-directory-wrap">
      <table class="enrollee-directory-table">
        <thead>
          <tr>
            <th>First name</th>
            <th>Last name</th>
            <th>Cell Leader</th>
            <th>Network Leader</th>
            <th>Leadership Development Level</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($recentEnrollees as $student): ?>
            <tr class="member-row" data-first_name="<?= h($student['first_name']) ?>" data-last_name="<?= h($student['last_name']) ?>" data-cell_leader="<?= h($student['cell_leader']) ?>" data-network_leader="<?= h($student['network_leader']) ?>" data-ld_level="<?= h($student['ld_level']) ?>">
              <td><?= h($student['first_name']) ?></td>
              <td><?= h($student['last_name']) ?></td>
              <td><?= h($student['cell_leader'] ?: '—') ?></td>
              <td><?= h($student['network_leader'] ?: '—') ?></td>
              <td><?= h($student['ld_level']) ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (!$recentEnrollees): ?><tr>
              <td colspan="5" class="empty-note">No Leadership Development enrollees yet.</td>
            </tr><?php else: ?><tr class="search-empty" hidden>
              <td colspan="5" class="empty-note">No enrollees match your filters.</td>
            </tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card panel event-panel dashboard-folder-content" id="events" data-folder-name="Upcoming Events">
    <div class="panel-heading">
      <div><small>MINISTRY SCHEDULE</small>
        <h2><?= $editing ? 'Edit Event' : 'Upcoming Events' ?></h2>
      </div>
      <button class="text-button" id="toggleEventForm" type="button"><?= $editing ? 'Close Add Event' : 'Add Event +' ?></button>
    </div>
    <div class="event-editor <?= $editing ? 'open' : '' ?>" id="eventEditor">
      <form method="post" action="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>#events">
        <input type="hidden" name="action" value="save_event">
        <input type="hidden" name="id" value="<?= $editing ? (int)$editing['id'] : 0 ?>">
        <input type="hidden" name="d" value="<?= h($selected) ?>">
        <div class="field event-title-field"><label for="title">Event title</label><input type="text" id="title" name="title" required maxlength="80" value="<?= h($editing['title'] ?? '') ?>"></div>
        <div class="field"><label for="edate">Date</label><input type="date" id="edate" name="date" required value="<?= h($editing['date'] ?? $selected) ?>"></div>
        <div class="field"><label for="etime">Time</label><input type="time" id="etime" name="time" value="<?= h($editing['time'] ?? '09:00') ?>"></div>
        <div class="field"><label for="place">Place</label><select id="place" name="place" required>
            <option value="">Select a place</option><?php foreach ($eventPlaces as $placeOption): ?><option value="<?= h($placeOption) ?>" <?= ($editing['place'] ?? '') === $placeOption ? 'selected' : '' ?>><?= h($placeOption) ?></option><?php endforeach; ?>
          </select></div>
        <div class="field event-description-field"><label for="event-description">Event description</label><textarea id="event-description" name="description" rows="4" maxlength="2000" placeholder="Add event details..."><?= h($editing['description'] ?? '') ?></textarea></div>
        <button class="btn" type="submit"><?= $editing ? 'Update Event' : 'Add Event' ?></button>
        <?php if ($editing): ?><a class="btn danger" href="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>#events">Cancel</a><?php endif; ?>
      </form>
    </div>

    <?php if ($monthEvents): ?>
      <div class="event-list-modern">
        <?php foreach ($monthEvents as $e): ?>
          <article class="event-row">
            <div class="event-date"><small><?= h(date('M', strtotime($e['date']))) ?></small><b><?= h(date('j', strtotime($e['date']))) ?></b></div>
            <div class="event-name"><strong><?= h($e['title']) ?></strong><span><?= h(fmt_time($e['time'])) ?> · <?= h($e['place']) ?></span></div>
            <div class="event-actions">
              <a href="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>&edit=<?= (int)$e['id'] ?>#events" aria-label="Edit event">Edit</a>
              <form method="post" action="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>#events" onsubmit="return confirm('Delete this event?')">
                <input type="hidden" name="action" value="delete_event"><input type="hidden" name="id" value="<?= (int)$e['id'] ?>"><input type="hidden" name="d" value="<?= h($selected) ?>">
                <button type="submit" aria-label="Delete event">Delete</button>
              </form>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    <?php else: ?><p class="empty-note">No events this month.</p><?php endif; ?>
  </div>
</section>

<section class="card attendance-panel dashboard-folder-content" id="attendance" data-folder-name="Attendance Checklist">
  <div class="panel-heading">
    <div><small>MINISTRY SCHEDULE</small>
      <h2>Attendance Checklist</h2>
    </div>
    <div class="attendance-count"><strong><?= count($presentSel) ?></strong> / <?= count($members) ?> present</div>
  </div>
  <div class="selected-date"><small>SELECTED DATE</small><strong><?= h(date('l, F j', strtotime($selected))) ?></strong></div>
  <div class="att-layout dashboard-attendance">
    <div><?= render_calendar($ym, $selected, 'admin.php', $marks, '#') ?></div>
    <div>
      <?php foreach ($byDate[$selected] ?? [] as $e): ?><p class="hint">Event: <strong><?= h($e['title']) ?></strong> · <?= h(fmt_time($e['time'])) ?></p><?php endforeach; ?>
      <form method="post" action="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>#">
        <input type="hidden" name="action" value="save_attendance">
        <input type="hidden" name="d" value="<?= h($selected) ?>">
        <div class="attendance-student-tools">
          <label class="field"><span>Search registered students</span><input type="search" id="attendanceStudentSearch" placeholder="Search by name..."></label>
          <label class="field"><span>Rows per page</span><select id="attendanceRowsPerPage"><option value="10">10</option><option value="25">25</option><option value="50">50</option></select></label>
        </div>
        <div class="attendance-student-list">
        <div class="check-list dashboard-check-list" id="attendanceStudentList">
          <?php foreach ($members as $m): ?>
            <label class="attendance-student-row" data-student-name="<?= h(norm(implode(' ', array_filter([$m['firstname'] ?? '', $m['middle_name'] ?? '', $m['surname'] ?? ''])))) ?>"><input type="checkbox" name="present[]" value="<?= (int)$m['id'] ?>" <?= in_array($m['id'], $presentSel, true) ? 'checked' : '' ?>>
              <div class="initial <?= strtolower($m['gender']) ?>"><?= h(strtoupper(substr($m['firstname'], 0, 1) . substr($m['surname'], 0, 1))) ?></div><strong><?= h($m['firstname'] . ' ' . $m['surname']) ?></strong>
            </label>
          <?php endforeach; ?>
        </div>
        <p class="empty-note" id="attendanceNoMatches" hidden>No registered students match your search.</p>
        </div>
        <?php if ($members): ?><div class="attendance-pagination"><span id="attendancePageSummary" aria-live="polite"></span><button type="button" class="btn ghost small" id="attendancePreviousPage">Previous Page</button><button type="button" class="btn ghost small" id="attendanceNextPage">Next</button></div><?php endif; ?>
        <?php if ($members): ?><button class="btn" type="submit">Save attendance</button><?php else: ?><p class="empty-note">No registered members yet.</p><?php endif; ?>
      </form>
    </div>
  </div>
</section>

<script>
  (function() {
    var folderHome = document.getElementById('dashboard-folders');
    var folderToolbar = document.getElementById('dashboardFolderToolbar');
    var folderName = document.getElementById('activeFolderName');
    var folderSections = Array.prototype.slice.call(document.querySelectorAll('.dashboard-folder-content'));
    var folderStats = document.getElementById('dashboardStats');
    var folderPanels = document.querySelector('.dashboard-panels');

    function showDashboardFolder(targetId) {
      targetId = typeof targetId === 'string' ? targetId : decodeURIComponent(window.location.hash.slice(1));
      var selected = folderSections.find(function(section) {
        return section.id === targetId;
      });
      var isOverview = !selected;
      folderHome.hidden = !isOverview;
      folderStats.hidden = !isOverview;
      folderToolbar.hidden = isOverview;
      folderName.textContent = selected ? selected.dataset.folderName : '';
      folderSections.forEach(function(section) {
        section.hidden = section !== selected;
      });
      if (folderPanels) {
        folderPanels.hidden = !folderSections.some(function(section) {
          return section.closest('.dashboard-panels') && !section.hidden;
        });
      }
    }

    window.addEventListener('hashchange', showDashboardFolder);
    window.addEventListener('popstate', showDashboardFolder);
    Array.prototype.slice.call(document.querySelectorAll('.dashboard-folder, #dashboardFolderToolbar a')).forEach(function(link) {
      link.addEventListener('click', function(event) {
        event.preventDefault();
        var targetId = link.getAttribute('href').slice(1);
        window.history.pushState(null, '', '#' + encodeURIComponent(targetId));
        showDashboardFolder(targetId);
        window.scrollTo({
          top: 0,
          behavior: 'smooth'
        });
      });
    });
    showDashboardFolder();

    function initAttendanceChecklist() {
      var attendanceStudentList = document.getElementById('attendanceStudentList');
      if (!attendanceStudentList || !attendanceStudentList.querySelector('.attendance-student-row')) return;
      var attendanceRows = Array.prototype.slice.call(attendanceStudentList.querySelectorAll('.attendance-student-row'));
      var attendanceSearch = document.getElementById('attendanceStudentSearch');
      var attendancePageSize = document.getElementById('attendanceRowsPerPage');
      var attendancePageSummary = document.getElementById('attendancePageSummary');
      var attendancePrevious = document.getElementById('attendancePreviousPage');
      var attendanceNext = document.getElementById('attendanceNextPage');
      var attendanceNoMatches = document.getElementById('attendanceNoMatches');
      var attendanceCurrentPage = 1;

      function filterAttendanceStudents(resetPage) {
        if (resetPage) attendanceCurrentPage = 1;
        var query = attendanceSearch.value.trim().toLocaleLowerCase();
        var matches = attendanceRows.filter(function(row) {
          return !query || row.dataset.studentName.toLocaleLowerCase().includes(query);
        });
        var pageSize = parseInt(attendancePageSize.value, 10);
        var pageCount = Math.max(1, Math.ceil(matches.length / pageSize));
        attendanceCurrentPage = Math.min(attendanceCurrentPage, pageCount);
        var start = (attendanceCurrentPage - 1) * pageSize;
        var end = Math.min(start + pageSize, matches.length);
        attendanceRows.forEach(function(row) { row.hidden = true; });
        matches.slice(start, end).forEach(function(row) { row.hidden = false; });
        attendanceNoMatches.hidden = matches.length > 0;
        attendancePageSummary.textContent = matches.length ? 'Showing ' + (start + 1) + '–' + end + ' of ' + matches.length + ' · Page ' + attendanceCurrentPage + ' of ' + pageCount : 'No matching students';
        attendancePrevious.disabled = attendanceCurrentPage <= 1;
        attendanceNext.disabled = attendanceCurrentPage >= pageCount;
      }

      attendanceSearch.addEventListener('input', function() { filterAttendanceStudents(true); });
      attendancePageSize.addEventListener('change', function() { filterAttendanceStudents(true); });
      attendancePrevious.addEventListener('click', function() { attendanceCurrentPage--; filterAttendanceStudents(false); });
      attendanceNext.addEventListener('click', function() { attendanceCurrentPage++; filterAttendanceStudents(false); });
      filterAttendanceStudents(false);
    }
    initAttendanceChecklist();

    var attendancePanel = document.getElementById('attendance');
    if (attendancePanel) {
      var attendanceCalendarRequest = 0;
      async function loadAttendanceDate(url, updateHistory) {
        var requestId = ++attendanceCalendarRequest;
        attendancePanel.classList.add('attendance-loading');
        try {
          var response = await fetch(url.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
          if (!response.ok) throw new Error('Attendance date could not be updated.');
          var html = await response.text();
          var nextDocument = new DOMParser().parseFromString(html, 'text/html');
          var nextPanel = nextDocument.getElementById('attendance');
          if (!nextPanel || requestId !== attendanceCalendarRequest) return;
          attendancePanel.innerHTML = nextPanel.innerHTML;
          if (updateHistory) history.pushState({}, '', url.href);
          initAttendanceChecklist();
          showDashboardFolder('attendance');
          window.scrollTo({ top: 0, behavior: 'smooth' });
        } catch (error) {
          if (requestId === attendanceCalendarRequest) window.location.href = url.href;
        } finally {
          if (requestId === attendanceCalendarRequest) attendancePanel.classList.remove('attendance-loading');
        }
      }
      attendancePanel.addEventListener('click', function(event) {
        var link = event.target.closest('a.cal-nav, a.cal-cell:not(.empty)');
        if (!link || !attendancePanel.contains(link)) return;
        event.preventDefault();
        var url = new URL(link.href, window.location.href);
        url.hash = 'attendance';
        loadAttendanceDate(url, true);
      });
      window.addEventListener('popstate', function() {
        if (window.location.hash === '#attendance') loadAttendanceDate(new URL(window.location.href), false);
      });
    }

    var searchPanel = document.getElementById('recent');
    var searchInput = document.getElementById('memberSearch');
    var resultsBody = document.getElementById('memberSearchResults');
    var currentPage = 1;
    var searchTimer = null;
    var requestController = null;
    var latestRequest = 0;

    function normalized(value) {
      return String(value || '').trim().replace(/\s+/g, ' ');
    }

    function highlightText(element, value, query) {
      var text = String(value || '');
      var keywords = normalized(query).split(' ').filter(Boolean);
      element.replaceChildren();
      if (!keywords.length) {
        element.textContent = text;
        return;
      }
      var haystack = text.toLocaleLowerCase();
      var position = 0;
      while (position < text.length) {
        var matchAt = -1;
        var matchedKeyword = '';
        keywords.forEach(function(keyword) {
          var found = haystack.indexOf(keyword.toLocaleLowerCase(), position);
          if (found !== -1 && (matchAt === -1 || found < matchAt)) {
            matchAt = found;
            matchedKeyword = keyword;
          }
        });
        if (matchAt === -1) break;
        element.appendChild(document.createTextNode(text.slice(position, matchAt)));
        var mark = document.createElement('mark');
        mark.textContent = text.slice(matchAt, matchAt + matchedKeyword.length);
        element.appendChild(mark);
        position = matchAt + matchedKeyword.length;
      }
      element.appendChild(document.createTextNode(text.slice(position)));
    }

    function displayDate(value) {
      if (!value) return '';
      var parts = value.split('-');
      return parts.length === 3 ? parts[1] + '/' + parts[2] + '/' + parts[0] : value;
    }

    function renderMemberResults(payload, query) {
      resultsBody.replaceChildren();
      if (!payload.records.length) {
        var emptyRow = document.createElement('tr');
        var emptyCell = document.createElement('td');
        emptyCell.colSpan = 12;
        emptyCell.className = 'empty-note';
        emptyCell.textContent = 'No Results Found';
        emptyRow.appendChild(emptyCell);
        resultsBody.appendChild(emptyRow);
      } else {
        payload.records.forEach(function(member) {
          var row = document.createElement('tr');
          var columns = [
            member.firstname, member.middle_name, member.surname, displayDate(member.birthday), displayDate(member.registered),
            member.cell_leader, member.network_leader, member.community, member.phone,
            member.email, member.messenger
          ];
          columns.forEach(function(value, index) {
            var cell = document.createElement('td');
            if (index === 10 && value && /^https?:\/\//i.test(value)) {
              var link = document.createElement('a');
              link.href = value;
              link.target = '_blank';
              link.rel = 'noopener noreferrer';
              highlightText(link, value, query);
              cell.appendChild(link);
            } else if (index === 9 && value) {
              var emailLink = document.createElement('a');
              emailLink.href = 'mailto:' + value;
              highlightText(emailLink, value, query);
              cell.appendChild(emailLink);
            } else {
              highlightText(cell, value, query);
            }
            row.appendChild(cell);
          });
          var actionCell = document.createElement('td');
          var editLink = document.createElement('a');
          editLink.className = 'btn ghost small';
          editLink.href = 'admin.php?edit_member=' + encodeURIComponent(member.id) + '#edit-member';
          editLink.textContent = 'Edit';
          actionCell.appendChild(editLink);
          row.appendChild(actionCell);
          resultsBody.appendChild(row);
        });
      }
      document.getElementById('memberResultCount').textContent = 'Showing ' + payload.records.length + ' of ' + payload.total + ' matching approved members';
      document.getElementById('memberPageInfo').textContent = 'Page ' + payload.page + ' of ' + payload.pages;
      document.getElementById('memberPrevious').disabled = payload.page <= 1;
      document.getElementById('memberNext').disabled = payload.page >= payload.pages;
    }

    async function loadMemberResults(page) {
      if (!searchPanel || !searchInput || !resultsBody) return;
      currentPage = Math.max(1, page || 1);
      if (requestController) requestController.abort();
      requestController = new AbortController();
      var requestId = ++latestRequest;
      var query = normalized(searchInput.value);
      var params = new URLSearchParams({
        ajax: 'member_search',
        q: query,
        community: document.getElementById('memberCommunity').value,
        cell_leader: document.getElementById('memberCellLeader').value,
        network_leader: document.getElementById('memberNetworkLeader').value,
        birthday: document.getElementById('memberBirthday').value,
        gender: document.getElementById('memberGender').value,
        sort: document.getElementById('memberSort').value,
        direction: document.getElementById('memberOrder').value,
        per_page: document.getElementById('memberPerPage').value,
        page: String(currentPage)
      });
      document.getElementById('memberResultCount').textContent = 'Searching approved members...';
      try {
        var response = await fetch('admin.php?' + params.toString(), {
          headers: {
            'Accept': 'application/json'
          },
          signal: requestController.signal
        });
        if (!response.ok) throw new Error('Search request failed.');
        var payload = await response.json();
        if (requestId === latestRequest) renderMemberResults(payload, query);
      } catch (error) {
        if (error.name === 'AbortError' || requestId !== latestRequest) return;
        resultsBody.replaceChildren();
        var errorRow = document.createElement('tr');
        var errorCell = document.createElement('td');
        errorCell.colSpan = 12;
        errorCell.className = 'empty-note';
        errorCell.textContent = 'Unable to load member records. Please try again.';
        errorRow.appendChild(errorCell);
        resultsBody.appendChild(errorRow);
        document.getElementById('memberResultCount').textContent = 'Search unavailable';
      }
    }

    if (searchPanel) {
      var filterIds = ['memberCommunity', 'memberCellLeader', 'memberNetworkLeader', 'memberBirthday', 'memberGender', 'memberSort', 'memberOrder', 'memberPerPage'];
      searchInput.addEventListener('input', function() {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(function() {
          loadMemberResults(1);
        }, 180);
      });
      filterIds.forEach(function(id) {
        document.getElementById(id).addEventListener('change', function() {
          loadMemberResults(1);
        });
      });
      document.getElementById('clearMemberSearch').addEventListener('click', function() {
        searchInput.value = '';
        loadMemberResults(1);
        searchInput.focus();
      });
      document.getElementById('resetMemberFilters').addEventListener('click', function() {
        filterIds.forEach(function(id) {
          var control = document.getElementById(id);
          if (id === 'memberSort') control.value = 'registered';
          else if (id === 'memberOrder') control.value = 'desc';
          else if (id === 'memberPerPage') control.value = '10';
          else control.value = '';
        });
        loadMemberResults(1);
      });
      document.getElementById('memberPrevious').addEventListener('click', function() {
        loadMemberResults(currentPage - 1);
      });
      document.getElementById('memberNext').addEventListener('click', function() {
        loadMemberResults(currentPage + 1);
      });
      document.getElementById('printMembers').addEventListener('click', function() {
        window.print();
      });
      document.getElementById('exportMembers').addEventListener('click', function() {
        var params = new URLSearchParams({
          ajax: 'member_search', format: 'csv', q: normalized(searchInput.value),
          community: document.getElementById('memberCommunity').value,
          cell_leader: document.getElementById('memberCellLeader').value,
          network_leader: document.getElementById('memberNetworkLeader').value,
          birthday: document.getElementById('memberBirthday').value,
          gender: document.getElementById('memberGender').value,
          sort: document.getElementById('memberSort').value,
          direction: document.getElementById('memberOrder').value
        });
        window.location.href = 'admin.php?' + params.toString();
      });
      loadMemberResults(1);
    }

    var enrolleePanel = document.getElementById('recent-enrollees');
    if (enrolleePanel) {
      var enrolleeRows = Array.prototype.slice.call(enrolleePanel.querySelectorAll('.member-row'));
      var enrolleeEmpty = enrolleePanel.querySelector('.search-empty');
      var enrolleeFilters = ['cell_leader', 'network_leader'];
      var enrolleeNameSearch = document.getElementById('enrolleeNameSearch');
      var enrolleeLevel = document.getElementById('enrolleeLevel');
      var enrolleeSortField = document.getElementById('enrolleeSortField');
      var enrolleeSortDirection = document.getElementById('enrolleeSortDirection');

      function filterEnrollees() {
        var filters = {};
        enrolleeFilters.forEach(function(field) { filters[field] = document.getElementById('enrollee-' + field).value.toLocaleLowerCase(); });
        var nameQuery = normalized(enrolleeNameSearch.value).toLocaleLowerCase();
        var level = enrolleeLevel.value.toLocaleLowerCase();
        var sortField = enrolleeSortField.value;
        var sortDirection = enrolleeSortDirection.value === 'desc' ? -1 : 1;
        enrolleeRows.sort(function(a, b) {
          return a.getAttribute('data-' + sortField).localeCompare(b.getAttribute('data-' + sortField), undefined, { sensitivity: 'base' }) * sortDirection;
        }).forEach(function(row) { row.parentNode.appendChild(row); });
        var visible = 0;
        enrolleeRows.forEach(function(row) {
          var matches = enrolleeFilters.every(function(field) {
            return !filters[field] || row.getAttribute('data-' + field).toLocaleLowerCase() === filters[field];
          }) && (!level || row.getAttribute('data-ld_level').toLocaleLowerCase() === level) &&
            (!nameQuery || (row.getAttribute('data-first_name') + ' ' + row.getAttribute('data-last_name')).toLocaleLowerCase().includes(nameQuery));
          row.hidden = !matches;
          if (matches) visible++;
        });
        if (enrolleeEmpty) enrolleeEmpty.hidden = visible > 0;
        document.getElementById('enrolleeResultCount').textContent = visible + ' matching enrollees';
      }
      enrolleeNameSearch.addEventListener('input', filterEnrollees);
      enrolleeLevel.addEventListener('change', filterEnrollees);
      enrolleeFilters.forEach(function(field) { document.getElementById('enrollee-' + field).addEventListener('change', filterEnrollees); });
      enrolleeSortField.addEventListener('change', filterEnrollees);
      enrolleeSortDirection.addEventListener('change', filterEnrollees);
      filterEnrollees();
    }
    var toggle = document.getElementById('toggleEventForm'),
      editor = document.getElementById('eventEditor');
    if (toggle && editor) toggle.addEventListener('click', function() {
      editor.classList.toggle('open');
      toggle.textContent = editor.classList.contains('open') ? 'Close Add Event' : 'Add Event +';
    });

    var rejectDialog = document.getElementById('rejectConfirmDialog');
    var rejectForm = null;
    document.querySelectorAll('.reject-registration-form').forEach(function(form) {
      form.addEventListener('submit', function(event) {
        event.preventDefault();
        rejectForm = form;
        rejectDialog.showModal();
      });
    });
    var cancelReject = document.getElementById('cancelReject');
    var confirmReject = document.getElementById('confirmReject');
    if (cancelReject) cancelReject.addEventListener('click', function() { rejectDialog.close(); rejectForm = null; });
    if (confirmReject) confirmReject.addEventListener('click', function() {
      if (rejectForm) rejectForm.submit();
    });
  })();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
