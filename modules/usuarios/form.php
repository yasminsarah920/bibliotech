
<?php
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../database/conexao.php';

exigirPerfil(['admin', 'professor']);

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

$mensagem = '';
$erro = false;

// Verifica se o ID foi informado
if (!$id || $id <= 0) {
    die('ID do usuário inválido.');
}

// Localiza o usuário no banco de dados
$stmt = $pdo->prepare(
    'SELECT * FROM usuarios WHERE id = :id'
);

$stmt->execute(['id' => $id]);

$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

// Verifica se o usuário existe
if (!$usuario) {
    die('Usuário não encontrado.');
}

// Verifica se o formulário foi enviado
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $nome = trim($_POST['nome'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $tipo = $_POST['tipo'] ?? 'aluno';
    $status = $_POST['status'] ?? 'ativo';
    $senha = $_POST['senha'] ?? '';

    // Atualiza os dados exibidos no formulário
    $usuario['nome'] = $nome;
    $usuario['email'] = $email;
    $usuario['tipo'] = $tipo;
    $usuario['status'] = $status;

    // Valida os campos obrigatórios
    if (empty($nome) || empty($email)) {

        $mensagem = 'Preencha os campos obrigatórios.';
        $erro = true;

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $mensagem = 'Informe um endereço de e-mail válido.';
        $erro = true;

    } elseif (
        !in_array($tipo, ['aluno', 'professor', 'admin'], true) ||
        !in_array($status, ['ativo', 'bloqueado'], true)
    ) {

        $mensagem = 'Tipo ou status inválido.';
        $erro = true;

    } else {

        // Verifica se o e-mail já pertence a outro usuário
        $stmt = $pdo->prepare(
            'SELECT id FROM usuarios
             WHERE email = :email AND id <> :id'
        );

        $stmt->execute([
            'email' => $email,
            'id' => $id
        ]);

        if ($stmt->fetch()) {

            $mensagem = 'Este e-mail já está cadastrado.';
            $erro = true;

        } else {

            try {

                if (!empty($senha)) {

                    // Gera o hash da nova senha
                    $senhaHash = password_hash(
                        $senha,
                        PASSWORD_DEFAULT
                    );

                    // Atualiza os dados e a senha
                    $stmt = $pdo->prepare(
                        'UPDATE usuarios
                         SET nome = :nome,
                             email = :email,
                             senha = :senha,
                             tipo = :tipo,
                             status = :status
                         WHERE id = :id'
                    );

                    $stmt->execute([
                        'nome' => $nome,
                        'email' => $email,
                        'senha' => $senhaHash,
                        'tipo' => $tipo,
                        'status' => $status,
                        'id' => $id
                    ]);

                } else {

                    // Atualiza os dados sem alterar a senha
                    $stmt = $pdo->prepare(
                        'UPDATE usuarios
                         SET nome = :nome,
                             email = :email,
                             tipo = :tipo,
                             status = :status
                         WHERE id = :id'
                    );

                    $stmt->execute([
                        'nome' => $nome,
                        'email' => $email,
                        'tipo' => $tipo,
                        'status' => $status,
                        'id' => $id
                    ]);
                }

                $mensagem = 'Usuário atualizado com sucesso!';

            } catch (PDOException $e) {

                $mensagem = 'Erro ao atualizar usuário. Tente novamente.';
                $erro = true;
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Editar usuário</title>

    <link rel="stylesheet" href="../../assets/css/style.css">
</head>

<body>

<?php require_once __DIR__ . '/../../includes/header.php'; ?>

<main class="container">

    <div class="card">

        <h1>Editar usuário</h1>

        <?php if (!empty($mensagem)): ?>
            <div class="alert">
                <?= htmlspecialchars($mensagem) ?>
            </div>
        <?php endif; ?>

        <form method="post">

            <label>Nome</label>

            <input
                type="text"
                name="nome"
                value="<?= htmlspecialchars($usuario['nome']) ?>"
                required
            >

            <label>E-mail</label>

            <input
                type="email"
                name="email"
                value="<?= htmlspecialchars($usuario['email']) ?>"
                required
            >

            <label>Senha</label>

            <input
                type="password"
                name="senha"
                placeholder="Deixe vazio para manter a senha atual"
            >

            <label>Tipo</label>

            <select name="tipo">

                <option value="aluno"
                    <?= $usuario['tipo'] === 'aluno' ? 'selected' : '' ?>>
                    Aluno
                </option>

                <option value="professor"
                    <?= $usuario['tipo'] === 'professor' ? 'selected' : '' ?>>
                    Professor
                </option>

                <option value="admin"
                    <?= $usuario['tipo'] === 'admin' ? 'selected' : '' ?>>
                    Administrador
                </option>

            </select>

            <label>Status</label>

            <select name="status">

                <option value="ativo"
                    <?= $usuario['status'] === 'ativo' ? 'selected' : '' ?>>
                    Ativo
                </option>

                <option value="bloqueado"
                    <?= $usuario['status'] === 'bloqueado' ? 'selected' : '' ?>>
                    Bloqueado
                </option>

            </select>

            <button type="submit">Salvar alterações</button>

        </form>

    </div>

</main>

</body>
</html>
