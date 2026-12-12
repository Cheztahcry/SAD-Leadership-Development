<?php
declare(strict_types=1);

namespace Router;

use Handlers\AccountHandler;
use Handlers\FacilitatorsHandler;

class Router
{
    public function dispatch(string $path, string $method): void
    {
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
        if ($path === '/leaders/create' && $method === 'POST') {
            $handler = new FacilitatorHandler();
            $handler->createNetworkLeader();
            return;
        }

        if ($path === '/teachers/create' && $method === 'POST') {
            $handler = new FacilitatorHandler();
            $handler->createTeacher();
            return;
        }
        if ($path === '/events/create' && $method === 'POST') {
            $handler = new EventHandler();
            $handler->addEvent();
            return;
        }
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

        http_response_code(404);
        echo "404 Not Found — Received: {$method} {$path}";
    }
}