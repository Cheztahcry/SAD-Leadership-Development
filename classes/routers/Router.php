<?php
declare(strict_types=1);

namespace Router;

use Handlers\AccountHandler;

class Router
{
    public function dispatch(string $path, string $method): void
    {
        // Load the form view
        if ($path === '/signup' && $method === 'GET') {
            require_once dirname(__DIR__, 2) . '/public/signup.php';
            return;
        }

        // Process the form submission
        if ($path === '/signup' && $method === 'POST') {
            $handler = new AccountHandler();
            $handler->check_admin_account();
            return;
        }

        http_response_code(404);
        echo "404 Not Found — Received: {$method} {$path}";
    }
}