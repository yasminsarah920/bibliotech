
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$erro = '';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id) {
    header('Location: index.php');
    exit;
}

// Busca o empréstimo
$stmt = $pdo->prepare("
    SELECT id, livro_id, status
    FROM emprestimos
    WHERE id = :id
");
$stmt->execute([':id' => $id]);

$emprestimo = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$emprestimo) {
    header('Location: index.php?erro=nao_encontrado');
    exit;
}

// Verifica se pode ser devolvido
if (!in_array($emprestimo['status'], ['ativo', 'atrasado'], true)) {
    header('Location: index.php?erro=ja_devolvido');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();

        // Bloqueia o empréstimo durante a operação
        $stmt = $pdo->prepare("
            SELECT id, livro_id, status
            FROM emprestimos
            WHERE id = :id
            FOR UPDATE
        ");
        $stmt->execute([':id' => $id]);

        $emprestimo = $stmt->fetch(PDO::FETCH_ASSOC);

        if (
            !$emprestimo ||
            !in_array($emprestimo['status'], ['ativo', 'atrasado'], true)
        ) {
            throw new Exception(
                'Este empréstimo já foi devolvido ou não existe.'
            );
        }

        // Registra a data real e atualiza o status
        $stmt = $pdo->prepare("
            UPDATE emprestimos
            SET data_devolucao_real = CURDATE(),
                status = 'devolvido'
            WHERE id = :id
              AND status IN ('ativo', 'atrasado')
        ");

        $stmt->execute([':id' => $id]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception(
                'Não foi possível registrar a devolução.'
            );
        }

        // Atualiza a quantidade disponível do livro
        $stmt = $pdo->prepare("
            UPDATE livros
            SET quantidade_disponivel = quantidade_disponivel + 1
            WHERE id = :livro_id
        ");

        $stmt->execute([
            ':livro_id' => $emprestimo['livro_id']
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception(
                'Não foi possível atualizar a quantidade do livro.'
            );
        }

        $pdo->commit();

        header('Location: index.php?devolvido=1');
        exit;

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        $erro = $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar devolução — BiblioTech</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="page-title">
        <h1>Registrar devolução</h1>
    </div>

    <div class="card">

        <?php if ($erro): ?>
            <div class="alert alert-error">
                <?= htmlspecialchars($erro, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <p>Deseja confirmar a devolução deste empréstimo?</p>

        <form method="POST">
            <button type="submit" class="button">
                Confirmar devolução
            </button>

            <a href="index.php" class="button">
                Cancelar
            </a>
        </form>

    </div>

</main>

</body>
</html>
