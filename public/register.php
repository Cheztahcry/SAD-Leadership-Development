<?php
require_once __DIR__ . '/includes/functions.php';

<<<<<<< HEAD
$cellLeaders = ['LD 1', 'LD 2', 'LD 3', 'LD 4'];
=======
$old = ['surname' => '', 'firstname' => '', 'middle_name' => '', 'birthday' => '', 'date' => date('Y-m-d'), 'gender' => '', 'cell_leader' => '', 'network_leader' => '', 'community' => '', 'phone' => '', 'messenger' => '', 'email' => ''];
$cellLeaders = cell_leader_options();
$networkLeaders = network_leader_options();
>>>>>>> origin/Frontend
$communities = ['Kid', 'Teen', 'Young Adult', 'Woman', 'Man'];
$communityPrefill = trim($_GET['community'] ?? '');

$page_title = 'Register';
$active = 'register';
$bodyClass = 'register-page';
$subtitle = 'Become a registered member of ' . CHURCH_NAME;
include __DIR__ . '/includes/header.php';
?>
<div class="card form-wrap register-form-card" id="registerFormCard">
  <h2>Member Registration</h2>
  <div id="registerAlert" class="alert" hidden></div>
  <form id="memberRegisterForm" method="post" autocomplete="off">
    <div class="field"><label for="surname">Surname</label>
      <input type="text" id="surname" name="surname" required maxlength="60">
    </div>
    <div class="field"><label for="firstname">First name</label>
      <input type="text" id="firstname" name="firstname" required maxlength="60">
    </div>
    <div class="field"><label for="middle-name">Middle Name (optional)</label>
      <input type="text" id="middle-name" name="middle_name" maxlength="60" autocomplete="additional-name">
    </div>
    <div class="row2 registration-meta">
      <div class="field"><label for="date">Date of registration</label>
        <input type="text" id="date" value="<?= h(date('F j, Y')) ?>" readonly aria-readonly="true">
        <input type="hidden" id="registered_at" name="registered_at" value="<?= h(date('Y-m-d')) ?>">
      </div>
      <div class="field"><label>Gender</label>
        <div class="seg">
          <label><input type="radio" name="gender" value="M" required><span>Male (M)</span></label>
          <label><input type="radio" name="gender" value="F"><span>Female (F)</span></label>
        </div>
      </div>
    </div>
    <div class="field"><label for="birthday">Birthday</label>
      <input type="date" id="birthday" name="birthday" max="<?= h(date('Y-m-d')) ?>" required autocomplete="bday">
    </div>
    <div class="row2">
      <div class="field"><label for="cell-leader">Cell Leader</label>
        <select id="cell-leader" name="cell_leader" required>
          <option value="">Select a Cell Leader</option>
          <?php foreach ($cellLeaders as $leader): ?>
            <option value="<?= h($leader) ?>"><?= h($leader) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label for="network-leader">Network Leader</label>
        <select id="network-leader" name="leader_id" required>
          <option value="">Select a Network Leader</option>
        </select>
      </div>
    </div>
    <div class="row2">
      <div class="field"><label for="community">Community</label>
        <select id="community" name="community" required>
          <option value="">Select a Community</option>
          <?php foreach ($communities as $community): ?>
            <option value="<?= h($community) ?>" <?= $communityPrefill === $community ? 'selected' : '' ?>><?= h($community) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field"><label for="phone">Phone Number</label>
        <input type="tel" id="phone" name="phone" required maxlength="20" autocomplete="tel" placeholder="e.g. +63 912 345 6789">
      </div>
    </div>
    <div class="row2">
      <div class="field"><label for="messenger">FB Messenger Link</label>
        <input type="url" id="messenger" name="messenger" required maxlength="300" placeholder="https://m.me/yourname">
      </div>
      <div class="field"><label for="email">Email Address</label>
        <input type="email" id="email" name="email" required maxlength="160" autocomplete="email">
      </div>
    </div>
    <button class="btn block" type="submit" id="registerSubmitBtn">Register</button>
    <p class="hint">Only registered members are counted in attendance.</p>
  </form>
</div>

<div class="registration-success-backdrop" id="registrationSuccessBackdrop" hidden>
  <section class="registration-success-modal" role="dialog" aria-modal="true" aria-labelledby="registrationSuccessTitle" aria-describedby="registrationSuccessMessage">
    <span class="registration-success-mark" aria-hidden="true">✓</span>
    <h2 id="registrationSuccessTitle">Thank you for registering!</h2>
    <p id="registrationSuccessMessage"></p>
    <p>You can register another person using the button below.</p>
    <button class="btn" type="button" id="registerAnother">Register Another</button>
  </section>
</div>

<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="/js/register.js?v=<?= filemtime(__DIR__ . '/js/register.js') ?>"></script>
<?php include __DIR__ . '/includes/footer.php'; ?>