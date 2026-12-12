<?php
namespace Handlers;

use Services\Accounts;

class AccountHandler {
    public function check_admin_account() {
        $first_name = trim($_POST['first_name'] ?? '');
        $last_name = trim($_POST['last_name'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = ($_POST['password'] ?? '');
        try {
            $services = new Accounts();
            $hashed = password_hash($password, PASSWORD_DEFAULT);
            $services->signUp($first_name, $last_name, $username, $hashed);
            echo "Inserted Successfully";
        } catch (\Throwable $e) {
            die("An error occur when trying to create your account");
        }
    }
    public function login_admin_account(): void
    {
    header('Content-Type: application/json');

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($username === '' || $password === '') {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Username and password are required.']);
        return;
    }
    $services = new Accounts();
    $isAuthenticated = $services->signIn($username, $password);
    if (!$isAuthenticated) {
        http_response_code(401);
        echo json_encode(['success' => false, 'message' => 'Invalid username or password.']);
        return;
    }
    echo json_encode(['success' => true, 'redirect' => '/index.php/dashboard']);
    }
    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        header('Location: /index.php/signin');
        exit;
    }
    public static function requireAdmin(): void
    {
        if (empty($_SESSION['admin_id'])) {
            header('Location: /index.php/signin');
            exit;
        }
    }
}
