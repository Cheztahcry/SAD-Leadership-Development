<?php
require_once __DIR__ . '/includes/functions.php';
require_admin();

[$ym, $selected] = calendar_params();
$back = fn($anchor = '') => header('Location: admin.php?m=' . substr($_POST['d'] ?? $selected, 0, 7) . '&d=' . urlencode($_POST['d'] ?? $selected) . $anchor);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $pd = $_POST['d'] ?? '';
    if (!valid_date($pd)) { $_POST['d'] = $selected; }

    if ($action === 'save_event') {
        $title = clean($_POST['title'] ?? '');
        $date = $_POST['date'] ?? '';
        $time = $_POST['time'] ?? '';
        $place = clean($_POST['place'] ?? '');
        $id = (int)($_POST['id'] ?? 0);
        if ($title === '' || !valid_date($date)) {
            flash('err', 'Event title and a valid date are required.');
        } else {
            $events = load_data('events');
            if ($id) {
                foreach ($events as &$e) if ($e['id'] === $id) { $e = compact('id', 'date', 'title', 'time', 'place'); }
                unset($e);
                flash('ok', 'Event updated.');
            } else {
                $events[] = ['id' => new_id($events), 'date' => $date, 'title' => $title, 'time' => $time, 'place' => $place];
                flash('ok', 'Event added to the calendar.');
            }
            save_data('events', $events);
            $_POST['d'] = $date;
        }
        $back('#events'); exit;
    }
    if ($action === 'delete_event') {
        $id = (int)($_POST['id'] ?? 0);
        save_data('events', array_values(array_filter(load_data('events'), fn($e) => $e['id'] !== $id)));
        flash('ok', 'Event deleted.');
        $back('#events'); exit;
    }
    if ($action === 'save_attendance') {
        $date = $_POST['d'];
        $valid = array_column(load_data('members'), 'id');
        $ids = array_values(array_intersect(array_map('intval', $_POST['present'] ?? []), $valid));
        $att = load_data('attendance');
        if ($ids) $att[$date] = $ids; else unset($att[$date]);
        save_data('attendance', $att);
        flash('ok', 'Attendance saved for ' . date('F j, Y', strtotime($date)) . ' (' . count($ids) . ' present).');
        $back('#attendance'); exit;
    }
}

$members = load_data('members');
$events = load_data('events');
$attendance = load_data('attendance');
$byDate = events_by_date($events);

$marks = [];
foreach ($byDate as $d => $l) $marks[$d]['events'] = count($l);
foreach ($attendance as $d => $ids) $marks[$d]['count'] = count($ids);

$recent = $members;
usort($recent, fn($a, $b) => strcmp($b['registered'], $a['registered']) ?: $b['id'] <=> $a['id']);
$recent = array_slice($recent, 0, 6);
$ldStudents = load_data('leadership_students');
$recentEnrollees = $ldStudents;
usort($recentEnrollees, fn($a, $b) => strcmp($b['enrolled'], $a['enrolled']) ?: $b['id'] <=> $a['id']);
$recentEnrollees = array_slice($recentEnrollees, 0, 6);

$presentToday = count($attendance[date('Y-m-d')] ?? []);
$upcomingCount = count(array_filter($events, fn($e) => $e['date'] >= date('Y-m-d')));
$presentSel = $attendance[$selected] ?? [];

$monthEvents = array_values(array_filter($events, fn($e) => substr($e['date'], 0, 7) === $ym));
usort($monthEvents, fn($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));

$editing = null;
if (isset($_GET['edit'])) foreach ($events as $e) if ($e['id'] === (int)$_GET['edit']) $editing = $e;

usort($members, fn($a, $b) => strcasecmp($a['surname'] . $a['firstname'], $b['surname'] . $b['firstname']));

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
  <a class="btn admin-add" href="#events">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
    Add event
  </a>
</div>

<section class="stats dashboard-stats">
  <article class="stat">
    <div class="stat-icon green"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-7 7-7 2 0 4 1 5 2M18 8v6M15 11h6"/></svg></div>
    <div><span>Registered members</span><b><?= count($members) ?></b><small>Community directory</small></div>
  </article>
  <article class="stat">
    <div class="stat-icon gold"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16l2 2 4-4"/></svg></div>
    <div><span>Present today</span><b><?= $presentToday ?></b><small>Attendance in progress</small></div>
  </article>
  <article class="stat">
    <div class="stat-icon dark"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4M16 3v4M3 10h18"/></svg></div>
    <div><span>Upcoming events</span><b><?= $upcomingCount ?></b><small>Next on <?= h(date('F j', strtotime($selected))) ?></small></div>
  </article>
  <article class="stat">
    <div class="stat-icon soft"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg></div>
    <div><span>Attendance rate</span><b><?= count($members) ? round((count($presentSel) / count($members)) * 100) : 0 ?>%</b><small><?= h(date('l, F j', strtotime($selected))) ?></small></div>
  </article>
</section>

<section class="admin-grid dashboard-panels">
  <div class="card panel" id="recent">
    <div class="panel-heading">
      <div><small>MEMBERS</small><h2>Recent Members</h2></div>
      <a href="register.php">View all <span>&rsaquo;</span></a>
    </div>
    <div class="panel-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="6"/><path d="M16 16l4 4"/></svg>
      <input type="search" id="memberSearch" placeholder="Search members...">
    </div>
    <div class="member-list">
      <?php foreach ($recent as $m): ?>
        <?php $initials = strtoupper(substr($m['firstname'], 0, 1) . substr($m['surname'], 0, 1)); ?>
        <article class="member-row" data-name="<?= h(strtolower($m['firstname'] . ' ' . $m['surname'])) ?>">
          <div class="initial <?= strtolower($m['gender']) ?>"><?= h($initials) ?></div>
          <div class="member-name"><strong><?= h($m['firstname'] . ' ' . $m['surname']) ?></strong><span>Registered <?= h(date('M j, Y', strtotime($m['registered']))) ?></span></div>
          <span class="gender <?= strtolower($m['gender']) ?>"><?= h($m['gender']) ?></span>
          <button class="row-menu" type="button" aria-label="Member options">•••</button>
        </article>
      <?php endforeach; ?>
      <?php if (!$recent): ?><p class="empty-note">No members yet.</p><?php endif; ?>
    </div>
  </div>

  <div class="card panel" id="recent-enrollees">
    <div class="panel-heading">
      <div><small>LEADERSHIP DEVELOPMENT</small><h2>Recent Enrollees</h2></div>
      <a href="leadership.php">View register <span>&rsaquo;</span></a>
    </div>
    <div class="panel-search">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="6"/><path d="M16 16l4 4"/></svg>
      <input type="search" id="enrolleeSearch" placeholder="Search enrollees...">
    </div>
    <div class="member-list">
      <?php foreach ($recentEnrollees as $student): ?>
        <?php $parts = preg_split('/\s+/', trim($student['name'])); $initials = strtoupper(substr($parts[0] ?? '', 0, 1) . substr(end($parts) ?: '', 0, 1)); ?>
        <article class="member-row" data-name="<?= h(strtolower($student['name'])) ?>">
          <div class="initial f"><?= h($initials) ?></div>
          <div class="member-name"><strong><?= h($student['name']) ?></strong><span>Registered <?= h(date('M j, Y', strtotime($student['enrolled']))) ?></span></div>
          <span class="batch"><?= h(catalog_name('batches', (int)$student['batch_id'])) ?></span>
        </article>
      <?php endforeach; ?>
      <?php if (!$recentEnrollees): ?><p class="empty-note">No Leadership Development enrollees yet.</p><?php endif; ?>
    </div>
  </div>

  <div class="card panel event-panel" id="events">
    <div class="panel-heading">
      <div><small>MINISTRY SCHEDULE</small><h2><?= $editing ? 'Edit Event' : 'Upcoming Events' ?></h2></div>
      <button class="text-button" id="toggleEventForm" type="button"><?= $editing ? 'Close editor' : 'Add event +' ?></button>
    </div>
    <div class="event-editor <?= $editing ? 'open' : '' ?>" id="eventEditor">
      <form method="post" action="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>#events">
        <input type="hidden" name="action" value="save_event">
        <input type="hidden" name="id" value="<?= $editing ? (int)$editing['id'] : 0 ?>">
        <input type="hidden" name="d" value="<?= h($selected) ?>">
        <div class="field"><label for="title">Event title</label><input type="text" id="title" name="title" required maxlength="80" value="<?= h($editing['title'] ?? '') ?>"></div>
        <div class="row2">
          <div class="field"><label for="edate">Date</label><input type="date" id="edate" name="date" required value="<?= h($editing['date'] ?? $selected) ?>"></div>
          <div class="field"><label for="etime">Time</label><input type="time" id="etime" name="time" value="<?= h($editing['time'] ?? '09:00') ?>"></div>
        </div>
        <div class="field"><label for="place">Place</label><input type="text" id="place" name="place" maxlength="80" value="<?= h($editing['place'] ?? '') ?>"></div>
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

<section class="card attendance-panel" id="attendance">
  <div class="panel-heading">
    <div><small>MINISTRY SCHEDULE</small><h2>Attendance Checklist</h2></div>
    <div class="attendance-count"><strong><?= count($presentSel) ?></strong> / <?= count($members) ?> present</div>
  </div>
  <div class="selected-date"><small>SELECTED DATE</small><strong><?= h(date('l, F j', strtotime($selected))) ?></strong></div>
  <div class="att-layout dashboard-attendance">
    <div><?= render_calendar($ym, $selected, 'admin.php', $marks, '#attendance') ?></div>
    <div>
      <?php foreach ($byDate[$selected] ?? [] as $e): ?><p class="hint">Event: <strong><?= h($e['title']) ?></strong> · <?= h(fmt_time($e['time'])) ?></p><?php endforeach; ?>
      <form method="post" action="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>#attendance">
        <input type="hidden" name="action" value="save_attendance">
        <input type="hidden" name="d" value="<?= h($selected) ?>">
        <div class="check-list dashboard-check-list">
          <?php foreach ($members as $m): ?>
            <label><input type="checkbox" name="present[]" value="<?= (int)$m['id'] ?>" <?= in_array($m['id'], $presentSel, true) ? 'checked' : '' ?>><div class="initial <?= strtolower($m['gender']) ?>"><?= h(strtoupper(substr($m['firstname'],0,1).substr($m['surname'],0,1))) ?></div><strong><?= h($m['firstname'] . ' ' . $m['surname']) ?></strong></label>
          <?php endforeach; ?>
        </div>
        <?php if ($members): ?><button class="btn" type="submit">Save attendance</button><?php else: ?><p class="empty-note">No registered members yet.</p><?php endif; ?>
      </form>
    </div>
  </div>
</section>

<script>
(function () {
  var searchMap = [['memberSearch', 'recent'], ['enrolleeSearch', 'recent-enrollees']];
  searchMap.forEach(function (item) {
    var input = document.getElementById(item[0]);
    if (!input) return;
    input.addEventListener('input', function () {
      var query = input.value.trim().toLowerCase();
      document.querySelectorAll('#' + item[1] + ' .member-row').forEach(function (row) {
        row.hidden = !row.dataset.name.includes(query);
      });
    });
  });
  var toggle = document.getElementById('toggleEventForm'), editor = document.getElementById('eventEditor');
  if (toggle && editor) toggle.addEventListener('click', function () { editor.classList.toggle('open'); });
})();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
