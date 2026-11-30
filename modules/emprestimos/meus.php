
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

// Permite acesso somente aos alunos autenticados
exigirPerfil(['aluno']);

// Identifica o aluno conectado pela sessão
$usuario_id = $_SESSION['usuario_id'];

// Busca somente os empréstimos do aluno conectado
$sql = "
    SELECT
        l.titulo,
        l.autor,
        e.data_retirada,
        e.data_devolucao_prevista,
        e.data_devolucao_real,
        e.status
    FROM emprestimos e
    INNER JOIN livros l ON l.id = e.livro_id
    WHERE e.usuario_id = :usuario_id
    ORDER BY e.id DESC
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    ':usuario_id' => $usuario_id
]);

$emprestimos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Meus empréstimos — BiblioTech</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="page-title">
        <h1>Meus empréstimos</h1>
    </div>

    <div class="card">

        <table>
            <thead>
                <tr>
                    <th>Livro</th>
                    <th>Autor</th>
                    <th>Data de retirada</th>
                    <th>Devolução prevista</th>
                    <th>Devolução real</th>
                    <th>Status</th>
                </tr>
            </thead>

            <tbody>

                <?php if (!empty($emprestimos)): ?>

                    <?php foreach ($emprestimos as $item): ?>

                        <tr>
                            <td>
                                <?= htmlspecialchars($item['titulo']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($item['autor']) ?>
                            </td>

                            <td>
                                <?= !empty($item['data_retirada'])
                                    ? date('d/m/Y', strtotime($item['data_retirada']))
                                    : '-' ?>
                            </td>

                            <td>
                                <?= !empty($item['data_devolucao_prevista'])
                                    ? date('d/m/Y', strtotime($item['data_devolucao_prevista']))
                                    : '-' ?>
                            </td>

                            <td>
                                <?= !empty($item['data_devolucao_real'])
                                    ? date('d/m/Y', strtotime($item['data_devolucao_real']))
                                    : '-' ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($item['status']) ?>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="6">
                            Você ainda não possui empréstimos cadastrados.
                        </td>
                    </tr>

                <?php endif; ?>

            </tbody>
        </table>

    </div>

</main>

</body>
</html>
