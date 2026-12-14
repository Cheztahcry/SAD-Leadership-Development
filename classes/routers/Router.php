<?php
declare(strict_types=1);

namespace Routers;

use Handlers\AccountHandler;
use Handlers\FacilitatorHandler;
use Handlers\EventHandler;
use Handlers\MemberHandler;
use Handlers\BatchHandler;
use Handlers\ClassSessionHandler;
use Handlers\LessonHandler;
use Handlers\FeedbackHandler;
use Handlers\EnrollmentHandler;
use Handlers\AttendanceHandler;
use Handlers\ClassAttendanceHandler;
class Router
{
    public function dispatch(string $path, string $method): void
    {
        // Auth & Admin Session
        if ($path === '/signup' && $method === 'GET') {
            require_once dirname(__DIR__, 2) . '/public/signup.php';
            return;
        }

        if ($path === '/signup' && $method === 'POST') {
            $handler = new AccountHandler();
            $handler->check_admin_account();
            return;
        }

        if ($path === '/signin' && $method === 'GET') {
            require_once dirname(__DIR__, 2) . '/public/signin.php';
            return;
        }

        if ($path === '/signin' && $method === 'POST') {
            $handler = new AccountHandler();
            $handler->login_admin_account();
            return;
        }

        if ($path === '/logout' && $method === 'GET') {
            $handler = new AccountHandler();
            $handler->logout();
            return;
        }

        if ($path === '/dashboard' && $method === 'GET') {
            AccountHandler::requireAdmin();
            echo "Welcome, " . htmlspecialchars($_SESSION['admin_name']) . " | <a href='/index.php/logout'>Logout</a>";
            return;
        }

        // Members
        if ($path === '/members' && $method === 'GET') {
            $handler = new MemberHandler();
            $handler->getMembers();
            return;
        }

        if ($path === '/members/create' && $method === 'POST') {
            $handler = new MemberHandler();
            $handler->createMember();
            return;
        }

        if ($path === '/members/update' && $method === 'POST') {
            $handler = new MemberHandler();
            $handler->updateMember();
            return;
        }

        if ($path === '/members/delete' && $method === 'POST') {
            $handler = new MemberHandler();
            $handler->deleteMember();
            return;
        }

        if ($path === '/members/pending' && $method === 'GET') {
            $handler = new MemberHandler();
            $handler->getPendingMembers();
            return;
        }

        if ($path === '/members/approve' && $method === 'POST') {
            $handler = new MemberHandler();
            $handler->approveMember();
            return;
        }

        if ($path === '/members/reject' && $method === 'POST') {
            $handler = new MemberHandler();
            $handler->rejectMember();
            return;
        }

        // Network Leaders & Teachers
        if ($path === '/network-leaders' && $method === 'GET') {
            $handler = new FacilitatorHandler();
            $handler->getNetworkLeaders();
            return;
        }

        if ($path === '/network-leaders/create' && $method === 'POST') {
            $handler = new FacilitatorHandler();
            $handler->createNetworkLeader();
            return;
        }

        if ($path === '/network-leaders/update' && $method === 'POST') {
            $handler = new FacilitatorHandler();
            $handler->updateNetworkLeader();
            return;
        }

        if ($path === '/network-leaders/delete' && $method === 'POST') {
            $handler = new FacilitatorHandler();
            $handler->deleteNetworkLeader();
            return;
        }

        if ($path === '/teachers' && $method === 'GET') {
            $handler = new FacilitatorHandler();
            $handler->getTeachers();
            return;
        }

        if ($path === '/teachers/create' && $method === 'POST') {
            $handler = new FacilitatorHandler();
            $handler->createTeacher();
            return;
        }

        if ($path === '/teachers/update' && $method === 'POST') {
            $handler = new FacilitatorHandler();
            $handler->updateTeacher();
            return;
        }

        if ($path === '/teachers/delete' && $method === 'POST') {
            $handler = new FacilitatorHandler();
            $handler->deleteTeacher();
            return;
        }

        // Events
        if ($path === '/events' && $method === 'GET') {
            $handler = new EventHandler();
            $handler->getEvents();
            return;
        }

        if ($path === '/events/create' && $method === 'POST') {
            $handler = new EventHandler();
            $handler->addEvent();
            return;
        }

        if ($path === '/events/delete' && $method === 'POST') {
            $handler = new EventHandler();
            $handler->deleteEvent();
            return;
        }

        // Batches
        if ($path === '/batches' && $method === 'GET') {
            $handler = new BatchHandler();
            $handler->listBatches();
            return;
        }

        if ($path === '/batches/create' && $method === 'POST') {
            $handler = new BatchHandler();
            $handler->addBatch();
            return;
        }

        if ($path === '/batches/update' && $method === 'POST') {
            $handler = new BatchHandler();
            $handler->editBatch();
            return;
        }

        if ($path === '/batches/delete' && $method === 'POST') {
            $handler = new BatchHandler();
            $handler->removeBatch();
            return;
        }

        // Class Sessions
        if ($path === '/class-sessions' && $method === 'GET') {
            $handler = new ClassSessionHandler();
            $handler->listSessions();
            return;
        }

        if ($path === '/class-sessions/create' && $method === 'POST') {
            $handler = new ClassSessionHandler();
            $handler->addSession();
            return;
        }

        if ($path === '/class-sessions/update' && $method === 'POST') {
            $handler = new ClassSessionHandler();
            $handler->editSession();
            return;
        }

        if ($path === '/class-sessions/delete' && $method === 'POST') {
            $handler = new ClassSessionHandler();
            $handler->removeSession();
            return;
        }

        // Lessons
        if ($path === '/lessons' && $method === 'GET') {
            $handler = new LessonHandler();
            $handler->listLessons();
            return;
        }

        if ($path === '/lessons/create' && $method === 'POST') {
            $handler = new LessonHandler();
            $handler->addLesson();
            return;
        }

        if ($path === '/lessons/update' && $method === 'POST') {
            $handler = new LessonHandler();
            $handler->editLesson();
            return;
        }

        if ($path === '/lessons/delete' && $method === 'POST') {
            $handler = new LessonHandler();
            $handler->removeLesson();
            return;
        }

        // Feedback
        if ($path === '/feedback' && $method === 'GET') {
            $handler = new FeedbackHandler();
            $handler->getFeedback();
            return;
        }

        if ($path === '/feedback/create' && $method === 'POST') {
            $handler = new FeedbackHandler();
            $handler->createFeedback();
            return;
        }

        if ($path === '/feedback/status' && $method === 'POST') {
            $handler = new FeedbackHandler();
            $handler->updateFeedbackStatus();
            return;
        }

        if ($path === '/feedback/delete' && $method === 'POST') {
            $handler = new FeedbackHandler();
            $handler->deleteFeedback();
            return;
        }

        // Enrollments
        if ($path === '/enrollments' && $method === 'GET') {
            $handler = new EnrollmentHandler();
            $handler->listEnrollments();
            return;
        }

        if ($path === '/enrollments/create' && $method === 'POST') {
            $handler = new EnrollmentHandler();
            $handler->createEnrollment();
            return;
        }

        if ($path === '/enrollments/update' && $method === 'POST') {
            $handler = new EnrollmentHandler();
            $handler->updateEnrollment();
            return;
        }

        if ($path === '/enrollments/delete' && $method === 'POST') {
            $handler = new EnrollmentHandler();
            $handler->removeEnrollment();
            return;
        }

        if ($path === '/events/create' && $method === 'POST') {
            $handler = new EventHandler();
            $handler->addEvent();
            return;
        }

        if ($path === '/events/update' && $method === 'POST') {
            $handler = new EventHandler();
            $handler->updateEvent();
            return;
        }

        // Daily Ministry Attendance
        if ($path === '/attendance' && $method === 'GET') {
            $handler = new AttendanceHandler();
            $handler->getAttendance();
            return;
        }

        if ($path === '/attendance/save' && $method === 'POST') {
            $handler = new AttendanceHandler();
            $handler->saveAttendance();
            return;
        }

        // Class Attendance
        if ($path === '/class-attendance' && $method === 'GET') {
            $handler = new ClassAttendanceHandler();
            $handler->getSessionAttendance();
            return;
        }

        if ($path === '/class-attendance/save' && $method === 'POST') {
            $handler = new ClassAttendanceHandler();
            $handler->saveSessionAttendance();
            return;
        }
        http_response_code(404);
        echo "404 Not Found — Received: {$method} {$path}";
    }
}