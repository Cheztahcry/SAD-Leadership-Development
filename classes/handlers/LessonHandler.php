<?php
declare(strict_types=1);

namespace Handlers;

use Services\Lessons;

class LessonHandler
{
    public function listLessons(): void
    {
        header('Content-Type: application/json');

        $service = new Lessons();
        echo json_encode(['success' => true, 'data' => $service->getAll()]);
    }

    public function addLesson(): void
    {
        //AccountHandler::requireAdminJson();
        header('Content-Type: application/json');

        $lessonNo    = filter_var($_POST['lesson_no'] ?? null, FILTER_VALIDATE_INT);
        $lessonTitle = trim($_POST['lesson_title'] ?? '');

        if ($lessonNo === false || $lessonNo < 1 || $lessonNo > 10 || $lessonTitle === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Lesson number (1–10) and lesson title are required.']);
            return;
        }

        $service = new Lessons();
        if (!$service->create($lessonNo, $lessonTitle)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to create lesson. Lesson number may already exist.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Lesson created successfully.']);
    }

    public function editLesson(): void
    {
        //AccountHandler::requireAdminJson();
        header('Content-Type: application/json');

        $lessonId    = filter_var($_POST['lesson_id'] ?? null, FILTER_VALIDATE_INT);
        $lessonNo    = filter_var($_POST['lesson_no'] ?? null, FILTER_VALIDATE_INT);
        $lessonTitle = trim($_POST['lesson_title'] ?? '');

        if ($lessonId === false || $lessonId < 1 || $lessonNo === false || $lessonNo < 1 || $lessonNo > 10 || $lessonTitle === '') {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid lesson ID, lesson number (1–10), and title are required.']);
            return;
        }

        $service = new Lessons();
        if (!$service->update($lessonId, $lessonNo, $lessonTitle)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to update lesson.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Lesson updated successfully.']);
    }

    public function removeLesson(): void
    {
        //AccountHandler::requireAdminJson();
        header('Content-Type: application/json');

        $lessonId = filter_var($_POST['lesson_id'] ?? null, FILTER_VALIDATE_INT);

        if ($lessonId === false || $lessonId < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'message' => 'Valid lesson ID is required.']);
            return;
        }

        $service = new Lessons();
        if (!$service->delete($lessonId)) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Failed to delete lesson.']);
            return;
        }

        echo json_encode(['success' => true, 'message' => 'Lesson deleted successfully.']);
    }
}