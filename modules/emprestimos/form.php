
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$erros = [];

$usuario_id = null;
$livro_id = null;
$data_devolucao_prevista = '';

// Busca os alunos ativos.
$stmt = $pdo->prepare(
    "SELECT id, nome
     FROM usuarios
     WHERE tipo = 'aluno'
       AND status = 'ativo'
     ORDER BY nome ASC"
);

$stmt->execute();

$usuarios = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Busca TODOS os livros cadastrados.
$stmt = $pdo->prepare(
    "SELECT id, titulo, quantidade_disponivel
     FROM livros
     ORDER BY titulo ASC"
);

$stmt->execute();

$livros = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Processa o formulário.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $usuario_id = filter_input(INPUT_POST, 'usuario_id', FILTER_VALIDATE_INT);
    $livro_id = filter_input(INPUT_POST, 'livro_id', FILTER_VALIDATE_INT);

    $data_devolucao_prevista = trim(
        $_POST['data_devolucao_prevista'] ?? ''
    );

    // Valida o aluno.
    if (!$usuario_id || $usuario_id < 1) {
        $erros[] = 'Selecione um aluno válido.';
    }

    // Valida o livro.
    if (!$livro_id || $livro_id < 1) {
        $erros[] = 'Selecione um livro válido.';
    }

    // Valida a data prevista.
    $dataValida = DateTime::createFromFormat(
        'Y-m-d',
        $data_devolucao_prevista
    );

    if (
        !$dataValida ||
        $dataValida->format('Y-m-d') !== $data_devolucao_prevista
    ) {
        $erros[] = 'Informe uma data prevista para devolução válida.';
    } elseif ($data_devolucao_prevista < date('Y-m-d')) {
        $erros[] = 'A data prevista não pode ser anterior à data atual.';
    }

    if (empty($erros)) {

        try {

            // Inicia a transação.
            $pdo->beginTransaction();

            // Verifica se o aluno existe e está ativo.
            $stmt = $pdo->prepare(
                "SELECT id
                 FROM usuarios
                 WHERE id = :id
                   AND tipo = 'aluno'
                   AND status = 'ativo'"
            );

            $stmt->execute([
                ':id' => $usuario_id
            ]);

            if (!$stmt->fetch()) {
                throw new Exception(
                    'Aluno não encontrado ou inativo.'
                );
            }

            // Busca o livro e bloqueia sua linha.
            $stmt = $pdo->prepare(
                "SELECT id, titulo, quantidade_disponivel
                 FROM livros
                 WHERE id = :id
                 FOR UPDATE"
            );

            $stmt->execute([
                ':id' => $livro_id
            ]);

            $livro = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$livro) {
                throw new Exception('Livro não encontrado.');
            }

            // Verifica se existe exemplar disponível.
            if ((int) $livro['quantidade_disponivel'] <= 0) {
                throw new Exception(
                    'Empréstimo impedido: livro sem exemplares disponíveis.'
                );
            }

            // Registra o empréstimo.
            $stmt = $pdo->prepare(
                "INSERT INTO emprestimos (
                    usuario_id,
                    livro_id,
                    data_retirada,
                    data_devolucao_prevista,
                    status
                ) VALUES (
                    :usuario_id,
                    :livro_id,
                    :data_retirada,
                    :data_devolucao_prevista,
                    'ativo'
                )"
            );

            $stmt->execute([
                ':usuario_id' => $usuario_id,
                ':livro_id' => $livro_id,
                ':data_retirada' => date('Y-m-d'),
                ':data_devolucao_prevista' => $data_devolucao_prevista
            ]);

            // Diminui a quantidade disponível.
            $stmt = $pdo->prepare(
                "UPDATE livros
                 SET quantidade_disponivel = quantidade_disponivel - 1
                 WHERE id = :id
                   AND quantidade_disponivel > 0"
            );

            $stmt->execute([
                ':id' => $livro_id
            ]);

            if ($stmt->rowCount() !== 1) {
                throw new Exception(
                    'Não foi possível atualizar a quantidade do livro.'
                );
            }

            // Confirma a transação.
            $pdo->commit();

            header('Location: index.php?sucesso=1');
            exit;

        } catch (Throwable $e) {

            // Desfaz as alterações em caso de erro.
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $erros[] = $e instanceof PDOException
                ? 'Erro ao registrar o empréstimo. Verifique a estrutura do banco de dados.'
                : $e->getMessage();
        }
    }
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Novo empréstimo — BiblioTech</title>

    <link rel="stylesheet" href="../../assets/css/style.css">

</head>

<body>

    <?php require_once __DIR__ . '/../../includes/header.php'; ?>

    <main class="container">

        <div class="page-title">

            <h1>Novo empréstimo</h1>

            <a href="index.php" class="button">
                Voltar
            </a>

        </div>

        <div class="card">

            <?php if (!empty($erros)): ?>

                <div class="alert alert-error">

                    <?php foreach ($erros as $erro): ?>

                        <p>
                            <?= htmlspecialchars($erro) ?>
                        </p>

                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <form method="POST" action="form.php">

                <!-- Aluno -->
                <div class="form-group">

                    <label for="usuario_id">
                        Aluno
                    </label>

                    <select
                        name="usuario_id"
                        id="usuario_id"
                        required
                    >

                        <option value="">
                            Selecione um aluno
                        </option>

                        <?php foreach ($usuarios as $usuario): ?>

                            <option
                                value="<?= (int) $usuario['id'] ?>"
                                <?= ($usuario_id == $usuario['id']) ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($usuario['nome']) ?>
                            </option>

                        <?php endforeach; ?>

                    </select>

                </div>

                <!-- Livro -->
                <div class="form-group">

                    <label for="livro_id">
                        Livro
                    </label>

                    <select
                        name="livro_id"
                        id="livro_id"
                        required
                    >

                        <option value="">
                            Selecione um livro
                        </option>

                        <?php foreach ($livros as $livro): ?>

                            <option
                                value="<?= (int) $livro['id'] ?>"
                                <?= ($livro_id == $livro['id']) ? 'selected' : '' ?>
                                <?= (int) $livro['quantidade_disponivel'] <= 0 ? 'disabled' : '' ?>
                            >

                                <?= htmlspecialchars($livro['titulo']) ?>

                                (<?= (int) $livro['quantidade_disponivel'] ?> disponível(is))

                                <?php if ((int) $livro['quantidade_disponivel'] <= 0): ?>
                                    - Indisponível
                                <?php endif; ?>

                            </option>

                        <?php endforeach; ?>

                    </select>

                    <?php if (empty($livros)): ?>

                        <p>Nenhum livro foi encontrado no banco de dados.</p>

                    <?php endif; ?>

                </div>

                <!-- Data prevista -->
                <div class="form-group">

                    <label for="data_devolucao_prevista">
                        Data prevista para devolução
                    </label>

                    <input
                        type="date"
                        name="data_devolucao_prevista"
                        id="data_devolucao_prevista"
                        min="<?= date('Y-m-d') ?>"
                        value="<?= htmlspecialchars($data_devolucao_prevista) ?>"
                        required
                    >

                </div>

                <!-- Botão -->
                <button type="submit" class="button">
                    Registrar empréstimo
                </button>

            </form>

        </div>

    </main>

</body>
</html>
