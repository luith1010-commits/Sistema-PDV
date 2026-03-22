<?php
/**
 * Middleware de Autenticação
 * Verifica se o usuário está autenticado e tem permissão
 */

session_start();

// Carrega configurações
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/constants.php';

/**
 * Verifica se o usuário está autenticado
 * @return bool
 */
function isAuthenticated()
{
    return isset($_SESSION['user_id']) && isset($_SESSION['user_email']);
}

/**
 * Verifica se o usuário é admin
 * @return bool
 */
function isAdmin()
{
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === ROLE_ADMIN;
}

/**
 * Redireciona para login se não autenticado
 */
function requireAuth()
{
    if (!isAuthenticated()) {
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }
}

/**
 * Redireciona para dashboard se já autenticado (para login.php)
 */
function requireGuest()
{
    if (isAuthenticated()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

/**
 * Redireciona para login se não for admin
 */
function requireAdmin()
{
    if (!isAdmin()) {
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    }
}

/**
 * Obtém informações do usuário logado
 * @return array|null
 */
function getCurrentUser()
{
    if (!isAuthenticated()) {
        return null;
    }

    return [
        'id' => $_SESSION['user_id'],
        'nome' => $_SESSION['user_name'],
        'email' => $_SESSION['user_email'],
        'role' => $_SESSION['user_role']
    ];
}

/**
 * Faz logout do usuário
 */
function logout()
{
    session_destroy();
}
