
<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verifica se o usuário está autenticado.
 */
function exigirLogin(): void
{
    if (!isset($_SESSION['usuario_id'])) {
        header('Location: ../../login.php');
        exit;
    }
}

/**
 * Verifica se o usuário possui um dos perfis permitidos.
 */
function exigirPerfil(array $perfis): void
{
    exigirLogin();

    $tipo = $_SESSION['tipo'] ?? '';

    if (!in_array($tipo, $perfis, true)) {
        header('Location: ../../acesso_negado.php');
        exit;
    }
}

/**
 * Verifica se o usuário é administrador.
 */
function exigirAdmin(): void
{
    exigirPerfil(['admin']);
}

/**
 * Verifica se é administrador ou professor.
 */
function exigirEquipe(): void
{
    exigirPerfil(['admin', 'professor']);
}

/**
 * Verifica se é aluno.
 */
function exigirAluno(): void
{
    exigirPerfil(['aluno']);
}
