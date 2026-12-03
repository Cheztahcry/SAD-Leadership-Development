<?php
require_once __DIR__ . '/includes/functions.php';

[$ym, $selected] = calendar_params();
$events = load_data('events');
$byDate = events_by_date($events);
$marks = [];
foreach ($byDate as $date => $list) $marks[$date] = ['events' => count($list)];

// Events for selected day, and upcoming events
$dayEvents = $byDate[$selected] ?? [];
$today = date('Y-m-d');
$upcoming = array_values(array_filter($events, fn($e) => $e['date'] >= $today));
usort($upcoming, fn($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
$upcoming = array_slice($upcoming, 0, 5);

$page_title = 'Home';
$active = 'home';
$subtitle = 'Welcome to ' . CHURCH_NAME;
include __DIR__ . '/includes/header.php';
?>
<section class="hero">
  <div class="copy">
    <span class="pill">Welcome</span>
    <h2>Solwin Harvest Ministry Inc.</h2>
    <p>Join us in worship and fellowship. Register as a member and stay updated with our church activities.</p>
    <div class="cta">
      <a class="btn gold" href="register.php">Register as Member</a>
      <a class="btn light" href="attendance.php">Mark Attendance</a>
    </div>
  </div>
  <div class="pic"><img src="assets/church-building.svg" alt="Church building"></div>
</section>

<section class="quick">
  <a href="register.php">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="9" cy="8" r="4"/><path d="M2 21c0-4 3-7 7-7s7 3 7 7M19 8v6M16 11h6"/></svg>
    <strong>Register</strong><small>Join as a new member</small>
  </a>
  <a href="attendance.php">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M8 8h8M8 12h8M8 16l2 2 4-4"/></svg>
    <strong>Attendance</strong><small>Check in for today</small>
  </a>
  <a href="admin-login.php">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/></svg>
    <strong>Admin</strong><small>Staff sign-in</small>
  </a>
</section>

<section class="grid-home">
  <div class="card">
    <h2>Church Calendar <small>Click a date to see events</small></h2>
    <?= render_calendar($ym, $selected, 'index.php', $marks, '#day') ?>
    <div class="legend"><span><i style="background:var(--gold)"></i>Has event</span><span><i style="background:var(--black)"></i>Selected date</span></div>
    <h3 class="subhead" id="day"><?= h(date('l, F j, Y', strtotime($selected))) ?></h3>
    <?php if ($dayEvents): ?>
      <ul class="event-list">
        <?php foreach ($dayEvents as $e): ?>
          <li>
            <div class="when"><small><?= date('M', strtotime($e['date'])) ?></small><b><?= date('j', strtotime($e['date'])) ?></b></div>
            <div><strong><?= h($e['title']) ?></strong><span><?= h(fmt_time($e['time'])) ?> · <?= h($e['place']) ?></span></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="empty-note">No events on this date.</p>
    <?php endif; ?>
  </div>

  <div class="card">
    <h2>Upcoming Events</h2>
    <?php if ($upcoming): ?>
      <ul class="event-list">
        <?php foreach ($upcoming as $e): ?>
          <li>
            <div class="when"><small><?= date('M', strtotime($e['date'])) ?></small><b><?= date('j', strtotime($e['date'])) ?></b></div>
            <div><strong><?= h($e['title']) ?></strong><span><?= h(fmt_time($e['time'])) ?> · <?= h($e['place']) ?></span></div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php else: ?>
      <p class="empty-note">No upcoming events yet.</p>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
