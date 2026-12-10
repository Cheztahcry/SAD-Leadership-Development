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

$page_title = 'Admin Dashboard';
$active = 'admin';
$subtitle = 'Manage members, events and attendance';
include __DIR__ . '/includes/header.php';
?>
<section class="stats">
  <div class="stat"><b><?= count($members) ?></b><span>Registered members</span></div>
  <div class="stat"><b><?= $presentToday ?></b><span>Present today</span></div>
  <div class="stat"><b><?= $upcomingCount ?></b><span>Upcoming events</span></div>
  <div class="stat"><b><?= count($presentSel) ?></b><span>Present on <?= date('M j', strtotime($selected)) ?></span></div>
</section>

<section class="admin-grid">
  <div class="card" id="recent">
    <h2>Recent Members</h2>
    <table>
      <thead><tr><th>Name</th><th>Gender</th><th>Registered</th></tr></thead>
      <tbody>
      <?php foreach ($recent as $m): ?>
        <tr>
          <td><?= h($m['surname']) ?>, <?= h($m['firstname']) ?>
            <?php if ($m['registered'] >= date('Y-m-d', strtotime('-3 days'))): ?><span class="tag new">New</span><?php endif; ?></td>
          <td><span class="tag <?= strtolower($m['gender']) ?>"><?= h($m['gender']) ?></span></td>
          <td><?= h(date('M j, Y', strtotime($m['registered']))) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recent): ?><tr><td colspan="3" class="empty-note">No members yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="card" id="recent-enrollees">
    <h2>Recent Enrollees</h2>
    <table><thead><tr><th>Student</th><th>Batch</th><th>Enrolled</th></tr></thead><tbody>
    <?php foreach ($recentEnrollees as $student): ?><tr><td><?= h($student['name']) ?></td><td><?= h(catalog_name('batches', (int)$student['batch_id'])) ?></td><td><?= h(date('M j, Y', strtotime($student['enrolled']))) ?></td></tr><?php endforeach; ?>
    <?php if (!$recentEnrollees): ?><tr><td colspan="3" class="empty-note">No Leadership Development enrollees yet.</td></tr><?php endif; ?>
    </tbody></table><p><a href="leadership.php">Open Leadership Development register</a></p>
  </div>

  <div class="card" id="events">
    <h2><?= $editing ? 'Edit Event' : 'Edit Calendar / Events' ?></h2>
    <form method="post" action="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>#events">
      <input type="hidden" name="action" value="save_event">
      <input type="hidden" name="id" value="<?= $editing ? (int)$editing['id'] : 0 ?>">
      <input type="hidden" name="d" value="<?= h($selected) ?>">
      <div class="field"><label for="title">Event title</label>
        <input type="text" id="title" name="title" required maxlength="80" value="<?= h($editing['title'] ?? '') ?>"></div>
      <div class="row2">
        <div class="field"><label for="edate">Date</label>
          <input type="date" id="edate" name="date" required value="<?= h($editing['date'] ?? $selected) ?>"></div>
        <div class="field"><label for="etime">Time</label>
          <input type="time" id="etime" name="time" value="<?= h($editing['time'] ?? '09:00') ?>"></div>
      </div>
      <div class="field"><label for="place">Place</label>
        <input type="text" id="place" name="place" maxlength="80" value="<?= h($editing['place'] ?? '') ?>"></div>
      <button class="btn" type="submit"><?= $editing ? 'Update Event' : 'Add Event' ?></button>
      <?php if ($editing): ?><a class="btn danger" href="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>#events">Cancel</a><?php endif; ?>
    </form>

    <h3 class="subhead"><?= h(date('F Y', strtotime("$ym-01"))) ?> events</h3>
    <?php if ($monthEvents): ?>
      <ul class="event-list">
        <?php foreach ($monthEvents as $e): ?>
          <li>
            <div class="when"><small><?= date('M', strtotime($e['date'])) ?></small><b><?= date('j', strtotime($e['date'])) ?></b></div>
            <div><strong><?= h($e['title']) ?></strong><span><?= h(fmt_time($e['time'])) ?> · <?= h($e['place']) ?></span></div>
            <div class="actions">
              <a class="btn small light" href="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>&edit=<?= (int)$e['id'] ?>#events">Edit</a>
              <form method="post" action="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>#events" onsubmit="return confirm('Delete this event?')">
                <input type="hidden" name="action" value="delete_event">
                <input type="hidden" name="id" value="<?= (int)$e['id'] ?>">
                <input type="hidden" name="d" value="<?= h($selected) ?>">
                <button class="btn small danger" type="submit">Delete</button>
              </form>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?><p class="empty-note">No events this month.</p><?php endif; ?>
  </div>
</section>

<section class="card" id="attendance">
  <h2>Attendance Checklist <small>Click a day in the calendar, then tick who was present</small></h2>
  <div class="att-layout">
    <div>
      <?= render_calendar($ym, $selected, 'admin.php', $marks, '#attendance') ?>
      <div class="legend"><span><i style="background:var(--gold)"></i>Event</span><span><i style="background:var(--green)"></i>Number present</span></div>
    </div>
    <div>
      <div class="toolbar">
        <h3><?= h(date('l, F j, Y', strtotime($selected))) ?></h3>
        <span class="tag new"><?= count($presentSel) ?> / <?= count($members) ?> present</span>
      </div>
      <?php foreach ($byDate[$selected] ?? [] as $e): ?>
        <p class="hint">Event: <strong><?= h($e['title']) ?></strong> · <?= h(fmt_time($e['time'])) ?></p>
      <?php endforeach; ?>
      <form method="post" action="admin.php?m=<?= h($ym) ?>&d=<?= h($selected) ?>#attendance">
        <input type="hidden" name="action" value="save_attendance">
        <input type="hidden" name="d" value="<?= h($selected) ?>">
        <div class="check-list">
          <?php foreach ($members as $m): ?>
            <label><input type="checkbox" name="present[]" value="<?= (int)$m['id'] ?>" <?= in_array($m['id'], $presentSel, true) ? 'checked' : '' ?>>
              <?= h($m['surname']) ?>, <?= h($m['firstname']) ?> <span class="tag <?= strtolower($m['gender']) ?>"><?= h($m['gender']) ?></span></label>
          <?php endforeach; ?>
        </div>
        <?php if ($members): ?><button class="btn" type="submit">Save Attendance</button><?php else: ?><p class="empty-note">No registered members yet.</p><?php endif; ?>
      </form>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
