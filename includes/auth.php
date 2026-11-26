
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
 * Verifica se o perfil está autorizado.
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
 * Somente administrador.
 */
function exigirAdmin(): void
{
    exigirPerfil(['admin']);
}

/**
 * Administrador ou professor.
 */
function exigirEquipe(): void
{
    exigirPerfil(['admin', 'professor']);
}

/**
 * Somente aluno.
 */
function exigirAluno(): void
{
    exigirPerfil(['aluno']);
}

/**
 * Verifica se o usuário pode cadastrar determinado perfil.
 */
function podeCadastrarPerfil(string $perfil): bool
{
    $tipo = $_SESSION['tipo'] ?? '';

    if ($tipo === 'admin') {
        return in_array($perfil, ['admin', 'professor', 'aluno'], true);
    }

    if ($tipo === 'professor') {
        return $perfil === 'aluno';
    }

    return false;
}

/**
 * Verifica se o usuário pode editar determinado perfil.
 */
function podeEditarPerfil(string $perfil): bool
{
    $tipo = $_SESSION['tipo'] ?? '';

    if ($tipo === 'admin') {
        return in_array($perfil, ['admin', 'professor', 'aluno'], true);
    }

    if ($tipo === 'professor') {
        return $perfil === 'aluno';
    }

    return false;
}
