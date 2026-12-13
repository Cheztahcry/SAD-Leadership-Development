<?php
require_once __DIR__ . '/includes/functions.php';

$old = ['surname' => '', 'firstname' => '', 'middle_name' => '', 'birthday' => '', 'date' => date('Y-m-d'), 'gender' => '', 'cell_leader' => '', 'network_leader' => '', 'community' => '', 'phone' => '', 'messenger' => '', 'email' => ''];
$cellLeaders = ['LD 1', 'LD 2', 'LD 3','LD 4'];
$networkLeaders = ['Network Leader 1', 'Network Leader 2', 'Network Leader 3'];
$communities = ['Kid', 'Teen', 'Young Adult', 'Woman', 'Man'];
$communityPrefill = clean($_GET['community'] ?? '');
if (in_array($communityPrefill, $communities, true)) $old['community'] = $communityPrefill;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $old = [
    'surname'   => clean($_POST['surname'] ?? ''),
    'firstname' => clean($_POST['firstname'] ?? ''),
    'middle_name' => clean($_POST['middle_name'] ?? ''),
    'birthday' => trim($_POST['birthday'] ?? ''),
    'date'      => date('Y-m-d'),
    'gender'    => $_POST['gender'] ?? '',
    'cell_leader' => clean($_POST['cell_leader'] ?? ''),
    'network_leader' => clean($_POST['network_leader'] ?? ''),
    'community' => clean($_POST['community'] ?? ''),
    'phone' => clean($_POST['phone'] ?? ''),
    'messenger' => trim($_POST['messenger'] ?? ''),
    'email' => clean($_POST['email'] ?? ''),
  ];
  if ($old['surname'] === '' || $old['firstname'] === '' || $old['birthday'] === '' || $old['gender'] === '' || $old['cell_leader'] === '' || $old['network_leader'] === '' || $old['community'] === '' || $old['phone'] === '' || $old['messenger'] === '' || $old['email'] === '') $error = 'Please complete all required registration information.';
  elseif (!valid_person_name($old['surname']) || !valid_person_name($old['firstname'])) $error = 'Names can only contain letters, spaces, apostrophes, periods, and hyphens.';
  elseif (!in_array($old['gender'], ['M', 'F'], true)) $error = 'Please select a gender.';
  elseif ($old['middle_name'] !== '' && !valid_person_name($old['middle_name'])) $error = 'Middle name can only contain letters, spaces, apostrophes, periods, and hyphens.';
  elseif (!in_array($old['network_leader'], $networkLeaders, true)) $error = 'Please choose a valid Network Leader.';
  elseif (!valid_date($old['birthday']) || $old['birthday'] > date('Y-m-d')) $error = 'Please enter a valid birthday that is not in the future.';
  elseif (!in_array($old['cell_leader'], $cellLeaders, true)) $error = 'Please choose a valid Cell Leader.';
  elseif (!in_array($old['community'], $communities, true)) $error = 'Please choose a valid Community.';
  elseif (!preg_match('/^[0-9]{11}$/', $old['phone'])) $error = 'Please enter an 11-digit phone number using numbers only.';
  elseif (!preg_match('/^https?:\/\//i', $old['messenger']) || !filter_var($old['messenger'], FILTER_VALIDATE_URL)) $error = 'Please enter a valid FB Messenger link.';
  elseif (!filter_var($old['email'], FILTER_VALIDATE_EMAIL)) $error = 'Please enter a valid email address.';
  elseif (member_name_exists($old['surname'], $old['firstname'])) $error = 'This member is already registered.';
  else {
    $pending = load_data('pending_registrations');
    $alreadyPending = false;
    foreach ($pending as $application) {
      if (norm($application['surname'] ?? '') === norm($old['surname']) && norm($application['firstname'] ?? '') === norm($old['firstname'])) {
        $alreadyPending = true;
        break;
      }
    }
    if ($alreadyPending) {
      $error = 'Your registration is already waiting for administrator approval.';
    } else {
      $pending[] = [
      'id' => new_id($pending),
      'surname' => $old['surname'],
      'firstname' => $old['firstname'],
      'middle_name' => $old['middle_name'],
      'birthday' => $old['birthday'],
      'gender' => $old['gender'],
      'cell_leader' => $old['cell_leader'],
      'network_leader' => $old['network_leader'],
      'community' => $old['community'],
      'phone' => $old['phone'],
      'messenger' => $old['messenger'],
      'email' => $old['email'],
      'registered' => $old['date']
      ];
      save_data('pending_registrations', $pending);
      flash('ok', "Thank you, {$old['firstname']} {$old['surname']}. Your registration is waiting for administrator approval.");
      header('Location: register.php?submitted=1');
      exit;
    }
  }
}

$page_title = 'Register';
$active = 'register';
$bodyClass = 'register-page';
$subtitle = 'Become a registered member of ' . CHURCH_NAME;
$suppressFlash = isset($_GET['submitted']);
include __DIR__ . '/includes/header.php';
$registrationSuccess = isset($_GET['submitted']) && !empty($flash) && $flash[0] === 'ok';
?>
<div class="card form-wrap register-form-card" id="registerFormCard" <?= $registrationSuccess ? 'hidden' : '' ?>>
  <h2>Member Registration</h2>
  <?php if ($error): ?><div class="alert err"><?= h($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <div class="field"><label for="surname">Surname</label>
      <input type="text" id="surname" name="surname" value="<?= h($old['surname']) ?>" required maxlength="60">
    </div>
    <div class="field"><label for="firstname">First name</label>
      <input type="text" id="firstname" name="firstname" value="<?= h($old['firstname']) ?>" required maxlength="60">
    </div>
    <div class="field"><label for="middle-name">Middle Name (optional)</label><input type="text" id="middle-name" name="middle_name" value="<?= h($old['middle_name']) ?>" maxlength="60" autocomplete="additional-name"></div>
    <div class="row2 registration-meta">
      <div class="field"><label for="date">Date of registration</label>
        <input type="text" id="date" value="<?= h(date('F j, Y')) ?>" readonly aria-readonly="true">
      </div>
      <div class="field"><label>Gender</label>
        <div class="seg">
          <label><input type="radio" name="gender" value="M" <?= $old['gender'] === 'M' ? 'checked' : '' ?> required><span>Male (M)</span></label>
          <label><input type="radio" name="gender" value="F" <?= $old['gender'] === 'F' ? 'checked' : '' ?>><span>Female (F)</span></label>
        </div>
      </div>
    </div>
    <div class="field"><label for="birthday">Birthday</label><input type="date" id="birthday" name="birthday" value="<?= h($old['birthday']) ?>" required autocomplete="bday"></div>
    <div class="row2">
      <div class="field"><label for="cell-leader">Cell Leader</label><select id="cell-leader" name="cell_leader" required>
          <option value="">Select a Cell Leader</option><?php foreach ($cellLeaders as $leader): ?><option value="<?= h($leader) ?>" <?= $old['cell_leader'] === $leader ? 'selected' : '' ?>><?= h($leader) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="network-leader">Network Leader</label><select id="network-leader" name="network_leader" required><option value="">Select a Network Leader</option><?php foreach ($networkLeaders as $leader): ?><option value="<?= h($leader) ?>" <?= $old['network_leader'] === $leader ? 'selected' : '' ?>><?= h($leader) ?></option><?php endforeach; ?></select></div>
    </div>
    <div class="row2">
      <div class="field"><label for="community">Community</label><select id="community" name="community" required>
          <option value="">Select a Community</option><?php foreach ($communities as $community): ?><option value="<?= h($community) ?>" <?= $old['community'] === $community ? 'selected' : '' ?>><?= h($community) ?></option><?php endforeach; ?>
        </select></div>
      <div class="field"><label for="phone">Phone Number</label><input type="tel" id="phone" name="phone" value="<?= h($old['phone']) ?>" required maxlength="11" pattern="[0-9]{11}" inputmode="numeric" autocomplete="tel" placeholder="e.g. 09123456789" title="Enter 11 digits only"></div>
    </div>
    <div class="row2">
      <div class="field"><label for="messenger">FB Messenger Link</label><input type="url" id="messenger" name="messenger" value="<?= h($old['messenger']) ?>" required maxlength="300" placeholder="https://m.me/yourname"></div>
      <div class="field"><label for="email">Email Address</label><input type="email" id="email" name="email" value="<?= h($old['email']) ?>" required maxlength="160" autocomplete="email"></div>
    </div>
    <button class="btn block" type="submit">Register</button>
    <p class="hint">Only registered members are counted in attendance.</p>
  </form>
</div>
<?php if ($registrationSuccess): ?>
<div class="registration-success-backdrop" id="registrationSuccessBackdrop">
  <section class="registration-success-modal" role="dialog" aria-modal="true" aria-labelledby="registrationSuccessTitle" aria-describedby="registrationSuccessMessage">
    <span class="registration-success-mark" aria-hidden="true">✓</span>
    <h2 id="registrationSuccessTitle">Thank you for registering!</h2>
    <p id="registrationSuccessMessage"><?= h($flash[1]) ?></p>
    <p>You can register another person using the button below.</p>
    <button class="btn" type="button" id="registerAnother">Register Another</button>
  </section>
</div>
<script>
  (function() {
    var button = document.getElementById('registerAnother');
    var modal = document.getElementById('registrationSuccessBackdrop');
    var formCard = document.getElementById('registerFormCard');
    button.addEventListener('click', function() {
      modal.hidden = true;
      formCard.hidden = false;
      formCard.scrollIntoView({ behavior: 'smooth', block: 'start' });
      document.getElementById('surname').focus({ preventScroll: true });
    });
  })();
</script>
<?php endif; ?>
<script>
  (function() {
    var phone = document.getElementById('phone');
    if (phone) phone.addEventListener('input', function() {
      phone.value = phone.value.replace(/\D/g, '').slice(0, 11);
    });
  })();
</script>
<?php include __DIR__ . '/includes/footer.php'; ?>
