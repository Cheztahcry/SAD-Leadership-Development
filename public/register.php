<?php
require_once __DIR__ . '/includes/functions.php';

$old = ['surname' => '', 'firstname' => '', 'date' => date('Y-m-d'), 'gender' => ''];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'surname'   => clean($_POST['surname'] ?? ''),
        'firstname' => clean($_POST['firstname'] ?? ''),
        'date'      => $_POST['date'] ?? '',
        'gender'    => $_POST['gender'] ?? '',
    ];
    if ($old['surname'] === '' || $old['firstname'] === '') $error = 'Please enter both surname and first name.';
    elseif (!valid_person_name($old['surname']) || !valid_person_name($old['firstname'])) $error = 'Names can only contain letters, spaces, apostrophes, periods, and hyphens.';
    elseif (!in_array($old['gender'], ['M', 'F'], true)) $error = 'Please select a gender.';
    elseif (!valid_date($old['date'])) $error = 'Please enter a valid date of registration.';
    elseif (member_name_exists($old['surname'], $old['firstname'])) $error = 'This member is already registered.';
    else {
        $members = load_data('members');
        $members[] = ['id' => new_id($members), 'surname' => $old['surname'], 'firstname' => $old['firstname'],
                      'gender' => $old['gender'], 'registered' => $old['date']];
        save_data('members', $members);
        flash('ok', "Welcome, {$old['firstname']} {$old['surname']}! You are now registered. You can now mark your attendance.");
        header('Location: register.php');
        exit;
    }
}

$page_title = 'Register';
$active = 'register';
$subtitle = 'Become a registered member of ' . CHURCH_NAME;
include __DIR__ . '/includes/header.php';
?>
<div class="card form-wrap">
  <h2>Member Registration</h2>
  <?php if ($error): ?><div class="alert err"><?= h($error) ?></div><?php endif; ?>
  <form method="post" autocomplete="off">
    <div class="field"><label for="surname">Surname</label>
      <input type="text" id="surname" name="surname" value="<?= h($old['surname']) ?>" required maxlength="60"></div>
    <div class="field"><label for="firstname">First name</label>
      <input type="text" id="firstname" name="firstname" value="<?= h($old['firstname']) ?>" required maxlength="60"></div>
    <div class="row2 registration-meta">
      <div class="field"><label for="date">Date of registration</label>
        <input type="date" id="date" name="date" value="<?= h($old['date']) ?>" required></div>
      <div class="field"><label>Gender</label>
        <div class="seg">
          <label><input type="radio" name="gender" value="M" <?= $old['gender'] === 'M' ? 'checked' : '' ?> required><span>Male (M)</span></label>
          <label><input type="radio" name="gender" value="F" <?= $old['gender'] === 'F' ? 'checked' : '' ?>><span>Female (F)</span></label>
        </div>
      </div>
    </div>
    <button class="btn block" type="submit">Register</button>
    <p class="hint">Only registered members are counted in attendance.</p>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
