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
}
