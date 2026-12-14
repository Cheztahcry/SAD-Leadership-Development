<?php

namespace Handlers;

use Services\Feedbacks;

class FeedbackHandler
{
    private function getRequestData(): array
    {
        $raw = file_get_contents('php://input');
        $json = json_decode($raw, true);
        return is_array($json) ? $json : $_POST;
    }

    private function normalizeFeedbackPayload(array $data): array
    {
        return [
            'feedback_type' => trim((string)($data['type'] ?? $data['feedback_type'] ?? '')),
            'first_name'    => trim((string)($data['first_name'] ?? $data['surname'] ?? '')),
            'last_name'     => trim((string)($data['last_name'] ?? '')),
            'email'         => trim((string)($data['email'] ?? '')),
            'section'       => trim((string)($data['section'] ?? '')),
            'message'       => trim((string)($data['message'] ?? '')),
        ];
    }

    private function handlePhotoUpload(): ?string
    {
        $file = $_FILES['photo'] ?? $_FILES['attachment'] ?? null;
        if (empty($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \RuntimeException('Failed to upload photo attachment.');
        }

        if ($file['size'] > 5 * 1024 * 1024) {
            throw new \RuntimeException('Photo attachment must be 5 MB or smaller.');
        }

        $imageInfo = @getimagesize($file['tmp_name']);
        $allowed = ['image/jpeg', 'image/png', 'image/webp'];
        if ($imageInfo === false || !in_array($imageInfo['mime'], $allowed, true)) {
            throw new \RuntimeException('Only JPG, PNG, or WebP images are allowed.');
        }

        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/feedback';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = uniqid('fb_', true) . ($ext !== '' ? '.' . strtolower($ext) : '');
        $destination = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            throw new \RuntimeException('Could not save uploaded photo.');
        }

        return '/uploads/feedback/' . $filename;
    }

    public function getFeedback(): void
    {
        header('Content-Type: application/json');
        $service = new Feedbacks();
        echo json_encode([
            'success' => true,
            'records' => $service->getAll()
        ]);
    }

    public function createFeedback(): void
    {
        header('Content-Type: application/json');
        $payload = $this->normalizeFeedbackPayload($this->getRequestData());

        if (
            $payload['feedback_type'] === '' ||
            $payload['first_name'] === '' ||
            $payload['last_name'] === '' ||
            $payload['section'] === '' ||
            $payload['message'] === ''
        ) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Please complete all required feedback fields.'
            ]);
            return;
        }

        if ($payload['email'] !== '' && !filter_var($payload['email'], FILTER_VALIDATE_EMAIL)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ]);
            return;
        }

        try {
            $payload['attachment_path'] = $this->handlePhotoUpload();
        } catch (\RuntimeException $e) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => $e->getMessage()
            ]);
            return;
        }

        $service = new Feedbacks();
        if (!$service->create($payload)) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Failed to submit feedback.'
            ]);
            return;
        }

        echo json_encode([
            'success' => true,
            'message' => 'Thank you! Your feedback has been submitted.'
        ]);
    }

    public function updateFeedbackStatus(): void
    {
        header('Content-Type: application/json');
        $raw = $this->getRequestData();
        $feedbackId = (int)($raw['feedback_id'] ?? $raw['id'] ?? 0);
        $isRead = filter_var($raw['is_read'] ?? false, FILTER_VALIDATE_BOOLEAN);

        if ($feedbackId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid feedback ID.']);
            return;
        }

        $service = new Feedbacks();
        if (!$service->updateStatus($feedbackId, $isRead)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to update feedback status.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Feedback status updated.']);
    }

    public function deleteFeedback(): void
    {
        header('Content-Type: application/json');
        $raw = $this->getRequestData();
        $feedbackId = (int)($raw['feedback_id'] ?? $raw['id'] ?? 0);

        if ($feedbackId <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Invalid feedback ID.']);
            return;
        }

        $service = new Feedbacks();
        if (!$service->delete($feedbackId)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to delete feedback.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Feedback deleted.']);
    }
}