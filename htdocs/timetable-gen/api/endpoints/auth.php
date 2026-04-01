<?php
function login() {
    $body = get_body();
    $username = $body['username'] ?? '';
    $password = $body['password'] ?? '';

    if (!$username || !$password) {
        json_response(['error' => 'Missing username or password'], 400);
    }

    $pdo = getPDO();
    $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password_hash'])) {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['admin_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        json_response(['success' => true, 'username' => $user['username']]);
    }

    json_response(['error' => 'Invalid credentials'], 401);
}

function logout() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    session_destroy();
    json_response(['success' => true]);
}

function check() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    json_response(['authenticated' => !empty($_SESSION['admin_id'])]);
}
