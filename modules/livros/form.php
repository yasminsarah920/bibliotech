
<?php

require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

// Somente administrador e professor podem cadastrar ou editar.
exigirEquipe();

$erros = [];

// Verifica se recebeu um ID para edição.
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if ($id === false || $id !== null && $id < 1) {
    header('Location: index.php');
    exit;
}

$titulo = '';
$autor = '';
$ano_publicacao = '';
$quantidade_total = '';
$quantidade_disponivel = '';

// Busca os dados do livro.
if ($id !== null) {

    $stmt = $pdo->prepare(
        'SELECT * FROM livros WHERE id = :id'
    );

    $stmt->execute(['id' => $id]);

    $livro = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$livro) {
        header('Location: index.php');
        exit;
    }

    $titulo = $livro['titulo'];
    $autor = $livro['autor'];
    $ano_publicacao = $livro['ano_publicacao'];
    $quantidade_total = $livro['quantidade_total'];
    $quantidade_disponivel = $livro['quantidade_disponivel'];
}

// Processa o formulário.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $titulo = trim($_POST['titulo'] ?? '');
    $autor = trim($_POST['autor'] ?? '');
    $ano_publicacao = trim($_POST['ano_publicacao'] ?? '');
    $quantidade_total = trim($_POST['quantidade_total'] ?? '');

    // Na edição, recebe a quantidade disponível.
    // No cadastro, ela será igual à quantidade total.
    if ($id !== null) {
        $quantidade_disponivel = trim($_POST['quantidade_disponivel'] ?? '');
    }

    // Valida título.
    if ($titulo === '') {
        $erros[] = 'Informe o título do livro.';
    }

    // Valida autor.
    if ($autor === '') {
        $erros[] = 'Informe o autor do livro.';
    }

    // Valida ano.
    $anoValido = filter_var($ano_publicacao, FILTER_VALIDATE_INT);

    if (
        $anoValido === false ||
        $anoValido < 1 ||
        $anoValido > (int) date('Y')
    ) {
        $erros[] = 'Informe um ano de publicação válido.';
    }

    // Valida quantidade total.
    $totalValido = filter_var(
        $quantidade_total,
        FILTER_VALIDATE_INT
    );

    if ($totalValido === false || $totalValido < 1) {
        $erros[] = 'A quantidade total deve ser maior que zero.';
    }

    // Valida quantidade disponível.
    if ($id !== null) {

        $disponivelValido = filter_var(
            $quantidade_disponivel,
            FILTER_VALIDATE_INT
        );

        if ($disponivelValido === false || $disponivelValido < 0) {
            $erros[] = 'A quantidade disponível não pode ser negativa.';
        }

        if (
            $totalValido !== false &&
            $disponivelValido !== false &&
            $disponivelValido > $totalValido
        ) {
            $erros[] = 'A quantidade disponível não pode ser maior que a quantidade total.';
        }

    } else {
        $disponivelValido = $totalValido;
    }

    // Salva somente se não houver erros.
    if (empty($erros)) {

        if ($id !== null) {

            // Atualiza o livro existente.
            $sql = 'UPDATE livros
                    SET titulo = :titulo,
                        autor = :autor,
                        ano_publicacao = :ano,
                        quantidade_total = :total,
                        quantidade_disponivel = :disponivel
                    WHERE id = :id';

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':titulo' => $titulo,
                ':autor' => $autor,
                ':ano' => $anoValido,
                ':total' => $totalValido,
                ':disponivel' => $disponivelValido,
                ':id' => $id
            ]);

            header('Location: index.php?editado=1');
            exit;

        } else {

            // Cadastra um novo livro.
            $sql = 'INSERT INTO livros
                    (
                        titulo,
                        autor,
                        ano_publicacao,
                        quantidade_total,
                        quantidade_disponivel
                    )
                    VALUES
                    (
                        :titulo,
                        :autor,
                        :ano_publicacao,
                        :quantidade_total,
                        :quantidade_disponivel
                    )';

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ':titulo' => $titulo,
                ':autor' => $autor,
                ':ano_publicacao' => $anoValido,
                ':quantidade_total' => $totalValido,
                ':quantidade_disponivel' => $disponivelValido
            ]);

            header('Location: index.php?sucesso=1');
            exit;
        }
    }
}

?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        <?= $id !== null ? 'Editar livro' : 'Novo livro' ?> — BiblioTech
    </title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

    <?php require_once __DIR__ . '/../../includes/header.php'; ?>

    <main class="container">

        <div class="page-title">

            <h1>
                <?= $id !== null ? 'Editar livro' : 'Cadastrar livro' ?>
            </h1>

            <a class="button" href="index.php">Voltar</a>

        </div>

        <div class="card">

            <?php if (!empty($erros)): ?>

                <div class="alert alert-error">

                    <?php foreach ($erros as $erro): ?>
                        <p><?= htmlspecialchars($erro) ?></p>
                    <?php endforeach; ?>

                </div>

            <?php endif; ?>

            <form
                method="POST"
                action="<?= $id !== null ? 'form.php?id=' . (int) $id : 'form.php' ?>"
            >

                <div class="form-group">
                    <label for="titulo">Título</label>

                    <input
                        type="text"
                        id="titulo"
                        name="titulo"
                        value="<?= htmlspecialchars($titulo) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="autor">Autor</label>

                    <input
                        type="text"
                        id="autor"
                        name="autor"
                        value="<?= htmlspecialchars($autor) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="ano_publicacao">Ano de publicação</label>

                    <input
                        type="number"
                        id="ano_publicacao"
                        name="ano_publicacao"
                        min="1"
                        max="<?= date('Y') ?>"
                        value="<?= htmlspecialchars((string) $ano_publicacao) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="quantidade_total">Quantidade total</label>

                    <input
                        type="number"
                        id="quantidade_total"
                        name="quantidade_total"
                        min="1"
                        value="<?= htmlspecialchars((string) $quantidade_total) ?>"
                        required
                    >
                </div>

                <?php if ($id !== null): ?>

                    <div class="form-group">
                        <label for="quantidade_disponivel">
                            Quantidade disponível
                        </label>

                        <input
                            type="number"
                            id="quantidade_disponivel"
                            name="quantidade_disponivel"
                            min="0"
                            value="<?= htmlspecialchars((string) $quantidade_disponivel) ?>"
                            required
                        >
                    </div>

                <?php endif; ?>

                <button type="submit" class="button">
                    <?= $id !== null ? 'Salvar alterações' : 'Cadastrar livro' ?>
                </button>

            </form>

        </div>

    </main>

</body>
</html>
