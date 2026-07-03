<?php

// Garante que o arquivo config/auth.php esteja carregado
require_once __DIR__ . '/../config/auth.php';

/**
 * Exige que o usuário esteja logado. Caso contrário, redireciona para o login.
 */
function requireLogin() {
    if (empty($_SESSION['role'])) {
        header('Location: login.php');
        exit;
    }
}

/**
 * Exige que o usuário tenha o perfil 'admin'. Caso contrário, redireciona para o dashboard com erro.
 */
function requireAdmin() {
    requireLogin();
    if ($_SESSION['role'] !== 'admin') {
        header('Location: dashboard.php?erro=acesso_negado');
        exit;
    }
}

/**
 * Verifica se o usuário logado tem o perfil de administrador.
 * 
 * @return bool
 */
function isAdmin() {
    return ($_SESSION['role'] ?? '') === 'admin';
}
