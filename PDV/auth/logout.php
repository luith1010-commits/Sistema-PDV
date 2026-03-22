<?php
require_once __DIR__ . '/../auth/middleware.php';

requireAuth();

logout();

header('Location: ' . BASE_URL . '/login.php');
exit;
