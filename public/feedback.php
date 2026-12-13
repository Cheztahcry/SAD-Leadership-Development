<?php
require_once __DIR__ . '/includes/functions.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, private');

function feedback_response(int $status, array $payload): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') feedback_response(405, ['success' => false, 'message' => 'This request method is not supported.']);

$csrfToken = (string)($_POST['csrf_token'] ?? '');
if (empty($_SESSION['feedback_csrf']) || !hash_equals((string)$_SESSION['feedback_csrf'], $csrfToken)) {
    feedback_response(403, ['success' => false, 'message' => 'Your form session expired. Refresh the page and try again.']);
}

$firstName = clean((string)($_POST['firstname'] ?? ''));
$surname = clean((string)($_POST['surname'] ?? ''));
$email = trim((string)($_POST['email'] ?? ''));
$type = (string)($_POST['type'] ?? '');
$section = (string)($_POST['section'] ?? '');
$message = trim(strip_tags(str_replace(["\r\n", "\r"], "\n", (string)($_POST['message'] ?? ''))));
$message = preg_replace('/[\t ]+/', ' ', $message);
$message = preg_replace('/\n{3,}/', "\n\n", $message);
$wordCount = preg_match_all('/\S+/u', $message);
$types = ['Suggestion', 'Complaint', 'Feedback',"Request"];
$sections = ['Home Page', 'Registration Page', 'Leadership Development Page'];

if ($firstName === '' || $surname === '' || !valid_person_name($firstName) || !valid_person_name($surname)) {
    feedback_response(422, ['success' => false, 'message' => 'Enter a valid first name and surname using letters, spaces, apostrophes, periods, or hyphens.']);
}
if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
    feedback_response(422, ['success' => false, 'message' => 'Enter a valid email address so the admin can contact you.']);
}
if (!in_array($type, $types, true) || !in_array($section, $sections, true) || $message === '') {
    feedback_response(422, ['success' => false, 'message' => 'Complete all required feedback fields.']);
}
if ($wordCount === false || $wordCount > 500) feedback_response(422, ['success' => false, 'message' => 'Your message must be 500 words or fewer.']);

$photoName = '';
$photo = $_FILES['photo'] ?? null;
if ($photo && ($photo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
    if (($photo['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK || !is_uploaded_file($photo['tmp_name'] ?? '')) {
        feedback_response(422, ['success' => false, 'message' => 'The photo could not be uploaded. Please choose it again.']);
    }
    if ((int)$photo['size'] < 1 || (int)$photo['size'] > 5 * 1024 * 1024) {
        feedback_response(422, ['success' => false, 'message' => 'The photo must be 5 MB or smaller.']);
    }
    $imageInfo = @getimagesize($photo['tmp_name']);
    $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) feedback_response(422, ['success' => false, 'message' => 'Attach a valid JPG, PNG, or WebP image.']);

    $uploadDirectory = DATA_DIR . 'feedback-uploads/';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0750, true) && !is_dir($uploadDirectory)) {
        feedback_response(500, ['success' => false, 'message' => 'Photo storage is currently unavailable.']);
    }
    $photoName = bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($photo['tmp_name'], $uploadDirectory . $photoName)) {
        feedback_response(500, ['success' => false, 'message' => 'The photo could not be saved. Please try again.']);
    }
}

$feedbackFile = DATA_DIR . 'feedback.json';
$feedbackHandle = @fopen($feedbackFile, 'c+');
if (!$feedbackHandle || !flock($feedbackHandle, LOCK_EX)) {
    if ($feedbackHandle) fclose($feedbackHandle);
    if ($photoName !== '') @unlink(DATA_DIR . 'feedback-uploads/' . $photoName);
    feedback_response(500, ['success' => false, 'message' => 'Feedback storage is currently unavailable.']);
}
$existingFeedback = stream_get_contents($feedbackHandle);
$feedbackEntries = json_decode($existingFeedback ?: '[]', true);
if (!is_array($feedbackEntries)) $feedbackEntries = [];
$feedbackEntries[] = [
    'id' => new_id($feedbackEntries),
    'firstname' => $firstName,
    'surname' => $surname,
    'email' => $email,
    'type' => $type,
    'section' => $section,
    'message' => $message,
    'word_count' => $wordCount,
    'photo' => $photoName,
    'submitted' => date('c'),
];
$encodedFeedback = json_encode($feedbackEntries, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
$saved = $encodedFeedback !== false && fseek($feedbackHandle, 0) === 0 && ftruncate($feedbackHandle, 0) && fwrite($feedbackHandle, $encodedFeedback) !== false && fflush($feedbackHandle);
flock($feedbackHandle, LOCK_UN);
fclose($feedbackHandle);
if (!$saved) {
    if ($photoName !== '') @unlink(DATA_DIR . 'feedback-uploads/' . $photoName);
    feedback_response(500, ['success' => false, 'message' => 'Your feedback could not be saved. Please try again.']);
}

feedback_response(200, ['success' => true, 'message' => 'Thank you. Your feedback has been submitted.']);
