
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor', 'aluno']);

$tipo = $_SESSION['tipo'];

// Consulta os livros cadastrados
$sql = 'SELECT id, titulo, autor, ano_publicacao,
               quantidade_total, quantidade_disponivel
        FROM livros
        ORDER BY titulo';

$stmt = $pdo->prepare($sql);
$stmt->execute();

$livros = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Verifica se o usuário pode gerenciar os livros
$podeGerenciar = in_array($tipo, ['admin', 'professor'], true);
?>

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Livros — BiblioTech</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>
<body>

    <?php require_once __DIR__ . '/../../includes/header.php'; ?>

    <main class="container">

        <div class="page-title">
            <h1>Acervo de Livros</h1>

            <?php if ($podeGerenciar): ?>
                <a class="button" href="form.php">Novo livro</a>
            <?php endif; ?>
        </div>

        <?php if (isset($_GET['sucesso'])): ?>
            <div class="alert alert-success">
                Livro cadastrado com sucesso!
            </div>
        <?php endif; ?>

        <?php if (isset($_GET['editado'])): ?>
            <div class="alert alert-success">
                Livro atualizado com sucesso!
            </div>
        <?php endif; ?>

        <div class="card">

            <table>
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Autor</th>
                        <th>Ano</th>
                        <th>Total</th>
                        <th>Disponíveis</th>

                        <?php if ($podeGerenciar): ?>
                            <th>Ações</th>
                        <?php endif; ?>
                    </tr>
                </thead>

                <tbody>

                    <?php if (!empty($livros)): ?>

                        <?php foreach ($livros as $livro): ?>
                            <tr>
                                <td>
                                    <?= htmlspecialchars($livro['titulo']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($livro['autor']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($livro['ano_publicacao'] ?? '') ?>
                                </td>

                                <td>
                                    <?= (int) $livro['quantidade_total'] ?>
                                </td>

                                <td>
                                    <?= (int) $livro['quantidade_disponivel'] ?>
                                </td>

                                <?php if ($podeGerenciar): ?>
                                    <td>
                                        <a href="form.php?id=<?= (int) $livro['id'] ?>">
                                            Editar
                                        </a>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="<?= $podeGerenciar ? 6 : 5 ?>">
                                Nenhum livro cadastrado.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>
            </table>

        </div>

    </main>

</body>
</html>
