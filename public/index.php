<?php
require_once dirname(__DIR__) . '/vendor/autoload.php';
require_once __DIR__ . '/includes/functions.php';

use Services\Events;

[$ym, $selected] = calendar_params();
$eventsService = new Events();
$events = $eventsService->getAll();

$byDate = events_by_date($events);
$marks = [];
foreach ($byDate as $date => $list) $marks[$date] = ['events' => count($list)];
$dayEvents = $byDate[$selected] ?? [];
$today = date('Y-m-d');
$upcoming = array_values(array_filter($events, fn($e) => $e['date'] >= $today));
usort($upcoming, fn($a, $b) => strcmp($a['date'] . $a['time'], $b['date'] . $b['time']));
$upcoming = array_slice($upcoming, 0, 5);

$page_title = 'Home';
$active = 'home';
$subtitle = 'Welcome to ' . CHURCH_NAME;
$bodyClass = 'home-page';
include __DIR__ . '/includes/header.php';
?>
<section class="hero" id="welcome">
  <div class="copy">
    <img class="hero-logo" src="assets/church-logo.png" alt="Solwin Harvest emblem">
    <h2>Love God.<br>Love People.<br><em>Make a Difference.</em></h2>
    <p>Discover a community where faith grows, friendships flourish, and lives are transformed through worship, fellowship, and service.</p>
  </div>
  <div class="hero-pillars" aria-label="Our values">
    <a><span>♡</span><b>Worship</b><small>Grow closer to God</small></a>
    <a><span>▤</span><b>Grow</b><small>Build your faith</small></a>
    <a><span>♧</span><b>Serve</b><small>Make a difference</small></a>
  </div>
</section>

<section class="about-layout" id="about">
  <div class="about-photo" role="img" aria-label="Warm evening light over a welcoming church community">
    <div class="years-badge"><strong>25+</strong><span>Years of Ministry</span></div>
  </div>
  <article class="card about-copy"><small class="eyebrow">About our church</small>
    <h2>A Community Built on Faith, Love, and Purpose.</h2>
    <p>At Solwin Harvest, you will find a warm community, meaningful worship, and opportunities to grow in faith and serve others.</p>
    <ul>
      <li>A welcoming place for everyone.</li>
      <li>Opportunities to grow spiritually.</li>
      <li>A community committed to serving others.</li>
    </ul>
  </article>
</section>

<section class="card ministries" id="ministries">
  <div class="section-heading">
    <div><small class="eyebrow">Our ministries</small>
      <h2>There's a Place for Everyone</h2>
      <p>Find your community, discover your purpose, and grow together.</p>
    </div>
  </div>
  <div class="ministry-grid">
    <a class="ministry-card" href="register.php?community=Kid#community"><span class="ministry-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 20s-8-4.5-8-10a4.5 4.5 0 0 1 8-2.8A4.5 4.5 0 0 1 20 10c0 5.5-8 10-8 10Z"/><path d="M8 12h2l1-2 2 4 1-2h2"/></svg></span><strong>Kids</strong><p>A joyful place for children to know God.</p></a>
    <a class="ministry-card" href="register.php?community=Teen#community"><span class="ministry-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3"/><circle cx="17" cy="9" r="2.5"/><path d="M3 20c0-4 2.5-6 6-6s6 2 6 6M15 15c3.5-.5 6 1.4 6 4"/></svg></span><strong>Youth</strong><p>Building faith and friendships together.</p></a>
    <a class="ministry-card" href="register.php?community=Young%20Adult#community"><span class="ministry-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="7" r="3"/><path d="M5 21v-2a7 7 0 0 1 14 0v2M8 13l4 3 4-3"/></svg></span><strong>Young Adults</strong><p>Finding purpose through community.</p></a>
    <a class="ministry-card" href="register.php?community=Man#community"><span class="ministry-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="10" cy="14" r="6"/><path d="m14.5 9.5 6-6M16 3h5v5"/></svg></span><strong>Men</strong><p>Growing as faithful servant leaders.</p></a>
    <a class="ministry-card" href="register.php?community=Woman#community"><span class="ministry-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="8" r="5"/><path d="M12 13v8m-4-3h8"/></svg></span><strong>Women</strong><p>Connected, encouraged, and equipped.</p></a>
  </div>
</section>

<section class="grid-home" id="events">
  <div class="card calendar-card"><small class="eyebrow">Church calendar</small>
    <h2>Gather With Us</h2>
    <p class="calendar-hint">Click a date to see events</p>
    <?= render_calendar($ym, $selected, 'index.php', $marks, '#selected-events') ?>
    <div class="legend"><span><i></i>Event scheduled</span><span><b></b>Selected date</span></div>
    <div class="selected-events" id="selected-events"><small><?= h(strtoupper(date('l, F j, Y', strtotime($selected)))) ?></small>
      <?php if ($dayEvents): ?><ul class="event-list"><?php foreach ($dayEvents as $e): ?>
            <li class="event-reminder" role="button" tabindex="0" aria-haspopup="dialog" data-event-title="<?= h($e['title']) ?>" data-event-date="<?= h(date('l, F j, Y', strtotime($e['date']))) ?>" data-event-time="<?= h(fmt_time($e['time'])) ?>" data-event-place="<?= h($e['place']) ?>" data-event-description="<?= h($e['description'] ?? '') ?>">
              <div class="when"><small><?= h(date('M', strtotime($e['date']))) ?></small><b><?= h(date('j', strtotime($e['date']))) ?></b></div>
              <div><strong><?= h($e['title']) ?></strong><span><?= h(fmt_time($e['time'])) ?> · <?= h($e['place']) ?></span></div><span class="row-arrow">→</span>
            </li>
          <?php endforeach; ?>
        </ul><?php else: ?><p class="empty-note">No events on this date.</p><?php endif; ?>
    </div>
  </div>
  <div class="card upcoming-card">
    <div class="upcoming-heading"><div><small class="eyebrow">SAVE THE DATE</small><h2>Event Reminders</h2></div><span class="event-reminder-count"><?= count($upcoming) ?> planned</span></div>
    <p class="upcoming-intro">Keep track of church gatherings and upcoming activities.</p>
    <?php if ($upcoming): ?><ul class="event-list"><?php foreach ($upcoming as $e): ?>
          <li class="event-reminder" role="button" tabindex="0" aria-haspopup="dialog" data-event-title="<?= h($e['title']) ?>" data-event-date="<?= h(date('l, F j, Y', strtotime($e['date']))) ?>" data-event-time="<?= h(fmt_time($e['time'])) ?>" data-event-place="<?= h($e['place']) ?>" data-event-description="<?= h($e['description'] ?? '') ?>">
            <div class="when"><small><?= h(date('M', strtotime($e['date']))) ?></small><b><?= h(date('j', strtotime($e['date']))) ?></b></div>
            <div><strong><?= h($e['title']) ?></strong><span><?= h(fmt_time($e['time'])) ?> · <?= h($e['place']) ?></span></div><span class="row-arrow">→</span>
          </li>
        <?php endforeach; ?>
      </ul><?php else: ?><p class="empty-note">No upcoming events yet.</p><?php endif; ?>
  </div>
</section>

<footer class="home-footer" id="contact">
  <div class="footer-brand">
    <img src="assets/church-logo.png" alt="">
    <div>
      <strong><?= h(CHURCH_NAME) ?></strong>
      <p>Love God, love people, win souls, and make disciples. Sunday worship service, 8:00 AM</p>
    </div>
  </div>
 

  <div class="footer-contact">
    <small>Contact &amp; Connect</small>
    <a class="footer-contact-item" href="https://www.facebook.com/solwinfamily" target="_blank" rel="noopener noreferrer" aria-label="Visit Solwin Harvest on Facebook">
      <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M13.5 21v-8h2.7l.4-3h-3.1V8.1c0-.9.3-1.5 1.6-1.5h1.7V3.9c-.3 0-1.4-.1-2.6-.1-2.6 0-4.3 1.6-4.3 4.5V10H7v3h2.9v8z"/></svg>
      <span>Facebook</span>
    </a>
    <a class="footer-contact-item" href="tel:+639190982609" aria-label="Call 0919 098 2609">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M5 3h4l2 5-2.5 1.5a15 15 0 0 0 6 6L16 13l5 2v4a2 2 0 0 1-2 2A17 17 0 0 1 3 5a2 2 0 0 1 2-2Z"/></svg>
      <span>0919 098 2609</span>
    </a>
  </div>
  <div class="footer-bottom"><span>© <?= date('Y') ?> <?= h(CHURCH_NAME) ?></span><span>Church Member Information and Management System</span></div>
</footer>

<dialog class="event-dialog" id="eventDialog"><button class="dialog-close" type="button" aria-label="Close event details">×</button><small class="eyebrow">Event details</small>
  <h2 id="dialogTitle"></h2>
  <p><b id="dialogDate"></b></p>
  <p id="dialogTime"></p>
  <p id="dialogPlace"></p>
  <p id="dialogDescription" hidden></p>
</dialog>
<script>
  (function() {
    var dialog = document.getElementById('eventDialog');
    document.querySelector('.dialog-close').addEventListener('click', function() {
      dialog.close();
    });
    dialog.addEventListener('click', function(event) {
      if (event.target === dialog) dialog.close();
    });
    function showEventDetails(item) {
      document.getElementById('dialogTitle').textContent = item.dataset.eventTitle;
      document.getElementById('dialogDate').textContent = item.dataset.eventDate;
      document.getElementById('dialogTime').textContent = 'Time: ' + item.dataset.eventTime;
      document.getElementById('dialogPlace').textContent = 'Place: ' + item.dataset.eventPlace;
      var description = document.getElementById('dialogDescription');
      description.textContent = 'Description: ' + item.dataset.eventDescription;
      description.hidden = !item.dataset.eventDescription;
      dialog.showModal();
    }
    document.addEventListener('click', function(event) {
      var item = event.target.closest('.event-reminder[data-event-title]');
      if (item) showEventDetails(item);
    });
    document.addEventListener('keydown', function(event) {
      if ((event.key !== 'Enter' && event.key !== ' ') || event.target.closest('button, a')) return;
      var item = event.target.closest('.event-reminder[data-event-title]');
      if (item) { event.preventDefault(); showEventDetails(item); }
    });

    var calendarCard = document.querySelector('.calendar-card');
    if (!calendarCard) return;

    async function loadCalendar(url, updateHistory) {
      try {
        var response = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!response.ok) throw new Error('Calendar could not be updated.');
        var html = await response.text();
        var nextDocument = new DOMParser().parseFromString(html, 'text/html');
        var nextCalendar = nextDocument.querySelector('.calendar-card');
        if (!nextCalendar) throw new Error('Calendar could not be updated.');
        calendarCard.innerHTML = nextCalendar.innerHTML;
        if (updateHistory) history.pushState({}, '', url);
        var selectedEvents = calendarCard.querySelector('#selected-events');
        if (selectedEvents) selectedEvents.scrollIntoView({ behavior: 'smooth', block: 'center' });
      } catch (error) {
        window.location.href = url;
      }
    }

    calendarCard.addEventListener('click', function(event) {
      var link = event.target.closest('a.cal-nav, a.cal-cell:not(.empty)');
      if (!link) return;
      event.preventDefault();
      loadCalendar(link.href, true);
    });
    window.addEventListener('popstate', function() { loadCalendar(window.location.href, false); });
  })();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
