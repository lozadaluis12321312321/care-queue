<?php
require_once __DIR__ . '/includes/config.php';
logout();
header('Location: ' . root_url('login.php'));
exit;
