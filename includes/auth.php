<?php
function current_user(): ?array {
    if (empty($_SESSION['user_id'])) return null;
    static $user = null;
    if ($user === null) {
        $q = db()->prepare('SELECT * FROM users WHERE id=?');
        $q->execute([$_SESSION['user_id']]);
        $user = $q->fetch() ?: null;
    }
    return $user;
}

function is_logged_in(): bool { return current_user() !== null; }
function is_staff(): bool { return in_array(current_user()['role'] ?? '', ['staff', 'admin']); }
function is_admin(): bool { return (current_user()['role'] ?? '') === 'admin'; }

function require_login(): void { if (!is_logged_in()) redirect('login.php'); }
function require_patient(): void { require_login(); if (is_staff()) redirect('staff/dashboard.php'); }
function require_staff(): void { require_login(); if (!is_staff()) redirect('patient/dashboard.php'); }

function login(string $email, string $password): bool {
    $q = db()->prepare('SELECT * FROM users WHERE email=?');
    $q->execute([$email]);
    $u = $q->fetch();
    if ($u && password_verify($password, $u['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $u['id'];
        return true;
    }
    return false;
}

function logout(): void { session_destroy(); }
