<?php
require_once __DIR__ . '/includes/functions.php';

$old = ['surname' => '', 'firstname' => '', 'date' => date('Y-m-d'), 'gender' => ''];
$result = null; 

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $old = [
        'surname'   => clean($_POST['surname'] ?? ''),
        'firstname' => clean($_POST['firstname'] ?? ''),
        'date'      => $_POST['date'] ?? '',
        'gender'    => $_POST['gender'] ?? '',
    ];
    if ($old['surname'] === '' || $old['firstname'] === '') $result = ['err', 'Please enter both surname and first name.'];
    elseif (!valid_person_name($old['surname']) || !valid_person_name($old['firstname'])) $result = ['err', 'Names can only contain letters, spaces, apostrophes, periods, and hyphens.'];
    elseif (!in_array($old['gender'], ['M', 'F'], true)) $result = ['err', 'Please select a gender.'];
    elseif (!valid_date($old['date'])) $result = ['err', 'Please enter a valid date.'];
    elseif ($old['date'] > date('Y-m-d')) $result = ['err', 'You cannot mark attendance for a future date.'];
    else {
        $member = find_member($old['surname'], $old['firstname'], $old['gender']);
        if (!$member) {
            
            $result = ['warn', 'not-registered'];
        } else {
            $att = load_data('attendance');
            $list = $att[$old['date']] ?? [];
            if (in_array($member['id'], $list, true)) {
                $result = ['ok', "{$member['firstname']} {$member['surname']} is already marked present on " . date('F j, Y', strtotime($old['date'])) . '.'];
            } else {
                $list[] = $member['id'];
                $att[$old['date']] = $list;
                save_data('attendance', $att);
                $result = ['ok', "Attendance recorded. Welcome, {$member['firstname']}! Present on " . date('F j, Y', strtotime($old['date'])) . '.'];
                $old = ['surname' => '', 'firstname' => '', 'date' => date('Y-m-d'), 'gender' => ''];
            }
        }
    }
}

$page_title = 'Attendance';
$active = 'attendance';
$subtitle = 'Registered members only';
include __DIR__ . '/includes/header.php';
?>
<div class="card form-wrap">
  <h2>Mark Attendance</h2>
  <?php if ($result): ?>
    <?php if ($result[1] === 'not-registered'): ?>
      <div class="alert warn"><strong>Not a registered member.</strong> Your attendance was not counted. Please <a href="register.php">register first</a>, then check in again. (Check that the spelling and gender match your registration.)</div>
    <?php else: ?>
      <div class="alert <?= h($result[0]) ?>"><?= h($result[1]) ?></div>
    <?php endif; ?>
  <?php endif; ?>
  <form method="post" autocomplete="off">
    <div class="row2">
      <div class="field"><label for="surname">Surname</label>
        <input type="text" id="surname" name="surname" value="<?= h($old['surname']) ?>" required maxlength="60"></div>
      <div class="field"><label for="firstname">First name</label>
        <input type="text" id="firstname" name="firstname" value="<?= h($old['firstname']) ?>" required maxlength="60"></div>
    </div>
    <div class="field"><label for="date">Date</label>
      <input type="date" id="date" name="date" value="<?= h($old['date']) ?>" max="<?= date('Y-m-d') ?>" required></div>
    <div class="field"><label>Gender</label>
      <div class="seg">
        <label><input type="radio" name="gender" value="M" <?= $old['gender'] === 'M' ? 'checked' : '' ?> required><span>Male (M)</span></label>
        <label><input type="radio" name="gender" value="F" <?= $old['gender'] === 'F' ? 'checked' : '' ?>><span>Female (F)</span></label>
      </div>
    </div>
    <button class="btn block" type="submit">Submit Attendance</button>
    <p class="hint">Not registered yet? <a href="register.php">Register here</a>.</p>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
