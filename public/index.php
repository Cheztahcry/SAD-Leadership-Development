<?php
require_once __DIR__ . '/includes/functions.php';

[$ym, $selected] = calendar_params();
$events = load_data('events');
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
    <span class="pill">Welcome Home</span>
    <h2>Love God.<br>Love People.<br><em>Make a Difference.</em></h2>
    <p>Discover a community where faith grows, friendships flourish, and lives are transformed through worship, fellowship, and service.</p>
    <div class="cta"><a class="btn" href="register.php">Discover Our Community</a><a class="btn hero-outline" href="#ministries">Explore Our Ministries <span aria-hidden="true">→</span></a></div>
  </div>
  <div class="hero-pillars" aria-label="Our values">
    <a href="#about"><span>♡</span><b>Worship</b><small>Grow closer to God</small></a>
    <a href="leadership.php"><span>▤</span><b>Grow</b><small>Build your faith</small></a>
    <a href="register.php"><span>♧</span><b>Serve</b><small>Make a difference</small></a>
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
    </ul><a class="btn dark" href="register.php">Learn More About Us <span aria-hidden="true">→</span></a>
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
    <a class="ministry-card" href="register.php"><span class="ministry-icon">♧</span><strong>Kids</strong>
      <p>A joyful place for children to know God.</p><b>Learn More <i>→</i></b>
    </a>
    <a class="ministry-card" href="register.php"><span class="ministry-icon">✳</span><strong>Youth</strong>
      <p>Building faith and friendships together.</p><b>Learn More <i>→</i></b>
    </a>
    <a class="ministry-card" href="register.php"><span class="ministry-icon">♧</span><strong>Young Adults</strong>
      <p>Finding purpose through community.</p><b>Learn More <i>→</i></b>
    </a>
    <a class="ministry-card" href="leadership.php"><span class="ministry-icon">♢</span><strong>Men</strong>
      <p>Growing as faithful servant leaders.</p><b>Learn More <i>→</i></b>
    </a>
    <a class="ministry-card" href="register.php"><span class="ministry-icon">♡</span><strong>Women</strong>
      <p>Connected, encouraged, and equipped.</p><b>Learn More <i>→</i></b>
    </a>
    <a class="ministry-card" href="register.php"><span class="ministry-icon">◎</span><strong>Outreach</strong>
      <p>Serving our neighbors with compassion.</p><b>Learn More <i>→</i></b>
    </a>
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
            <li class="detail-trigger" tabindex="0" role="button" data-title="<?= h($e['title']) ?>" data-date="<?= h(date('F j, Y', strtotime($e['date']))) ?>" data-time="<?= h(fmt_time($e['time'])) ?>" data-place="<?= h($e['place']) ?>">
              <div class="when"><small><?= h(date('M', strtotime($e['date']))) ?></small><b><?= h(date('j', strtotime($e['date']))) ?></b></div>
              <div><strong><?= h($e['title']) ?></strong><span><?= h(fmt_time($e['time'])) ?> · <?= h($e['place']) ?></span></div><span class="row-arrow">→</span>
            </li>
          <?php endforeach; ?>
        </ul><?php else: ?><p class="empty-note">No events on this date.</p><?php endif; ?>
    </div>
  </div>
  <div class="card upcoming-card"><small class="eyebrow">Save the date</small>
    <h2>Upcoming Events</h2>
    <?php if ($upcoming): ?><ul class="event-list"><?php foreach ($upcoming as $e): ?>
          <li class="detail-trigger" tabindex="0" role="button" data-title="<?= h($e['title']) ?>" data-date="<?= h(date('F j, Y', strtotime($e['date']))) ?>" data-time="<?= h(fmt_time($e['time'])) ?>" data-place="<?= h($e['place']) ?>">
            <div class="when"><small><?= h(date('M', strtotime($e['date']))) ?></small><b><?= h(date('j', strtotime($e['date']))) ?></b></div>
            <div><strong><?= h($e['title']) ?></strong><span><?= h(fmt_time($e['time'])) ?> · <?= h($e['place']) ?></span></div><span class="row-arrow">→</span>
          </li>
        <?php endforeach; ?>
      </ul><?php else: ?><p class="empty-note">No upcoming events yet.</p><?php endif; ?>
  </div>
</section>

<section class="stats community-stats">
  <article class="stat"><span class="stat-symbol">♧</span>
    <div><b>1,200+</b><small>People in Community</small></div>
  </article>
  <article class="stat"><span class="stat-symbol">✝</span>
    <div><b>50+</b><small>Ministry Leaders</small></div>
  </article>
  <article class="stat"><span class="stat-symbol">◎</span>
    <div><b>25+</b><small>Connect Partners</small></div>
  </article>
  <article class="stat"><span class="stat-symbol">♡</span>
    <div><b>100+</b><small>Lives Impacted Weekly</small></div>
  </article>
</section>

<section class="invite-banner">
  <div><small>You're invited</small>
    <h2>We'd Love to Meet You</h2>
    <p>There's always room for one more. Join us and experience a community that feels like home.</p>
  </div><a class="btn dark" href="register.php">Plan Your Visit <span aria-hidden="true">→</span></a>
</section>

<footer class="home-footer" id="contact">
  <div class="footer-brand"><img src="assets/church-logo.png" alt="">
    <div><strong><?= h(CHURCH_NAME) ?></strong>
      <p>Loving God. Loving people. Making a difference.</p>
    </div>
  </div>
  <div><small>Quick Links</small><a href="index.php">Home</a><a href="register.php">Register</a><a href="leadership.php">Leadership Development</a><a href="#events">Events</a></div>
  <div><small>Visit Us</small><span>Solwin Harvest Ministry Inc.</span><span>Philippines</span><span>Sunday worship · 9:00 AM</span></div>
  <div class="footer-bottom"><span>© <?= date('Y') ?> <?= h(CHURCH_NAME) ?></span><span>Church Member Information and Management System</span></div>
</footer>

<dialog class="event-dialog" id="eventDialog"><button class="dialog-close" type="button" aria-label="Close event details">×</button><small class="eyebrow">Event details</small>
  <h2 id="dialogTitle"></h2>
  <p><b id="dialogDate"></b></p>
  <p id="dialogTime"></p>
  <p id="dialogPlace"></p><a class="btn" href="register.php">Get Connected</a>
</dialog>
<script>
  (function() {
    var dialog = document.getElementById('eventDialog');

    function showDetails(row) {
      document.getElementById('dialogTitle').textContent = row.dataset.title;
      document.getElementById('dialogDate').textContent = row.dataset.date;
      document.getElementById('dialogTime').textContent = row.dataset.time || 'Time to be announced';
      document.getElementById('dialogPlace').textContent = row.dataset.place || 'Location to be announced';
      dialog.showModal();
    }
    document.querySelectorAll('.detail-trigger').forEach(function(row) {
      row.addEventListener('click', function() {
        showDetails(row);
      });
      row.addEventListener('keydown', function(event) {
        if (event.key === 'Enter' || event.key === ' ') {
          event.preventDefault();
          showDetails(row);
        }
      });
    });
    document.querySelector('.dialog-close').addEventListener('click', function() {
      dialog.close();
    });
    dialog.addEventListener('click', function(event) {
      if (event.target === dialog) dialog.close();
    });
  })();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>